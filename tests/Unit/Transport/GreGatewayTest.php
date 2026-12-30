<?php

declare(strict_types=1);

namespace Open9\Cpe\Tests\Unit\Transport;

use DateTimeImmutable;
use Nyholm\Psr7\Factory\Psr17Factory;
use Open9\Cpe\Archive\ArchiveBuilder;
use Open9\Cpe\Archive\HashEncoding;
use Open9\Cpe\Archive\ZipInspector;
use Open9\Cpe\Core\Clock\FixedClock;
use Open9\Cpe\Core\Clock\SystemClock;
use Open9\Cpe\Core\Exception\CpeException;
use Open9\Cpe\Core\Result\FiscalOutcome;
use Open9\Cpe\Core\Result\WorkflowState;
use Open9\Cpe\Core\Storage\InMemoryDocumentLock;
use Open9\Cpe\Core\Storage\InMemorySubmissionStore;
use Open9\Cpe\Gre\CdrParser;
use Open9\Cpe\Gre\GreGateway;
use Open9\Cpe\Gre\GreOrchestrator;
use Open9\Cpe\Signature\SignatureProfile;
use Open9\Cpe\Signature\XmlSigner;
use Open9\Cpe\Tests\Support\GreFixtures;
use Open9\Cpe\Tests\Support\MockHttpClient;
use Open9\Cpe\Tests\Support\TestCertificates;
use Open9\Cpe\Transport\OAuth\OAuthCredentials;
use Open9\Cpe\Transport\OAuth\OAuthTokenProvider;
use Open9\Cpe\Transport\OAuth\ServiceScope;
use Open9\Cpe\Transport\OAuth\TokenCache;
use Open9\Cpe\Xml\Builder\CarrierGuideXmlBuilder;
use Open9\Cpe\Xml\Parser\SafeXml;
use PHPUnit\Framework\TestCase;
use ZipArchive;

final class GreGatewayTest extends TestCase
{
    public function testReplayAndLateQueryNeverReachTransport(): void
    {
        [$gateway, $http, $archive, $token] = $this->preparedGateway();
        $id = $archive->documentId();
        self::assertInstanceOf(\Open9\Cpe\Core\ValueObject\DocumentId::class, $id);
        $store = new InMemorySubmissionStore();
        $worker = new GreOrchestrator(
            new XmlSigner(new SafeXml(), new SystemClock()),
            new ArchiveBuilder(new ZipInspector()),
            $gateway,
            $store,
            new InMemoryDocumentLock(),
        );
        $xml = (new CarrierGuideXmlBuilder())->build(GreFixtures::carrierGuide());
        $identity = TestCertificates::identity();
        foreach ([WorkflowState::Processing, WorkflowState::Submitting, WorkflowState::Completed] as $state) {
            $store->saveWorkflow($id, $state);
            try {
                $worker->submit($xml, $identity, SignatureProfile::testOnlySha256(), $token);
                self::fail('Reenvío permitido');
            } catch (CpeException) {
                self::assertSame($state, $store->findWorkflow($id));
                self::assertCount(0, $http->requests());
            }
        }
        $other = \Open9\Cpe\Core\ValueObject\DocumentId::fromParts('20100000001', '31', 'V001', 2);
        foreach ([$other, $id] as $target) {
            $store->saveTicket($target, '7f7b00ab-4fee-4ae2-9e04-fbd16ca18677');
            $store->saveFiscalOutcome($id, FiscalOutcome::Accepted);
            try {
                $worker->query($target, $archive, $token);
                self::fail('Consulta incompatible');
            } catch (CpeException) {
                self::assertCount(0, $http->requests());
                self::assertSame(FiscalOutcome::Accepted, $store->findFiscalOutcome($id));
            }
        }
    }

