<?php

declare(strict_types=1);

namespace Open9\Cpe\Gre;

use Open9\Cpe\Archive\DocumentArchive;
use Open9\Cpe\Archive\HashEncoding;
use Open9\Cpe\Core\Exception\CpeException;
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

    public function submit(DocumentArchive $archive, AccessToken $token): GreTicket
    {
        $id = $archive->documentId();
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
            ->withHeader('Authorization', 'Bearer ' . $token->value())
            ->withHeader('Content-Type', 'application/json')
            ->withHeader('Accept', 'application/json')
            ->withBody($this->streams->createStream($payload));

        try {
            $response = $this->http->sendRequest($request);
        } catch (ClientExceptionInterface $exception) {
            throw new CpeException(
                'Timeout o ruptura de red al enviar GRE: ' . $exception->getMessage(),
                0,
                $exception
            );
        }

        $status = $response->getStatusCode();
        $body = (string) $response->getBody();
        if ($status !== 200) {
            throw new CpeException('El envío GRE respondió HTTP ' . $status . '.');
        }

        $decoded = json_decode($body, true);
        if (!is_array($decoded) || !isset($decoded['numTicket'], $decoded['fecRecepcion'])) {
            throw new CpeException('La respuesta de envío GRE no contiene ticket.');
        }

        return new GreTicket((string) $decoded['numTicket'], (string) $decoded['fecRecepcion']);
    }

    public function query(GreTicket $ticket, AccessToken $token, DocumentArchive $archive): GreTicketStatus
    {
        $url = rtrim($this->baseUrl, '/') . '/envios/' . rawurlencode($ticket->number());
        $request = $this->requests->createRequest('GET', $url)
            ->withHeader('Authorization', 'Bearer ' . $token->value())
            ->withHeader('Accept', 'application/json');

        try {
            $response = $this->http->sendRequest($request);
        } catch (ClientExceptionInterface $exception) {
            throw new CpeException('Timeout al consultar ticket GRE: ' . $exception->getMessage(), 0, $exception);
        }

        if ($response->getStatusCode() !== 200) {
            throw new CpeException('La consulta de ticket GRE respondió HTTP ' . $response->getStatusCode() . '.');
        }

        $decoded = json_decode((string) $response->getBody(), true);
        if (!is_array($decoded) || !isset($decoded['codRespuesta'])) {
            return new GreTicketStatus(
                '?',
                WorkflowState::Processing,
                FiscalOutcome::Unknown,
                null,
                null,
                'Cuerpo inválido'
            );
        }

        $code = (string) $decoded['codRespuesta'];
        if ($code === '98') {
            return new GreTicketStatus('98', WorkflowState::Processing, FiscalOutcome::Unknown, null, null, null);
        }

        $cdr = null;
        $ind = isset($decoded['indCdrGenerado']) ? (string) $decoded['indCdrGenerado'] : '0';
        if (
            ($code === '0' || $code === '99')
            && $ind === '1'
            && isset($decoded['arcCdr'])
            && is_string($decoded['arcCdr'])
        ) {
            $zip = base64_decode($decoded['arcCdr'], true);
            if ($zip === false) {
                throw new CpeException('arcCdr no es Base64 estricto.');
            }
            $cdr = $this->cdrParser->parseZip($zip, $archive->documentId());
        }

        if ($code === '0') {
            $outcome = $cdr?->outcome() ?? FiscalOutcome::Unknown;

            return new GreTicketStatus('0', WorkflowState::Completed, $outcome, $cdr, null, null);
        }

        if ($code === '99') {
            $error = is_array($decoded['error'] ?? null) ? $decoded['error'] : [];
            $outcome = $cdr?->outcome() ?? FiscalOutcome::Unknown;

            return new GreTicketStatus(
                '99',
                WorkflowState::Completed,
                $outcome,
                $cdr,
                isset($error['numError']) ? (string) $error['numError'] : null,
                isset($error['desError']) ? (string) $error['desError'] : null,
            );
        }

        return new GreTicketStatus(
            $code,
            WorkflowState::Processing,
            FiscalOutcome::Unknown,
            $cdr,
            null,
            'Código no clasificado'
        );
    }
}
