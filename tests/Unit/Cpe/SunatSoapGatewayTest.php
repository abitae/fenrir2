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
    public function testNativeSerializationBinaryResponseStatusAndFault(): void
    {
        $client = new \Open9\Cpe\Tests\Support\OfflineSoapClient();
        $gateway = new SunatSoapGateway(SoapEnvironment::Beta, false, static fn () => $client);
        $id = DocumentId::fromParts('20100000001', '01', 'F001', 1);
        $bytes = "PK\x03\x04\0\xff&";
        $archive = new DocumentArchive($id, $id . '.zip', $id . '.xml', $bytes, hash('sha256', 'demo'));
        $credentials = new SoapCredentials($id->issuerRuc(), 'LAB', 'mock<&');
        $payload = base64_encode($bytes);
        $client->response = '<g:sendBillResponse><applicationResponse>' . $payload
            . '</applicationResponse></g:sendBillResponse>';
        self::assertSame($bytes, $gateway->sendBill($archive, $credentials)['cdrZip']);
        $safe = new \Open9\Cpe\Xml\Parser\SafeXml();
        $doc = $safe->load($client->request);
        $xpath = $safe->xpath($doc);
        self::assertSame($payload, $xpath->evaluate('string(//contentFile)'));
        self::assertSame($id . '.zip', $xpath->evaluate('string(//fileName)'));
        self::assertSame('mock<&', $xpath->evaluate(
            'string(//*[local-name()="Security"]/*[local-name()="UsernameToken"]/*[local-name()="Password"])'
        ));
        $client->response = '<g:sendSummaryResponse><ticket>T-1</ticket></g:sendSummaryResponse>';
        self::assertSame('T-1', $gateway->sendSummary($archive, $credentials));
        self::assertSame($payload, $safe->stringValue($safe->load($client->request), '//contentFile'));
        $client->response = '<g:getStatusResponse><status><content>' . $payload
            . '</content><statusCode>0</statusCode></status></g:getStatusResponse>';
        self::assertSame(['statusCode' => '0', 'cdrZip' => $bytes], $gateway->getStatus('T-1', $credentials));
        self::assertSame('T-1', $safe->stringValue($safe->load($client->request), '//ticket'));
        $client->response = '<s:Fault><faultcode>s:Server</faultcode><faultstring>private</faultstring></s:Fault>';
        try {
            $gateway->sendBill($archive, $credentials);
            self::fail('Fault ignorado');
        } catch (\Open9\Cpe\Core\Exception\SubmissionException $error) {
            self::assertTrue($error->requiresReconciliation());
            self::assertStringNotContainsString('private', $error->getMessage());
        }
    }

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