    public function testContradictoryDocumentResponsesCannotAuthorizeTransit(): void
    {
        $response = '<cac:DocumentResponse><cac:Response><cbc:ResponseCode>0</cbc:ResponseCode></cac:Response>'
            . '<cac:DocumentReference><cbc:ID>V001-1</cbc:ID></cac:DocumentReference></cac:DocumentResponse>';
        $xml = '<ApplicationResponse xmlns="urn:oasis:names:specification:ubl:schema:xsd:ApplicationResponse-2"'
            . ' xmlns:cac="urn:oasis:names:specification:ubl:schema:xsd:CommonAggregateComponents-2"'
            . ' xmlns:cbc="urn:oasis:names:specification:ubl:schema:xsd:CommonBasicComponents-2">'
            . $response . str_replace('>0<', '>2001<', $response) . '</ApplicationResponse>';
        $parser = new CdrParser(new SafeXml(), new ZipInspector());
        $single = str_replace(str_replace('>0<', '>2001<', $response), '', $xml);
        $issuer = '<cac:IssuerParty><cac:PartyIdentification><cbc:ID>20100000002</cbc:ID>'
            . '</cac:PartyIdentification></cac:IssuerParty>';
        $cases = [
            $xml,
            str_replace($response, str_replace('>0<', '>2001<', $response) . $response, $single),
            str_replace('</cac:DocumentReference>', $issuer . '</cac:DocumentReference>', $single),
            str_replace('</cbc:ID>', '</cbc:ID><cbc:DocumentTypeCode>09</cbc:DocumentTypeCode>', $single),
            str_replace('</cbc:ID>', '</cbc:ID><cbc:ID>V001-1</cbc:ID>', $single),
        ];
        foreach ($cases as $invalid) {
            try {
                $parser->parseXml($invalid, GreFixtures::carrierGuide()->id());
                self::fail('CDR ambigua o ajena.');
            } catch (CpeException $exception) {
                self::assertNotEmpty($exception->getMessage());
            }
        }
    }

    public function testRestFailuresAndInvalidTicketsAreSanitized(): void
    {
        [$gateway, $http, $archive, $token] = $this->preparedGateway();
        foreach (
            [
            ['status' => 403], ['status' => 429], ['status' => 503], ['status' => 408],
            ['throw' => 'Bearer private'],
            ['body' => '{"numTicket":"------------------------------------","fecRecepcion":"x"}'],
            ['body' => '{"numTicket":[],"fecRecepcion":""}'],
            ['body' => '{}'],
            ] as $failure
        ) {
            $http->enqueue($failure);
            try {
                $gateway->submit($archive, $token);
                self::fail('El transporte devolvió un ticket inválido.');
            } catch (\Open9\Cpe\Core\Exception\SubmissionException $exception) {
                self::assertSame(($failure['status'] ?? null) !== 403, $exception->requiresReconciliation());
                self::assertStringNotContainsString('private', $exception->getMessage());
                self::assertNull($exception->getPrevious());
            }
        }
    }

    public function testMissingOrContradictoryCdrCannotReleaseTransport(): void
    {
        [$gateway, $http, $archive, $token] = $this->preparedGateway();
        $ticket = new \Open9\Cpe\Gre\GreTicket(\Open9\Cpe\Tests\Support\GreLab::TICKET, '');
        $http->enqueue(['body' => '{"codRespuesta":"0"}']);
        $missing = $gateway->query($ticket, $token, $archive);
        self::assertFalse($missing->allowsTransit());
        self::assertSame(WorkflowState::ReconciliationRequired, $missing->workflowState());
        $http->enqueue(['body' => json_encode([
            'codRespuesta' => '99',
            'indCdrGenerado' => '1',
            'arcCdr' => base64_encode($this->cdrZip('V001-1', '2001', 'Rechazo ficticio')),
        ], JSON_THROW_ON_ERROR)]);
        $rejected = $gateway->query($ticket, $token, $archive);
        self::assertFalse($rejected->allowsTransit());
        self::assertSame(FiscalOutcome::Rejected, $rejected->fiscalOutcome());
        foreach (['98', '99'] as $response) {
            $http->enqueue(['body' => json_encode([
                'codRespuesta' => $response,
                'indCdrGenerado' => '1',
                'arcCdr' => base64_encode($this->cdrZip('V001-1', '0', 'Aceptado')),
            ], JSON_THROW_ON_ERROR)]);
            try {
                $gateway->query($ticket, $token, $archive);
                self::fail('CDR contradictoria.');
            } catch (CpeException $exception) {
                self::assertStringContainsString('CDR', $exception->getMessage());
            }
        }
    }

