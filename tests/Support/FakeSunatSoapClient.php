<?php

declare(strict_types=1);

namespace Open9\Cpe\Tests\Support;

use SoapHeader;

final class FakeSunatSoapClient
{
    public ?SoapHeader $header = null;
    public string $wsdl = '';

    public function __setSoapHeaders(SoapHeader $header): void
    {
        $this->header = $header;
    }

    /** @param list<array<string, string>> $arguments */
    public function __soapCall(string $method, array $arguments): object
    {
        unset($arguments);
        return match ($method) {
            'sendBill' => (object) ['sendBillReturn' => base64_encode('cdr-bytes')],
            'sendSummary' => (object) ['sendSummaryReturn' => 'TICKET-1'],
            'getStatus' => (object) ['getStatusReturn' => (object) [
                'statusCode' => '0',
                'content' => base64_encode('cdr-bytes'),
            ]],
            default => throw new \RuntimeException('Método inesperado'),
        };
    }
}
