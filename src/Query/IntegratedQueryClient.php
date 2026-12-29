<?php

declare(strict_types=1);

namespace Open9\Cpe\Query;

use Open9\Cpe\Core\Exception\CpeException;
use Open9\Cpe\Core\ValueObject\Ruc;
use Open9\Cpe\Transport\OAuth\AccessToken;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\StreamFactoryInterface;

/**
 * Consulta integrada. El token es independiente del de GRE/SIRE.
 * Una consulta de validez no recupera CDR.
 */
final class IntegratedQueryClient
{
    public function __construct(
        private ClientInterface $http,
        private RequestFactoryInterface $requests,
        private StreamFactoryInterface $streams,
        private string $baseUrl = 'https://api.sunat.gob.pe/v1/contribuyente/contribuyentes',
    ) {
    }

    public function validate(
        Ruc $consultantRuc,
        AccessToken $token,
        Ruc $issuerRuc,
        string $documentType,
        string $series,
        string $number,
        string $issueDate,
        string $totalAmount,
    ): IntegratedQueryResult {
        $url = rtrim($this->baseUrl, '/') . '/' . $consultantRuc->value() . '/validarcomprobante';
        $payload = json_encode([
            'numRuc' => $issuerRuc->value(),
            'codComp' => $documentType,
            'numeroSerie' => $series,
            'numero' => $number,
            'fechaEmision' => $issueDate,
            'monto' => $totalAmount,
        ], JSON_THROW_ON_ERROR);

        $request = $this->requests->createRequest('POST', $url)
            ->withHeader('Authorization', 'Bearer ' . $token->value())
            ->withHeader('Content-Type', 'application/json')
            ->withBody($this->streams->createStream($payload));

        $response = $this->http->sendRequest($request);
        $body = (string) $response->getBody();
        $decoded = json_decode($body, true);
        if (!is_array($decoded)) {
            throw new CpeException('La consulta integrada devolvió un cuerpo no JSON.');
        }

        $data = is_array($decoded['data'] ?? null) ? $decoded['data'] : [];
        $observations = [];
        if (isset($data['observaciones']) && is_array($data['observaciones'])) {
            foreach ($data['observaciones'] as $observation) {
                if (is_string($observation)) {
                    $observations[] = $observation;
                }
            }
        }

        return new IntegratedQueryResult(
            $response->getStatusCode() === 200 && (($decoded['success'] ?? false) === true),
            isset($data['estadoCp']) ? (string) $data['estadoCp'] : null,
            isset($data['estadoRuc']) ? (string) $data['estadoRuc'] : null,
            isset($data['condDomiRuc']) ? (string) $data['condDomiRuc'] : null,
            $observations,
            isset($decoded['errorCode']) ? (string) $decoded['errorCode'] : null,
            $body,
        );
    }
}
