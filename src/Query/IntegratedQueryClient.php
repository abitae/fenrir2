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

        try {
            $response = $this->http->sendRequest($request);
        } catch (\Psr\Http\Client\ClientExceptionInterface) {
            throw new CpeException('Fallo de transporte en la consulta integrada.');
        }
        $body = (string) $response->getBody();
        $decoded = json_decode($body, true);
        if (!is_array($decoded)) {
            throw new CpeException('La consulta integrada devolvió un cuerpo no JSON.');
        }

        $data = is_array($decoded['data'] ?? null) ? $decoded['data'] : [];
        $success = $response->getStatusCode() === 200 && ($decoded['success'] ?? false) === true;
        if (!$success) {
            $data = [];
        }
        if ($success && !is_string($data['estadoCp'] ?? null) && !is_int($data['estadoCp'] ?? null)) {
            throw new CpeException('La consulta no contiene estado de comprobante.');
        }
        foreach (['estadoRuc', 'condDomiRuc'] as $field) {
            if (isset($data[$field]) && !is_scalar($data[$field])) {
                throw new CpeException('Campo de estado de consulta inválido.');
            }
        }
        $observations = [];
        if (isset($data['observaciones']) && is_array($data['observaciones'])) {
            foreach ($data['observaciones'] as $observation) {
                if (is_string($observation)) {
                    $observations[] = $observation;
                }
            }
        }

        return new IntegratedQueryResult(
            $success,
            isset($data['estadoCp']) ? (string) $data['estadoCp'] : null,
            isset($data['estadoRuc']) ? (string) $data['estadoRuc'] : null,
            isset($data['condDomiRuc']) ? (string) $data['condDomiRuc'] : null,
            $observations,
            is_scalar($decoded['errorCode'] ?? null) ? (string) $decoded['errorCode'] : null,
            $body,
        );
    }
}
