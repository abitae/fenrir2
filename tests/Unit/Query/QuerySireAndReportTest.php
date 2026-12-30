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
use Open9\Cpe\Sire\BookCode;
use Open9\Cpe\Transport\OAuth\OAuthCredentials;
use Open9\Cpe\Transport\OAuth\OAuthTokenProvider;
use Open9\Cpe\Transport\OAuth\TokenCache;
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

    public function testQueryAuthenticationOmitsSolAndRejectsForeignXml(): void
    {
        $http = new MockHttpClient();
        $http->enqueue(['body' => '{"access_token":"fake","expires_in":300}']);
        $factory = new Psr17Factory();
        $provider = new OAuthTokenProvider(
            $http,
            $factory,
            $factory,
            new \Open9\Cpe\Core\Clock\SystemClock(),
            new TokenCache(),
        );
        $context = OAuthCredentials::integratedQuery('lab', 'mock', Ruc::fromString('20100000002'), 'offline');
        $provider->get($context);
        $request = $http->requests()[0];
        self::assertStringContainsString('/clientesextranet/lab/oauth2/token/', (string) $request->getUri());
        parse_str((string) $request->getBody(), $form);
        self::assertSame('client_credentials', $form['grant_type']);
        self::assertSame('https://api.sunat.gob.pe/v1/contribuyente/contribuyentes', $form['scope']);
        self::assertArrayNotHasKey('password', $form);
        self::assertArrayNotHasKey('username', $form);
        $xml = (new CarrierGuideXmlBuilder())->build(GreFixtures::carrierGuide());
        $reader = new \Open9\Cpe\Xml\Parser\IncomingDocumentReader();
        self::assertTrue($reader->read($xml->bytes())->documentId()->equals($xml->documentId()));
        $this->expectException(CpeException::class);
        $reader->read(str_replace('V001-1', 'V001-2', $xml->bytes()), $xml->documentId());
    }

    public function testSireBooksTicketsReportsAndConsent(): void
    {
        $http = new MockHttpClient();
        $sire = new SireGateway($http, new Psr17Factory(), 'https://mock.invalid');
        $token = new AccessToken('demo', 'Bearer', new DateTimeImmutable('+1 hour'), 'sire');
        foreach (BookCode::cases() as $book) {
            $sale = $book === BookCode::Rvie;
            $http->enqueue(['body' => '{"numTicket":"T1"}']);
            $series = $sale ? null : 'F001';
            $number = $sale ? null : '123';
            self::assertSame('T1', $sire->proposal($token, $book, '202612', 0, $series, $number));
            $reqs = $http->requests();
            self::assertNotEmpty($reqs);
            $path = $sale ? '/rvie/propuesta/web/propuesta/' : '/rce/propuesta/web/propuesta/';
            self::assertStringContainsString($path, (string) $reqs[array_key_last($reqs)]->getUri());
            $http->enqueue(['body' => '{"registros":[{"numTicket":"T1","perTributario":"202612"}]}']);
            $page = $sire->queryTicket($token, '202612', '202612', 'T1', $book->value, 2, 10);
            self::assertCount(1, $page['registros']);
            $reqs = $http->requests();
            self::assertNotEmpty($reqs);
            self::assertStringContainsString('page=2&perPage=10', (string) $reqs[array_key_last($reqs)]->getUri());
            $http->enqueue(['body' => "PK\x03\x04lab"]);
            $bytes = $sire->downloadReport($token, $book, '202612', 'T1', '1', 'test.zip', null);
            self::assertSame("PK\x03\x04lab", $bytes);
            $http->enqueue(['body' => '{"numTicket":"T2"}']);
            $consent = new MutationConsent(true, 'prueba local');
            self::assertSame('T2', $sire->acceptProposal($token, '202612', $consent, $book));
            $reqs = $http->requests();
            self::assertNotEmpty($reqs);
            $suffix = $sale ? '/aceptapropuesta' : '/aceptarpropuesta';
            self::assertStringEndsWith($suffix, (string) $reqs[array_key_last($reqs)]->getUri());
        }
        $http->enqueue(['status' => 500, 'body' => '{"numTicket":"T3"}']);
        $this->expectException(CpeException::class);
        $sire->acceptProposal($token, '202612', new MutationConsent(true, 'simulación local'));
    }

    public function testPreliminaryIsSeparateFromAcceptanceAndRequiresConsent(): void
    {
        $http = new MockHttpClient();
        $sire = new SireGateway($http, new Psr17Factory(), 'https://mock.invalid');
        $token = new AccessToken('demo', 'Bearer', new DateTimeImmutable('+1 hour'), 'sire');
        try {
            $sire->registerPreliminary($token, BookCode::Rvie, '202612', new MutationConsent(false, ''));
            self::fail('Se registró sin consentimiento.');
        } catch (CpeException) {
            self::assertCount(0, $http->requests());
        }
        $consent = new MutationConsent(true, 'prueba local');
        $http->enqueue(['body' => '']);
        self::assertNull($sire->registerPreliminary($token, BookCode::Rvie, '202612', $consent));
        $http->enqueue(['body' => '{"numTicket":"T2"}']);
        self::assertSame('T2', $sire->registerPreliminary($token, BookCode::Rce, '202612', $consent));
        self::assertStringEndsWith('/registrapreliminar', (string) $http->requests()[0]->getUri());
        self::assertStringEndsWith('/registrapreliminares', (string) $http->requests()[1]->getUri());
    }

    public function testReconcileAndResumeReportsForBothBooks(): void
    {
        $http = new MockHttpClient();
        $sire = new SireGateway($http, new Psr17Factory(), 'https://mock.invalid');
        $token = new AccessToken('demo', 'Bearer', new DateTimeImmutable('+1 hour'), 'sire');
        $files = [
            ['nomArchivoReporte' => 'part-1.zip', 'codTipoArchivoReporte' => '01'],
            ['nomArchivoReporte' => 'part-2.zip', 'codTipoArchivoReporte' => null],
        ];
        foreach (BookCode::cases() as $book) {
            $http->enqueue(['body' => 'part-two']);
            $parts = $sire->downloadParts($token, $book, '202612', 'T', '1', $files, 1);
            self::assertSame([1 => 'part-two'], iterator_to_array($parts));
            $row = static fn (int $n, string $total) => [
                'id' => \Open9\Cpe\Core\ValueObject\DocumentId::fromParts('20100000001', '01', 'F001', $n),
                'currency' => \Open9\Cpe\Core\ValueObject\Currency::fromCode('PEN'),
                'total' => \Open9\Cpe\Core\ValueObject\Decimal::fromString($total, 2),
                'book' => $book,
                'period' => '202612',
            ];
            $diff = (new \Open9\Cpe\Sire\ProposalReconciler())->compare(
                $book,
                '202612',
                [$row(1, '1'), $row(2, '5'), $row(3, '1')],
                [$row(1, '1.00'), $row(2, '5.01'), $row(4, '1')],
            );
            self::assertSame(1, $diff['matched']);
            self::assertSame(['20100000001-01-F001-2'], $diff['different']);
            self::assertSame(['20100000001-01-F001-3'], $diff['localOnly']);
            self::assertSame(['20100000001-01-F001-4'], $diff['proposalOnly']);
        }
        self::assertCount(2, $http->requests());
    }

    public function testTusConsentPrecedesDelegation(): void
    {
        $calls = 0;
        $gateway = new ExternalTusUploadGateway(static function () use (&$calls): string {
            ++$calls;
            return 'mock-ticket';
        });
        try {
            $gateway->upload(__FILE__, [], new MutationConsent(false, ''));
            self::fail('Falta consentimiento.');
        } catch (CpeException) {
            self::assertSame(0, $calls);
        }
        $result = $gateway->upload(__FILE__, [], new MutationConsent(true, 'prueba'));
        self::assertSame('mock-ticket', $result);
        self::assertSame(1, $calls);
    }

    public function testScopedPersistenceSeparatesTenantsAndEnvironments(): void
    {
        $base = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'scope-' . bin2hex(random_bytes(6));
        $id = GreFixtures::carrierGuide()->id();
        $directories = [];
        try {
            $contexts = [['20100000001', 'A'], ['20100000001', 'B'], ['20100000002', 'A']];
            foreach ($contexts as [$ruc, $env]) {
                $adapter = new Open9CpeAdapter(new CompanyContext(Ruc::fromString($ruc), $env, 'erp'));
                $directories[] = $adapter->privateDirectory($base, 'billing');
                $store = $adapter->scopedStore($base, 'billing');
                self::assertNull($store->findTicket($id));
                $store->saveTicket($id, 'T-' . $env);
                self::assertSame('T-' . $env, $adapter->scopedStore($base, 'billing')->findTicket($id));
            }
            self::assertCount(3, array_unique($directories));
        } finally {
            foreach ($directories as $directory) {
                foreach (glob($directory . DIRECTORY_SEPARATOR . '*') ?: [] as $file) {
                    unlink($file);
                }
                rmdir($directory);
            }
            rmdir($base);
        }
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
