<?php

declare(strict_types=1);

namespace Open9\Cpe\Cpe;

use Open9\Cpe\Archive\DocumentArchive;
use Open9\Cpe\Core\Exception\CpeException;

final class MockSoapGateway implements OfflineSoapGateway
{
    /** @var list<array{cdrZip?: string, ticket?: string, statusCode?: string, fail?: string}> */
    private array $script = [];

    /**
     * @param array{cdrZip?: string, ticket?: string, statusCode?: string, fail?: string} $step
     */
    public function enqueue(array $step): void
    {
        $this->script[] = $step;
    }

    public function sendBill(DocumentArchive $archive, SoapCredentials $credentials): array
    {
        unset($archive, $credentials);
        $step = $this->next();
        if (isset($step['fail'])) {
            throw new CpeException($step['fail']);
        }
        if (!isset($step['cdrZip'])) {
            throw new CpeException('El mock SOAP no tiene CDR para sendBill.');
        }

        return ['cdrZip' => $step['cdrZip']];
    }

    public function sendSummary(DocumentArchive $archive, SoapCredentials $credentials): string
    {
        unset($archive, $credentials);
        $step = $this->next();
        if (isset($step['fail'])) {
            throw new CpeException($step['fail']);
        }
        if (!isset($step['ticket'])) {
            throw new CpeException('El mock SOAP no tiene ticket para sendSummary.');
        }

        return $step['ticket'];
    }

    public function getStatus(string $ticket, SoapCredentials $credentials): array
    {
        unset($ticket, $credentials);
        $step = $this->next();
        if (isset($step['fail'])) {
            throw new CpeException($step['fail']);
        }

        return [
            'statusCode' => $step['statusCode'] ?? $step['ticket'] ?? '0',
            'cdrZip' => $step['cdrZip'] ?? null,
        ];
    }

    /**
     * @return array{cdrZip?: string, ticket?: string, statusCode?: string, fail?: string}
     */
    private function next(): array
    {
        $step = array_shift($this->script);
        if ($step === null) {
            throw new CpeException('El mock SOAP no tiene más respuestas.');
        }

        return $step;
    }
}