    public function testCacheSeparatesEnvironmentsAndRenewsExpiredTokens(): void
    {
        $http = new MockHttpClient();
        foreach (['first', 'renewed', 'other'] as $value) {
            $json = json_encode(['access_token' => $value, 'expires_in' => 120], JSON_THROW_ON_ERROR);
            $http->enqueue(['body' => $json]);
        }
        $factory = new Psr17Factory();
        $cache = new TokenCache();
        foreach ([['a', 0, 'first'], ['a', 180, 'renewed'], ['b', 180, 'other']] as [$env, $seconds, $expected]) {
            $credentials = new OAuthCredentials(
                'demo',
                'mock',
                GreFixtures::carrierGuide()->id()->issuerRuc(),
                'demo',
                'mock',
                ServiceScope::Gre,
                $env,
            );
            $provider = new OAuthTokenProvider(
                $http,
                $factory,
                $factory,
                new FixedClock(new DateTimeImmutable('@' . $seconds)),
                $cache,
            );
            self::assertSame($expected, $provider->get($credentials)->value());
        }
        self::assertCount(3, $http->requests());
    }

    public function testRealClientIsBlockedBeforePostWhileProfileUnverified(): void
    {
        [, , $archive, $token] = $this->preparedGateway();
        $client = $this->createMock(\Psr\Http\Client\ClientInterface::class);
        $client->expects(self::never())->method('sendRequest');
        $factory = new Psr17Factory();
        $gateway = new GreGateway(
            $client,
            $factory,
            $factory,
            new CdrParser(new SafeXml(), new ZipInspector()),
            HashEncoding::Hex,
        );
        $this->expectExceptionMessage('OPEN-03');
        $gateway->submit($archive, $token);
    }

    public function testOauthUsesFormBodyAndCachesByCompanyScope(): void
    {
        $http = new MockHttpClient();
        $http->enqueue([
            'status' => 200,
            'body' => json_encode(
                ['access_token' => 'tok-a', 'token_type' => 'Bearer', 'expires_in' => 3600],
                JSON_THROW_ON_ERROR
            ),
        ]);
        $factory = new Psr17Factory();
        $provider = new OAuthTokenProvider(
            $http,
            $factory,
            $factory,
            new FixedClock(new DateTimeImmutable('2026-12-29T16:00:00+00:00')),
            new TokenCache(),
        );
        $credentials = new OAuthCredentials(
            'client-a',
            'secret-a',
            \Open9\Cpe\Core\ValueObject\Ruc::fromString('20100000001'),
            'SOLUSER',
            'SOLPASS',
            ServiceScope::Gre,
            'mock',
        );

        $token = $provider->get($credentials);
        self::assertSame('tok-a', $token->value());
        self::assertSame($token->value(), $provider->get($credentials)->value());
        self::assertCount(1, $http->requests());
        self::assertSame('application/x-www-form-urlencoded', $http->requests()[0]->getHeaderLine('Content-Type'));
        self::assertStringContainsString('grant_type=password', (string) $http->requests()[0]->getBody());
        self::assertStringNotContainsString('SOLPASS', $token->cacheKey());
    }

    public function testSubmitTicketIsNotAcceptanceAndQuery98KeepsUnknown(): void
    {
        [$gateway, $http, $archive, $token] = $this->preparedGateway();
        $http->enqueue([
            'status' => 200,
            'body' => json_encode([
                'numTicket' => '7f7b00ab-4fee-4ae2-9e04-fbd16ca18677',
                'fecRecepcion' => '2026-12-29T11:00:00',
            ], JSON_THROW_ON_ERROR),
        ]);
        $ticket = $gateway->submit($archive, $token);
        self::assertSame('7f7b00ab-4fee-4ae2-9e04-fbd16ca18677', $ticket->number());

        $http->enqueue(['status' => 200, 'body' => json_encode(['codRespuesta' => '98'], JSON_THROW_ON_ERROR)]);
        $status = $gateway->query($ticket, $token, $archive);
        self::assertSame(WorkflowState::Processing, $status->workflowState());
        self::assertSame(FiscalOutcome::Unknown, $status->fiscalOutcome());
    }

