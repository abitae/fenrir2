<?php

declare(strict_types=1);

namespace Open9\Cpe\Cpe;

use Open9\Cpe\Archive\ArchiveBuilder;
use Open9\Cpe\Archive\DocumentArchive;
use Open9\Cpe\Archive\HashEncoding;
use Open9\Cpe\Archive\ZipInspector;
use Open9\Cpe\Core\Exception\CpeException;
use Open9\Cpe\Core\Result\FiscalOutcome;
use Open9\Cpe\Core\Result\WorkflowState;
use Open9\Cpe\Core\ValueObject\DocumentId;
use Open9\Cpe\Document\Summary\SummaryId;
use Open9\Cpe\Gre\CdrParser;
use Open9\Cpe\Signature\SignatureProfile;
use Open9\Cpe\Signature\SigningIdentity;
use Open9\Cpe\Signature\XmlSigner;
use Open9\Cpe\Xml\Parser\SafeXml;
use Open9\Cpe\Xml\SummaryXml;
use Open9\Cpe\Xml\UnsignedXml;
use PDO;

/** Flujo local para comprobantes individuales y lotes. El resultado pertenece solo a la identidad enviada. */
final class SqliteSoapWorkflow
{
    private CdrParser $parser;

    public function __construct(
        private PDO $db,
        private string $environment,
        private OfflineSoapGateway $gateway,
        private XmlSigner $signer,
        private bool $otherCpe = false,
    ) {
        if ($db->getAttribute(PDO::ATTR_DRIVER_NAME) !== 'sqlite' || trim($environment) === '') {
            throw new CpeException('Se requiere una conexión SQLite y un ambiente.');
        }
        $this->parser = new CdrParser(new SafeXml(), new ZipInspector());
        $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $db->exec('CREATE TABLE IF NOT EXISTS soap_attempts (
            operation TEXT PRIMARY KEY, state TEXT NOT NULL, ticket TEXT,
            xml BLOB NOT NULL, zip BLOB NOT NULL, xml_hash TEXT NOT NULL, zip_hash TEXT NOT NULL,
            cdr BLOB, cdr_hash TEXT, quarantine BLOB
        )');
    }

    public function submit(
        UnsignedXml|SummaryXml $xml,
        SigningIdentity $identity,
        SignatureProfile $profile,
        SoapCredentials $credentials,
    ): SoapAttempt {
        $id = $xml->documentId();
        $this->checkIssuer($id, $credentials);
        $key = $this->key($id);
        if ($xml instanceof UnsignedXml) {
            (new \Open9\Cpe\Xml\Parser\IncomingDocumentReader())->read($xml->bytes(), $xml->documentId());
        }
        if (!$profile->isTestOnly()) {
            throw new CpeException('OPEN-03. Este flujo solo admite un perfil de laboratorio.');
        }
        $signed = $this->signer->sign($xml, $identity, $profile);
        $archive = (new ArchiveBuilder(new ZipInspector()))->pack($id, $signed);
        // La reserva debe estar confirmada antes de salir hacia el adaptador.
        if ($this->db->inTransaction()) {
            throw new CpeException('La reserva requiere una conexión en modo autocommit.');
        }
        $reserve = $this->db->prepare('INSERT INTO soap_attempts
            (operation,state,xml,zip,xml_hash,zip_hash) VALUES (?,?,?,?,?,?) ON CONFLICT(operation) DO NOTHING');
        $reserve->execute([
            $key, WorkflowState::Submitting->value, $signed->bytes(), $archive->zipBytes(),
            $signed->sha256Hex(), $archive->zipSha256(HashEncoding::Hex),
        ]);
        if ($reserve->rowCount() !== 1) {
            throw new CpeException('Intento SOAP previo. Consultar o conciliar sin reenviar.');
        }
        try {
            if ($id instanceof SummaryId) {
                $ticket = trim($this->gateway->sendSummary($archive, $credentials));
                if ($ticket === '') {
                    throw new CpeException('Ticket vacío.');
                }
                $this->update($id, WorkflowState::TicketReceived, $ticket);
            } else {
                $cdr = $this->gateway->sendBill($archive, $credentials)['cdrZip'];
                $this->finish($id, $cdr);
            }
        } catch (\Throwable) {
            $this->update($id, WorkflowState::ReconciliationRequired);
            throw new CpeException('Operación SOAP incierta. Conciliar sin repetir el envío.');
        }
        return $this->status($id);
    }

    public function status(DocumentId|SummaryId $id): SoapAttempt
    {
        $read = $this->db->prepare('SELECT * FROM soap_attempts WHERE operation = ?');
        $read->execute([$this->key($id)]);
        $row = $read->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            throw new CpeException('No existe el intento SOAP.');
        }
        $archive = new DocumentArchive($id, $id . '.zip', $id . '.xml', $row['zip'], $row['xml_hash'], 'TEST_ONLY');
        $cdr = $row['cdr'];
        if (
            $archive->zipSha256(HashEncoding::Hex) !== $row['zip_hash']
            || hash('sha256', $row['xml']) !== $row['xml_hash']
            || ($cdr === null ? null : hash('sha256', $cdr)) !== $row['cdr_hash']
        ) {
            throw new CpeException('Evidencia SOAP dañada.');
        }
        return new SoapAttempt(
            $archive,
            WorkflowState::from($row['state']),
            $row['ticket'],
            $cdr,
            $cdr === null ? null : $this->parser->parseZip($cdr, $id),
        );
    }

