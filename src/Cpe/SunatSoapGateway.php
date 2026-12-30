<?php

declare(strict_types=1);

namespace Open9\Cpe\Cpe;

use Open9\Cpe\Archive\DocumentArchive;
use Open9\Cpe\Core\Exception\CpeException;

/** Adaptador SOAP para billService; la fábrica permite pruebas offline. */
final class SunatSoapGateway implements SoapGateway
{
    /** @var callable(string): mixed|null */
    private $clientFactory;

    public function __construct(
        private SoapEnvironment $environment,
        private bool $otherCpe = false,
        ?callable $clientFactory = null,
        private WsSecurityHeader $security = new WsSecurityHeader(),
        private int $connectionTimeout = 30,
    ) {
        $this->clientFactory = $clientFactory;
    }

    public function sendBill(DocumentArchive $archive, SoapCredentials $credentials): array
    {
        $this->checkArchive($archive, $credentials, false);
        $response = $this->call('sendBill', [
            'fileName' => $archive->zipFileName(),
            'contentFile' => $archive->zipBytes(),
        ], $credentials);
        $encoded = $this->responseValue($response, ['sendBillReturn', 'applicationResponse', 'return']);
        if ($encoded === null || $encoded === '') {
            throw new CpeException('SUNAT SOAP no devolvió applicationResponse para sendBill.');
        }

        $zip = $this->decodeBinary($encoded);
        if ($zip === false) {
            throw new CpeException('applicationResponse de sendBill no es Base64 estricto.');
        }

        return ['cdrZip' => $zip];
    }

    public function sendSummary(DocumentArchive $archive, SoapCredentials $credentials): string
    {
        $this->checkArchive($archive, $credentials, true);
        $response = $this->call('sendSummary', [
            'fileName' => $archive->zipFileName(),
            'contentFile' => $archive->zipBytes(),
        ], $credentials);
        $ticket = $this->responseValue($response, ['sendSummaryReturn', 'ticket', 'return']);
        if ($ticket === null || trim($ticket) === '') {
            throw new CpeException('SUNAT SOAP no devolvió ticket para sendSummary.');
        }

        return trim($ticket);
    }

    public function getStatus(string $ticket, SoapCredentials $credentials): array
    {
        $response = $this->call('getStatus', ['ticket' => $ticket], $credentials);
        $value = $this->responseNode($response, ['getStatusReturn', 'return', 'status']);
        $statusCode = $this->nodeValue($value, ['statusCode', 'status']);
        if ($statusCode === null || trim($statusCode) === '') {
            throw new CpeException('SUNAT SOAP no devolvió statusCode para getStatus.');
        }

        $content = $this->nodeValue($value, ['content', 'applicationResponse']);
        if ($content === null || $content === '') {
            return ['statusCode' => trim($statusCode), 'cdrZip' => null];
        }

        $zip = $this->decodeBinary($content);
        if ($zip === false) {
            throw new CpeException('content de getStatus no es Base64 estricto.');
        }

        return ['statusCode' => trim($statusCode), 'cdrZip' => $zip];
    }

    private function checkArchive(DocumentArchive $archive, SoapCredentials $credentials, bool $summary): void
    {
        $id = $archive->documentId();
        if (!$id->issuerRuc()->equals($credentials->ruc())) {
            throw new CpeException('Credenciales SOAP ajenas al documento.');
        }
        if ($id instanceof \Open9\Cpe\Document\Summary\SummaryId) {
            if (!$summary || ($id->kind() === 'RR') !== $this->otherCpe) {
                throw new CpeException('Servicio incompatible con el resumen.');
            }
        } elseif ($this->otherCpe || !in_array($id->type()->code(), ['01', '03', '07', '08'], true)) {
            throw new CpeException('Perfil SOAP no habilitado.');
        }
        if ($archive->profileSource() === 'TEST_ONLY') {
            throw new CpeException('BLOCKED OPEN-03. Firma de laboratorio en transporte real.');
        }
    }

    /** ext-soap deserializa xs:base64Binary. Los adaptadores antiguos devuelven Base64. */
    private function decodeBinary(string $value): string|false
    {
        if (str_starts_with($value, "PK\x03\x04")) {
            return $value;
        }
        return base64_decode($value, true);
    }

    /** @param array<string, string> $arguments */
    private function call(string $method, array $arguments, SoapCredentials $credentials): mixed
    {
        if (!extension_loaded('soap')) {
            throw new CpeException('SunatSoapGateway requiere la extensión SOAP.');
        }

        try {
            $client = $this->client();
        } catch (\Throwable) {
            throw new CpeException('No se pudo inicializar el cliente SOAP.');
        }
        if (!method_exists($client, '__setSoapHeaders') || !method_exists($client, '__soapCall')) {
            throw new CpeException('La fábrica SOAP no devolvió un cliente compatible.');
        }

        $client->__setSoapHeaders($this->security->soapHeader($credentials));
        try {
            return $client->__soapCall($method, [$arguments]);
        } catch (\Throwable) {
            throw new \Open9\Cpe\Core\Exception\SubmissionException(
                'Error SOAP en ' . $method . '. Verificar el estado antes de continuar.',
                $method !== 'getStatus',
            );
        }
    }

    private function client(): object
    {
        if ($this->clientFactory !== null) {
            $client = ($this->clientFactory)($this->wsdl());
            if (!is_object($client)) {
                throw new CpeException('La fábrica SOAP no devolvió un objeto.');
            }

            return $client;
        }

        return new \SoapClient($this->wsdl(), [
            'exceptions' => true,
            'trace' => false,
            'connection_timeout' => $this->connectionTimeout,
            'cache_wsdl' => WSDL_CACHE_NONE,
        ]);
    }

    private function wsdl(): string
    {
        return $this->otherCpe ? $this->environment->otherCpeWsdl() : $this->environment->billServiceWsdl();
    }

    /** @param list<string> $keys */
    private function responseValue(mixed $response, array $keys): ?string
    {
        return $this->nodeValue($this->responseNode($response, $keys), $keys);
    }

    /** @param list<string> $keys */
    private function responseNode(mixed $response, array $keys): mixed
    {
        foreach ($keys as $key) {
            if (is_array($response) && array_key_exists($key, $response)) {
                return $response[$key];
            }
            if (is_object($response) && isset($response->{$key})) {
                return $response->{$key};
            }
        }

        return $response;
    }

    /** @param list<string> $keys */
    private function nodeValue(mixed $node, array $keys): ?string
    {
        if (is_string($node) || is_numeric($node)) {
            return (string) $node;
        }
        if (is_array($node)) {
            foreach ($keys as $key) {
                if (array_key_exists($key, $node) && (is_string($node[$key]) || is_numeric($node[$key]))) {
                    return (string) $node[$key];
                }
            }
        }
        if (is_object($node)) {
            foreach ($keys as $key) {
                if (isset($node->{$key}) && (is_string($node->{$key}) || is_numeric($node->{$key}))) {
                    return (string) $node->{$key};
                }
            }
        }

        return null;
    }
}