    public function testQueryZeroWithCdrAndForeignCdr(): void
    {
        [$gateway, $http, $archive, $token] = $this->preparedGateway();
        $cdrZip = $this->cdrZip('V001-1', '0', 'Aceptado');
        $http->enqueue([
            'status' => 200,
            'body' => json_encode([
                'codRespuesta' => '0',
                'arcCdr' => base64_encode($cdrZip),
                'indCdrGenerado' => '1',
            ], JSON_THROW_ON_ERROR),
        ]);
        $status = $gateway->query(
            new \Open9\Cpe\Gre\GreTicket('7f7b00ab-4fee-4ae2-9e04-fbd16ca18677', '2026-12-29T11:00:00'),
            $token,
            $archive
        );
        self::assertSame(FiscalOutcome::Accepted, $status->fiscalOutcome());

        $http->enqueue([
            'status' => 200,
            'body' => json_encode([
                'codRespuesta' => '0',
                'arcCdr' => base64_encode($this->cdrZip('V999-9', '0', 'Aceptado')),
                'indCdrGenerado' => '1',
            ], JSON_THROW_ON_ERROR),
        ]);
        $this->expectException(CpeException::class);
        $gateway->query(
            new \Open9\Cpe\Gre\GreTicket('7f7b00ab-4fee-4ae2-9e04-fbd16ca18677', '2026-12-29T11:00:00'),
            $token,
            $archive
        );
    }

    public function testTimeoutRequiresReconciliationAndDoesNotResubmit(): void
    {
        $unsigned = (new CarrierGuideXmlBuilder())->build(GreFixtures::carrierGuide());
        $http = new MockHttpClient();
        $http->enqueue(['throw' => 'timeout']);
        $factory = new Psr17Factory();
        $gateway = new GreGateway(
            $http,
            $factory,
            $factory,
            new CdrParser(new SafeXml(), new ZipInspector()),
            HashEncoding::Hex,
            'https://mock.local/comprobantes',
        );
        $store = new InMemorySubmissionStore();
        $orchestrator = new GreOrchestrator(
            new XmlSigner(new SafeXml(), new SystemClock()),
            new ArchiveBuilder(new ZipInspector()),
            $gateway,
            $store,
            new InMemoryDocumentLock(),
        );
        $token = new \Open9\Cpe\Transport\OAuth\AccessToken(
            'tok',
            'Bearer',
            new DateTimeImmutable('2026-12-29T17:00:00+00:00'),
            'k',
        );

        try {
            $orchestrator->submit($unsigned, TestCertificates::identity(), SignatureProfile::testOnlySha256(), $token);
            self::fail('Se esperaba timeout');
        } catch (CpeException) {
            self::assertSame(WorkflowState::ReconciliationRequired, $store->findWorkflow($unsigned->documentId()));
            self::assertSame(FiscalOutcome::Unknown, $store->findFiscalOutcome($unsigned->documentId()));
        }

        $this->expectException(CpeException::class);
        $orchestrator->submit($unsigned, TestCertificates::identity(), SignatureProfile::testOnlySha256(), $token);
    }

    public function testHttp401And422DoNotMarkAccepted(): void
    {
        [$gateway, $http, $archive, $token] = $this->preparedGateway();
        $http->enqueue(['status' => 401, 'body' => '{"msg":"unauthorized"}']);
        try {
            $gateway->submit($archive, $token);
            self::fail('401');
        } catch (CpeException $exception) {
            self::assertStringContainsString('401', $exception->getMessage());
        }

        $http->enqueue(['status' => 422, 'body' => '{"msg":"invalid"}']);
        try {
            $gateway->submit($archive, $token);
            self::fail('422');
        } catch (CpeException $exception) {
            self::assertStringContainsString('422', $exception->getMessage());
        }

        $http->enqueue(['status' => 500, 'body' => '{"msg":"error"}']);
        $this->expectException(CpeException::class);
        $gateway->submit($archive, $token);
    }

