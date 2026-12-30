<?php

declare(strict_types=1);

namespace Open9\Cpe\Gre;

use Open9\Cpe\Archive\DocumentArchive;
use Open9\Cpe\Archive\HashEncoding;
use Open9\Cpe\Core\Exception\CpeException;
use Open9\Cpe\Core\Result\FiscalOutcome;
use Open9\Cpe\Core\Result\WorkflowState;
use Open9\Cpe\Core\ValueObject\DocumentId;
use Open9\Cpe\Xml\SignedXml;
use PDO;

/** Usar una conexión SQLite dedicada en un directorio privado del integrador. */
final class SqliteGreJournal implements GreJournal
{
    public function __construct(private PDO $db, private string $environment, private CdrParser $parser)
    {
        if (trim($environment) === '' || $db->getAttribute(PDO::ATTR_DRIVER_NAME) !== 'sqlite') {
            throw new CpeException('Se requiere SQLite y un ambiente explícito.');
        }
        $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $db->exec('CREATE TABLE IF NOT EXISTS gre_attempts (
            operation TEXT PRIMARY KEY, xml BLOB NOT NULL, zip BLOB NOT NULL,
            xml_hash TEXT NOT NULL, zip_hash TEXT NOT NULL,
            state TEXT NOT NULL, outcome TEXT NOT NULL, ticket TEXT, received TEXT,
            response TEXT, error_code TEXT, cdr BLOB, cdr_hash TEXT
        )');
        $db->exec('CREATE TABLE IF NOT EXISTS gre_history (
            operation TEXT NOT NULL, state TEXT NOT NULL, outcome TEXT NOT NULL,
            response TEXT, error_code TEXT, quarantined_zip BLOB, recorded_at TEXT DEFAULT CURRENT_TIMESTAMP
        )');
    }

    public function environment(): string
    {
        return $this->environment;
    }

    private function key(DocumentId $id): string
    {
        return json_encode([$this->environment, GreAttempt::SERVICE, (string) $id], JSON_THROW_ON_ERROR);
    }

    public function find(DocumentId $id): ?GreAttempt
    {
        $stmt = $this->db->prepare('SELECT * FROM gre_attempts WHERE operation = ?');
        $stmt->execute([$this->key($id)]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row === false) {
            return null;
        }
        $archive = new DocumentArchive($id, $id . '.zip', $id . '.xml', $row['zip'], $row['xml_hash']);
        $cdr = $row['cdr'];
        if (
            $archive->zipSha256(HashEncoding::Hex) !== $row['zip_hash']
            || hash('sha256', $row['xml']) !== $row['xml_hash']
            || ($cdr === null ? null : hash('sha256', $cdr)) !== $row['cdr_hash']
        ) {
            throw new CpeException('Evidencia GRE dañada. Conciliar el intento.');
        }
        $state = WorkflowState::from($row['state']);
        $outcome = FiscalOutcome::from($row['outcome']);
        $status = $row['response'] === null ? null : new GreTicketStatus(
            $row['response'],
            $state,
            $outcome,
            $cdr === null ? null : $this->parser->parseZip($cdr, $id),
            $row['error_code'],
            null,
            $cdr,
        );
        return new GreAttempt(
            $this->environment,
            $archive,
            $row['xml'],
            $state,
            $outcome,
            $row['ticket'] === null ? null : new GreTicket($row['ticket'], $row['received']),
            $status,
        );
    }

    public function reserve(SignedXml $signed, DocumentArchive $archive): void
    {
        $id = $archive->documentId();
        if (
            !$id instanceof DocumentId || (string) $id !== (string) $signed->documentId()
            || $signed->sha256Hex() !== $archive->xmlSha256Hex()
        ) {
            throw new CpeException('El XML y el paquete no coinciden.');
        }
        $this->write(
            $id,
            'INSERT INTO gre_attempts (operation, xml, zip, xml_hash, zip_hash, state, outcome)
             VALUES (?, ?, ?, ?, ?, ?, ?) ON CONFLICT(operation) DO NOTHING',
            [
                $this->key($id), $signed->bytes(), $archive->zipBytes(), $signed->sha256Hex(),
                $archive->zipSha256(HashEncoding::Hex), WorkflowState::Submitting->value, FiscalOutcome::Unknown->value,
            ],
        );
    }

    public function record(
        DocumentId $id,
        WorkflowState $state,
        ?GreTicket $ticket = null,
        ?GreTicketStatus $status = null,
    ): void {
        $cdr = $status?->cdrZip;
        $outcome = $status?->fiscalOutcome() ?? FiscalOutcome::Unknown;
        if (
            ($ticket !== null) !== ($state === WorkflowState::TicketReceived)
            || ($status !== null && $state !== $status->workflowState())
            || ($status?->cdr() !== null && (string) $status->cdr()->documentId() !== (string) $id)
            || ($outcome !== FiscalOutcome::Unknown && $cdr === null)
        ) {
            throw new CpeException('Transición GRE incompatible con la evidencia.');
        }
        $this->write(
            $id,
            'UPDATE gre_attempts SET state = ?, outcome = ?, ticket = COALESCE(ticket, ?),
             received = COALESCE(received, ?), response = ?, error_code = ?, cdr = ?, cdr_hash = ?
             WHERE operation = ? AND outcome = ? AND ' . ($status === null ? 'ticket IS NULL' : 'ticket IS NOT NULL'),
            [
                $state->value, $outcome->value, $ticket?->number(), $ticket?->receivedAt(),
                $status?->responseCode(), $status?->errorCode(), $cdr, $cdr === null ? null : hash('sha256', $cdr),
                $this->key($id), FiscalOutcome::Unknown->value,
            ],
            $status?->quarantinedZip,
        );
    }

    /** @param list<string|null> $params */
    private function write(DocumentId $id, string $sql, array $params, ?string $quarantine = null): void
    {
        $this->db->beginTransaction();
        try {
            $statement = $this->db->prepare($sql);
            $statement->execute($params);
            if ($statement->rowCount() !== 1) {
                throw new CpeException('Conflicto con el intento GRE registrado. No repetir el envío.');
            }
            $audit = $this->db->prepare('INSERT INTO gre_history
                (operation, state, outcome, response, error_code, quarantined_zip)
                SELECT operation, state, outcome, response, error_code, ? FROM gre_attempts WHERE operation = ?');
            $audit->execute([$quarantine, $this->key($id)]);
            $this->db->commit();
        } catch (\Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $error;
        }
    }
}
