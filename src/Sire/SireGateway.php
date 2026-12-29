<?php

declare(strict_types=1);

namespace Open9\Cpe\Sire;

use Open9\Cpe\Core\Exception\CpeException;
use Open9\Cpe\Transport\OAuth\AccessToken;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;

final class SireGateway
{
    public function __construct(
        private ClientInterface $http,
        private RequestFactoryInterface $requests,
        private string $baseUrl = 'https://api-sire.sunat.gob.pe',
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function listPeriods(AccessToken $token, string $bookCode): array
    {
        $url = $this->baseUrl . '/v1/contribuyente/migeigv/libros/rvierce/padron/web/omisos/'
            . rawurlencode($bookCode) . '/periodos';

        return $this->getJson($url, $token);
    }

    public function acceptProposal(AccessToken $token, string $period, MutationConsent $consent): string
    {
        if (!$consent->approved()) {
            throw new CpeException('Aceptar propuesta SIRE requiere consentimiento explícito.');
        }

        $url = $this->baseUrl . '/v1/contribuyente/migeigv/libros/rvie/propuesta/web/propuesta/'
            . rawurlencode($period) . '/aceptapropuesta';
        $request = $this->requests->createRequest('POST', $url)
            ->withHeader('Authorization', 'Bearer ' . $token->value())
            ->withHeader('Accept', 'application/json')
            ->withHeader('Content-Type', 'application/json');
        $response = $this->http->sendRequest($request);
        $decoded = json_decode((string) $response->getBody(), true);
        if (!is_array($decoded) || !isset($decoded['numTicket'])) {
            throw new CpeException('Aceptar propuesta no devolvió numTicket.');
        }

        return (string) $decoded['numTicket'];
    }

    /**
     * @return array<string, mixed>
     */
    public function queryTicket(
        AccessToken $token,
        string $periodStart,
        string $periodEnd,
        string $ticket,
        string $bookCode,
    ): array {
        $url = $this->baseUrl
            . '/v1/contribuyente/migeigv/libros/rvierce/gestionprocesosmasivos/web/masivo/consultaestadotickets'
            . '?perIni=' . rawurlencode($periodStart)
            . '&perFin=' . rawurlencode($periodEnd)
            . '&page=1&perPage=20'
            . '&numTicket=' . rawurlencode($ticket)
            . '&codLibro=' . rawurlencode($bookCode)
            . '&codOrigenEnvio=2';

        return $this->getJson($url, $token);
    }

    /**
     * @return array<string, mixed>
     */
    private function getJson(string $url, AccessToken $token): array
    {
        $request = $this->requests->createRequest('GET', $url)
            ->withHeader('Authorization', 'Bearer ' . $token->value())
            ->withHeader('Accept', 'application/json')
            ->withHeader('Content-Type', 'application/json');
        $response = $this->http->sendRequest($request);
        $decoded = json_decode((string) $response->getBody(), true);
        if (!is_array($decoded)) {
            throw new CpeException('SIRE devolvió un cuerpo no JSON.');
        }

        return $decoded;
    }
}