    public function testQuery99WithAndWithoutCdrDoesNotAssumeRejectionWithoutEvidence(): void
    {
        [$gateway, $http, $archive, $token] = $this->preparedGateway();
        $http->enqueue([
            'status' => 200,
            'body' => json_encode([
                'codRespuesta' => '99',
                'error' => ['numError' => '9999', 'desError' => 'Fallo'],
            ], JSON_THROW_ON_ERROR),
        ]);
        $withoutCdr = $gateway->query(
            new \Open9\Cpe\Gre\GreTicket('7f7b00ab-4fee-4ae2-9e04-fbd16ca18677', '2026-12-29T11:00:00'),
            $token,
            $archive
        );
        self::assertSame(FiscalOutcome::Unknown, $withoutCdr->fiscalOutcome());

        $http->enqueue([
            'status' => 200,
            'body' => json_encode([
                'codRespuesta' => '99',
                'arcCdr' => base64_encode($this->cdrZip('V001-1', '99', 'Rechazado')),
                'indCdrGenerado' => '1',
            ], JSON_THROW_ON_ERROR),
        ]);
        $withCdr = $gateway->query(
            new \Open9\Cpe\Gre\GreTicket('7f7b00ab-4fee-4ae2-9e04-fbd16ca18677', '2026-12-29T11:00:00'),
            $token,
            $archive
        );
        self::assertNotNull($withCdr->cdr());
    }

    public function testOauthCacheIsolatesCompanyAndScope(): void
    {
        $http = new MockHttpClient();
        $http->enqueue([
            'status' => 200,
            'body' => json_encode(
                ['access_token' => 'tok-a', 'token_type' => 'Bearer', 'expires_in' => 3600],
                JSON_THROW_ON_ERROR
            ),
        ]);
        $http->enqueue([
            'status' => 200,
            'body' => json_encode(
                ['access_token' => 'tok-b', 'token_type' => 'Bearer', 'expires_in' => 3600],
                JSON_THROW_ON_ERROR
            ),
        ]);
        $factory = new Psr17Factory();
        $provider = new OAuthTokenProvider(
            $http,
            $factory,
            $factory,
            new FixedClock(new DateTimeImmutable('2026-12-29T16:00:00+00:00')),
            new TokenCache(),
        );
        $first = new OAuthCredentials(
            'client-a',
            'secret-a',
            \Open9\Cpe\Core\ValueObject\Ruc::fromString('20100000001'),
            'SOLUSER',
            'SOLPASS',
            ServiceScope::Gre,
            'mock',
        );
        $second = new OAuthCredentials(
            'client-a',
            'secret-a',
            \Open9\Cpe\Core\ValueObject\Ruc::fromString('20100000002'),
            'SOLUSER',
            'SOLPASS',
            ServiceScope::Sire,
            'mock',
        );
        self::assertSame('tok-a', $provider->get($first)->value());
        self::assertSame('tok-b', $provider->get($second)->value());
        self::assertCount(2, $http->requests());
    }

    public function testWorkerResumesPollingWithoutResubmit(): void
    {
        $unsigned = (new CarrierGuideXmlBuilder())->build(GreFixtures::carrierGuide());
        $signed = (new XmlSigner(new SafeXml(), new SystemClock()))
            ->sign($unsigned, TestCertificates::identity(), SignatureProfile::testOnlySha256());
        $archive = (new ArchiveBuilder(new ZipInspector()))->pack($unsigned->documentId(), $signed);
        $http = new MockHttpClient();
        $http->enqueue(['status' => 200, 'body' => json_encode(['codRespuesta' => '98'], JSON_THROW_ON_ERROR)]);
        $factory = new Psr17Factory();
        $gateway = new GreGateway(
            $http,
            $factory,
            $factory,
            new CdrParser(new SafeXml(), new ZipInspector()),
            HashEncoding::Hex,
            'https://mock.local/comprobantes',
        );
        $store = new InMemorySubmissionStore();
        $store->saveTicket($unsigned->documentId(), '7f7b00ab-4fee-4ae2-9e04-fbd16ca18677');
        $store->saveWorkflow($unsigned->documentId(), WorkflowState::TicketReceived);
        $orchestrator = new GreOrchestrator(
            new XmlSigner(new SafeXml(), new SystemClock()),
            new ArchiveBuilder(new ZipInspector()),
            $gateway,
            $store,
            new InMemoryDocumentLock(),
        );
        $token = new \Open9\Cpe\Transport\OAuth\AccessToken(
            'tok',
            'Bearer',
            new DateTimeImmutable('2026-12-29T17:00:00+00:00'),
            'k',
        );
        $status = $orchestrator->query($unsigned->documentId(), $archive, $token);
        self::assertSame(WorkflowState::Processing, $status->workflowState());
        self::assertSame('GET', $http->requests()[0]->getMethod());
    }

