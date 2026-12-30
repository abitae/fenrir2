<?php

declare(strict_types=1);

namespace Open9\Cpe\Gre;

use Open9\Cpe\Archive\DocumentArchive;
use Open9\Cpe\Core\ValueObject\DocumentId;
use Open9\Cpe\Archive\HashEncoding;
use Open9\Cpe\Core\Exception\CpeException;
use Open9\Cpe\Core\Exception\SubmissionException;
use Open9\Cpe\Core\Result\FiscalOutcome;
use Open9\Cpe\Core\Result\WorkflowState;
use Open9\Cpe\Transport\OAuth\AccessToken;
use Psr\Http\Client\ClientExceptionInterface;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\StreamFactoryInterface;

final class GreGateway
{
    public function __construct(
        private ClientInterface $http,
        private RequestFactoryInterface $requests,
        private StreamFactoryInterface $streams,
        private CdrParser $cdrParser,
        private HashEncoding $hashEncoding,
        private string $baseUrl = 'https://api-cpe.sunat.gob.pe/v1/contribuyente/gem/comprobantes',
    ) {
    }

    public function assertSubmissionEnabled(): void
    {
        if (!$this->http instanceof OfflineGreClient) {
            throw new CpeException('BLOCKED GRE. hashZip OPEN-02 y perfil de firma OPEN-03 sin verificar.');
        }
    }

    public function submit(DocumentArchive $archive, AccessToken $token): GreTicket
    {
        $this->assertSubmissionEnabled();
        $id = $archive->documentId();
        if (!$id instanceof DocumentId || !in_array($id->type()->code(), ['09', '31'], true)) {
            throw new CpeException('El transporte GRE solo recibe documentos 09 y 31.');
        }
        $url = rtrim($this->baseUrl, '/') . '/' . $id->issuerRuc()->value()
            . '-' . $id->type()->code()
            . '-' . $id->series()->value()
            . '-' . $id->correlative()->toCanonicalString();

        $payload = json_encode([
            'archivo' => [
                'nomArchivo' => $archive->zipFileName(),
                'arcGreZip' => $archive->zipBase64(),
                'hashZip' => $archive->zipSha256($this->hashEncoding),
            ],
        ], JSON_THROW_ON_ERROR);

        $request = $this->requests->createRequest('POST', $url)
            ->withHeader('Authorization', trim($token->tokenType()) . ' ' . $token->value())
            ->withHeader('Content-Type', 'application/json')
            ->withHeader('Accept', 'application/json')
            ->withBody($this->streams->createStream($payload));

        try {
            $response = $this->http->sendRequest($request);
        } catch (ClientExceptionInterface) {
            throw new SubmissionException('Fallo de red en GRE. Conciliar la operación.', true);
        }

        $status = $response->getStatusCode();
        if ($status !== 200) {
            throw new SubmissionException(
                'El envío GRE respondió HTTP ' . $status . '.',
                !in_array($status, [400, 401, 403, 422], true),
            );
        }

        $decoded = json_decode((string) $response->getBody(), true);
        if (
            !is_array($decoded)
            || !is_string($decoded['numTicket'] ?? null)
            || !is_string($decoded['fecRecepcion'] ?? null)
            || trim($decoded['fecRecepcion']) === ''
        ) {
            throw new SubmissionException('La respuesta de envío GRE no contiene ticket.', true);
        }

        try {
            return new GreTicket($decoded['numTicket'], $decoded['fecRecepcion']);
        } catch (CpeException) {
            throw new SubmissionException('Ticket GRE inválido. Conciliar antes de continuar.', true);
        }
    }

    public function query(GreTicket $ticket, AccessToken $token, DocumentArchive $archive): GreTicketStatus
    {
        $url = rtrim($this->baseUrl, '/') . '/envios/' . rawurlencode($ticket->number());
        $request = $this->requests->createRequest('GET', $url)
            ->withHeader('Authorization', trim($token->tokenType()) . ' ' . $token->value())
            ->withHeader('Accept', 'application/json');

        try {
            $response = $this->http->sendRequest($request);
        } catch (ClientExceptionInterface) {
            throw new SubmissionException('Fallo de red en GRE. Conciliar la operación.', true);
        }

        $status = $response->getStatusCode();
        if ($status !== 200) {
            throw new SubmissionException(
                'La consulta de ticket GRE respondió HTTP ' . $status . '.',
                in_array($status, [408, 429, 500, 502, 503, 504], true),
            );
        }

        $decoded = json_decode((string) $response->getBody(), true);
        $raw = $decoded['codRespuesta'] ?? null;
        if (!is_string($raw) && !is_int($raw)) {
            throw new SubmissionException('La consulta GRE devolvió un cuerpo inválido.', true);
        }

        $code = (string) $raw;
        $ind = $decoded['indCdrGenerado'] ?? '0';
        $hasCdr = in_array($ind, ['1', 1], true);
        if (
            !in_array($ind, [0, 1, '0', '1'], true)
            || ($hasCdr && (!is_string($decoded['arcCdr'] ?? null) || !in_array($code, ['0', '99'], true)))
            || (!$hasCdr && !empty($decoded['arcCdr']))
        ) {
            throw new CpeException('Indicador y contenido de CDR incompatibles.');
        }
        if ($code === '98') {
            return new GreTicketStatus('98', WorkflowState::Processing, FiscalOutcome::Unknown, null, null, null);
        }

        $zip = null;
        $cdr = null;
        if ($hasCdr) {
            $zip = base64_decode($decoded['arcCdr'], true);
            if ($zip === false || $zip === '') {
                throw new CpeException('arcCdr no es Base64 válido.');
            }
            if (strlen($zip) > \Open9\Cpe\Archive\ZipInspector::MAX_ZIP_BYTES) {
                throw new CpeException('CDR demasiado grande para procesar.');
            }
            try {
                $cdr = $this->cdrParser->parseZip($zip, $archive->documentId());
            } catch (CpeException) {
                throw new CdrConflict($code, $zip);
            }
            if ($code === '99' && $cdr->responseCode() === '0') {
                throw new CdrConflict($code, $zip);
            }
        }
        $outcome = $cdr?->outcome() ?? FiscalOutcome::Unknown;
        $error = $decoded['error']['numError'] ?? null;
        return new GreTicketStatus(
            $code,
            $outcome === FiscalOutcome::Unknown ? WorkflowState::ReconciliationRequired : WorkflowState::Completed,
            $outcome,
            $cdr,
            is_scalar($error) && ctype_digit((string) $error) ? (string) $error : null,
            $code === '99' ? 'SUNAT comunicó un error en la consulta GRE.' : null,
            $zip,
        );
    }
}