    public function poll(SummaryId $id, SoapCredentials $credentials): SoapAttempt
    {
        $this->checkIssuer($id, $credentials);
        $attempt = $this->status($id);
        if (
            $attempt->ticket === null
            || !in_array($attempt->state, [WorkflowState::TicketReceived, WorkflowState::Processing], true)
        ) {
            return $attempt;
        }
        $response = $this->gateway->getStatus($attempt->ticket, $credentials);
        $code = $response['statusCode'];
        $zip = $response['cdrZip'];
        if ($code === '98' && $zip === null) {
            $this->update($id, WorkflowState::Processing);
        } elseif (in_array($code, ['0', '99'], true) && $zip !== null) {
            $this->finish($id, $zip, $code);
        } else {
            $this->update($id, WorkflowState::ReconciliationRequired, quarantine: $zip);
        }
        return $this->status($id);
    }

    /** CDR recuperada por un servicio de consulta externo autorizado. */
    public function recoverCdr(DocumentId $id, string $zip): SoapAttempt
    {
        $attempt = $this->status($id);
        if (in_array($attempt->state, [WorkflowState::ReconciliationRequired, WorkflowState::Submitting], true)) {
            $this->finish($id, $zip);
        }
        return $this->status($id);
    }

    private function finish(DocumentId|SummaryId $id, string $zip, ?string $code = null): void
    {
        try {
            $result = $this->parser->parseZip($zip, $id);
            if (
                $result->outcome() === FiscalOutcome::Unknown
                || ($code !== null && ($code === '0') !== ($result->responseCode() === '0'))
            ) {
                throw new CpeException('Resultado incompatible.');
            }
        } catch (CpeException) {
            $this->update($id, WorkflowState::ReconciliationRequired, quarantine: $zip);
            return;
        }
        $this->update($id, WorkflowState::Completed, cdr: $zip);
    }

    private function update(
        DocumentId|SummaryId $id,
        WorkflowState $state,
        ?string $ticket = null,
        ?string $cdr = null,
        ?string $quarantine = null,
    ): void {
        $write = $this->db->prepare('UPDATE soap_attempts SET state = ?, ticket = COALESCE(ticket, ?),
            cdr = ?, cdr_hash = ?, quarantine = COALESCE(?, quarantine) WHERE operation = ? AND state <> ?');
        $write->execute([
            $state->value, $ticket, $cdr, $cdr === null ? null : hash('sha256', $cdr),
            $quarantine, $this->key($id), WorkflowState::Completed->value,
        ]);
    }

    private function checkIssuer(DocumentId|SummaryId $id, SoapCredentials $credentials): void
    {
        if (!$id->issuerRuc()->equals($credentials->ruc())) {
            throw new CpeException('Credenciales de otra empresa.');
        }
    }

    private function key(DocumentId|SummaryId $id): string
    {
        $other = $id instanceof SummaryId && $id->kind() === 'RR';
        if (
            $other !== $this->otherCpe
            || ($id instanceof DocumentId && !in_array($id->type()->code(), ['01', '03', '07', '08'], true))
        ) {
            throw new CpeException('Servicio SOAP incompatible o perfil bloqueado.');
        }
        $service = $other ? 'otherCpe' : 'billService';
        return json_encode([$this->environment, $service, (string) $id], JSON_THROW_ON_ERROR);
    }
}
