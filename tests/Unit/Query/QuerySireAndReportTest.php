<?php

declare(strict_types=1);

namespace Open9\Cpe\Tests\Unit\Query;

use DateTimeImmutable;
use Nyholm\Psr7\Factory\Psr17Factory;
use Open9\Cpe\Bridge\Laravel\CompanyContext;
use Open9\Cpe\Bridge\Laravel\Open9CpeAdapter;
use Open9\Cpe\Core\Exception\CpeException;
use Open9\Cpe\Core\ValueObject\Ruc;
use Open9\Cpe\Query\IntegratedQueryClient;
use Open9\Cpe\Report\HtmlRepresentation;
use Open9\Cpe\Sire\ExternalTusUploadGateway;
use Open9\Cpe\Sire\MutationConsent;
use Open9\Cpe\Sire\SireGateway;
use Open9\Cpe\Tests\Support\GreFixtures;
use Open9\Cpe\Tests\Support\MockHttpClient;
use Open9\Cpe\Transport\OAuth\AccessToken;
use Open9\Cpe\Xml\Builder\CarrierGuideXmlBuilder;
use Open9\Cpe\Xml\Parser\SafeXml;
use PHPUnit\Framework\TestCase;

final class QuerySireAndReportTest extends TestCase
{
    public function testIntegratedQuerySeparatesHttpFromDocumentStatus(): void
    {
        $http = new MockHttpClient();
        $http->enqueue([
            'status' => 200,
            'body' => json_encode([
                'success' => true,
                'data' => [
                    'estadoCp' => '1',
                    'estadoRuc' => '00',
                    'condDomiRuc' => '00',
                    'observaciones' => [],
                ],
            ], JSON_THROW_ON_ERROR),
        ]);
        $factory = new Psr17Factory();
        $client = new IntegratedQueryClient($http, $factory, $factory, 'https://mock.local/contribuyentes');
        $result = $client->validate(
            Ruc::fromString('20100000009'),
            new AccessToken('tok-q', 'Bearer', new DateTimeImmutable('2026-12-29T17:00:00+00:00'), 'query'),
            Ruc::fromString('20100000001'),
            '01',
            'F001',
            '1',
            '29/12/2026',
            '23.60',
        );
        self::assertTrue($result->httpSuccess());
        self::assertSame('1', $result->documentStatus());
        self::assertStringContainsString('20100000009/validarcomprobante', (string) $http->requests()[0]->getUri());
        self::assertStringContainsString('"numRuc":"20100000001"', (string) $http->requests()[0]->getBody());
    }

    public function testHtmlDoesNotClaimQrAndSireMutationNeedsConsent(): void
    {
        $xml = (new CarrierGuideXmlBuilder())->build(GreFixtures::carrierGuide());
        $html = (new HtmlRepresentation(new SafeXml()))->render($xml);
        self::assertStringContainsString('No sustituye el XML ni la CDR', $html);
        self::assertStringContainsString('QR/PDF: bloqueados', $html);

        $http = new MockHttpClient();
        $http->enqueue(['status' => 200, 'body' => '{"ok":true}']);
        $factory = new Psr17Factory();
        $sire = new SireGateway($http, $factory, 'https://mock.sire.local');
        $token = new AccessToken('tok-s', 'Bearer', new DateTimeImmutable('2026-12-29T17:00:00+00:00'), 'sire');
        $periods = $sire->listPeriods($token, '140000');
        self::assertTrue($periods['ok']);

        $this->expectException(CpeException::class);
        $sire->acceptProposal($token, '202612', new MutationConsent(false, ''));
    }

    public function testTusRemainsExternalAndLaravelAdapterDoesNotRequireFramework(): void
    {
        $this->expectException(CpeException::class);
        (new ExternalTusUploadGateway())->upload(
            '/tmp/none.txt',
            ['codLibro' => '140000'],
            new MutationConsent(true, 'piloto')
        );
    }

    public function testLaravelAdapterIsolatesCompanyWithoutFramework(): void
    {
        $adapter = new Open9CpeAdapter(new CompanyContext(Ruc::fromString('20100000001'), 'mock', 'storage/a'));
        self::assertSame('mock:20100000001', $adapter->company()->cacheNamespace());
        self::assertFalse(Open9CpeAdapter::laravelAvailable());
        self::assertNotSame($adapter->submissionStore(), $adapter->submissionStore());
    }
}
