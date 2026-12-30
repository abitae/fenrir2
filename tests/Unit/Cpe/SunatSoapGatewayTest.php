<?php

declare(strict_types=1);

namespace Open9\Cpe\Tests\Unit\Cpe;

use Open9\Cpe\Archive\DocumentArchive;
use Open9\Cpe\Cpe\SoapCredentials;
use Open9\Cpe\Cpe\SoapEnvironment;
use Open9\Cpe\Cpe\SunatSoapGateway;
use Open9\Cpe\Core\ValueObject\DocumentId;
use Open9\Cpe\Core\ValueObject\Ruc;
use Open9\Cpe\Tests\Support\FakeSunatSoapClient;
use PHPUnit\Framework\TestCase;

final class SunatSoapGatewayTest extends TestCase
{
    public function testDelegatesBillSummaryAndStatusWithWsSecurity(): void
    {
        $client = new FakeSunatSoapClient();
        $gateway = new SunatSoapGateway(
            SoapEnvironment::Beta,
            false,
            static function (string $wsdl) use ($client): FakeSunatSoapClient {
                $client->wsdl = $wsdl;
                return $client;
            },
        );
        $archive = new DocumentArchive(
            DocumentId::fromParts('20100000001', '01', 'F001', 1),
            '20100000001-01-F001-1.zip',
            '20100000001-01-F001-1.xml',
            'zip-bytes',
            hash('sha256', 'xml'),
        );
        $credentials = new SoapCredentials(Ruc::fromString('20100000001'), 'SOLUSER', 'SOLPASS');

        self::assertSame('cdr-bytes', $gateway->sendBill($archive, $credentials)['cdrZip']);
        self::assertSame('TICKET-1', $gateway->sendSummary($archive, $credentials));
        self::assertSame(
            ['statusCode' => '0', 'cdrZip' => 'cdr-bytes'],
            $gateway->getStatus('TICKET-1', $credentials),
        );
        self::assertNotNull($client->header);
        self::assertSame(SoapEnvironment::Beta->billServiceWsdl(), $client->wsdl);
    }
}