    public function testDocumentLockAllowsOnlyOneActiveOperation(): void
    {
        $lock = new InMemoryDocumentLock();
        $id = GreFixtures::carrierGuide()->id();
        self::assertTrue($lock->acquire($id));
        self::assertFalse($lock->acquire($id));
        $lock->release($id);
        self::assertTrue($lock->acquire($id));
    }

    public function testCdrWithoutDocumentReferenceCannotBecomeAccepted(): void
    {
        $parser = new CdrParser(new SafeXml(), new ZipInspector());
        $xml = '<ApplicationResponse xmlns="urn:oasis:names:specification:ubl:schema:xsd:ApplicationResponse-2"'
            . ' xmlns:cbc="urn:oasis:names:specification:ubl:schema:xsd:CommonBasicComponents-2">'
            . '<cbc:ResponseCode>0</cbc:ResponseCode><cbc:Description>Aceptado</cbc:Description>'
            . '</ApplicationResponse>';

        $this->expectException(CpeException::class);
        $parser->parseXml(
            $xml,
            \Open9\Cpe\Core\ValueObject\DocumentId::fromParts('20100000001', '31', 'V001', 1),
        );
    }

    /**
     * @return array{
     *     0: GreGateway,
     *     1: MockHttpClient,
     *     2: \Open9\Cpe\Archive\DocumentArchive,
     *     3: \Open9\Cpe\Transport\OAuth\AccessToken
     * }
     */
    private function preparedGateway(): array
    {
        $unsigned = (new CarrierGuideXmlBuilder())->build(GreFixtures::carrierGuide());
        $signed = (new XmlSigner(new SafeXml(), new SystemClock()))
            ->sign($unsigned, TestCertificates::identity(), SignatureProfile::testOnlySha256());
        $archive = (new ArchiveBuilder(new ZipInspector()))->pack($unsigned->documentId(), $signed);
        $http = new MockHttpClient();
        $factory = new Psr17Factory();
        $gateway = new GreGateway(
            $http,
            $factory,
            $factory,
            new CdrParser(new SafeXml(), new ZipInspector()),
            HashEncoding::Hex,
            'https://mock.local/comprobantes',
        );
        $token = new \Open9\Cpe\Transport\OAuth\AccessToken(
            'tok',
            'Bearer',
            new DateTimeImmutable('2026-12-29T17:00:00+00:00'),
            'k',
        );

        return [$gateway, $http, $archive, $token];
    }

    private function cdrZip(string $reference, string $code, string $description): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8"?>'
            . '<ApplicationResponse xmlns="urn:oasis:names:specification:ubl:schema:xsd:ApplicationResponse-2"'
            . ' xmlns:cac="urn:oasis:names:specification:ubl:schema:xsd:CommonAggregateComponents-2"'
            . ' xmlns:cbc="urn:oasis:names:specification:ubl:schema:xsd:CommonBasicComponents-2">'
            . '<cac:DocumentResponse><cac:Response>'
            . '<cbc:ResponseCode>' . $code . '</cbc:ResponseCode>'
            . '<cbc:Description>' . $description . '</cbc:Description>'
            . '</cac:Response><cac:DocumentReference><cbc:ID>' . $reference . '</cbc:ID></cac:DocumentReference>'
            . '</cac:DocumentResponse></ApplicationResponse>';
        $tmp = tempnam(sys_get_temp_dir(), 'cdr');
        self::assertNotFalse($tmp);
        $zip = new ZipArchive();
        $zip->open($tmp, ZipArchive::OVERWRITE);
        $zip->addFromString('R-20100000001-31-V001-1.xml', $xml);
        $zip->close();
        $bytes = file_get_contents($tmp);
        @unlink($tmp);
        self::assertNotFalse($bytes);

        return $bytes;
    }
}
