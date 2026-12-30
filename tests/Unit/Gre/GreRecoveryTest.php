<?php

declare(strict_types=1);

namespace Open9\Cpe\Tests\Unit\Gre;

use Open9\Cpe\Archive\ZipInspector;
use Open9\Cpe\Core\Exception\CpeException;
use Open9\Cpe\Core\Result\FiscalOutcome;
use Open9\Cpe\Core\Result\WorkflowState;
use Open9\Cpe\Core\Storage\FileDocumentLock;
use Open9\Cpe\Gre\CdrParser;
use Open9\Cpe\Gre\SqliteGreJournal;
use Open9\Cpe\Signature\SignatureProfile;
use Open9\Cpe\Tests\Support\GreFixtures;
use Open9\Cpe\Tests\Support\GreLab;
use Open9\Cpe\Tests\Support\TestCertificates;
use Open9\Cpe\Transport\OAuth\AccessToken;
use Open9\Cpe\Xml\Parser\SafeXml;
use PDOException;
use PHPUnit\Framework\TestCase;

final class GreRecoveryTest extends TestCase
{
    private GreLab $lab;

    protected function setUp(): void
    {
        if (!extension_loaded('pdo_sqlite')) {
            self::markTestSkipped('Requiere pdo_sqlite.');
        }
        $this->lab = new GreLab();
    }

    protected function tearDown(): void
    {
        if (isset($this->lab)) {
            $this->lab->cleanup();
        }
    }

    public function testSenderUsesItsOwnCompanyAndRecoversCdrForReferencedGuide(): void
    {
        $lab = new GreLab($this->lab->directory, true);
        $guide = GreFixtures::senderGuidePrivate();
        $lab->queueTicket();
        $identity = TestCertificates::identity($guide->id()->issuerRuc()->value());
        $ticket = $lab->worker()->submitSender($guide, $identity, SignatureProfile::testOnlySha256(), $lab->token);
        self::assertFalse($ticket->allowsTransit());
        $lab->queueCdr('0', 'T001-10');
        $done = $lab->worker()->recoverCdr($guide->id(), $lab->token);
        self::assertTrue($done->allowsTransit());
        self::assertSame(GreFixtures::carrierGuide()->relatedDocuments()[0]->number(), $guide->id()->seriesAndNumber());
        $this->expectException(CpeException::class);
        $this->lab->worker()->status($guide->id());
    }

    public function testResumeAndRetainExactEvidenceWithObservations(): void
    {
        $guide = GreFixtures::carrierGuide();
        $id = $guide->id();
        $lab = $this->lab;
        $lab->queueTicket();
        $identity = TestCertificates::identity();
        $first = $lab->worker()->submit($guide, $identity, SignatureProfile::testOnlySha256(), $lab->token);
        self::assertFalse($first->allowsTransit());
        $body = json_decode((string) $lab->http->requests()[0]->getBody(), true, 512, JSON_THROW_ON_ERROR);
        self::assertSame($first->archive->zipBase64(), $body['archivo']['arcGreZip']);
        self::assertSame(hash('sha256', $first->signedXml), $first->archive->xmlSha256Hex());
        $lab->http->enqueue(['body' => '{"codRespuesta":"98"}']);
        $lab->http->enqueue(['body' => '{"codRespuesta":"98"}']);
        $pending = $lab->worker()->recoverCdr($id, $lab->token, 2);
        self::assertSame(WorkflowState::Processing, $pending->state);
        self::assertSame(GreLab::TICKET, $pending->ticket?->number());
        self::assertFalse($pending->allowsTransit());
        $bytes = $lab->queueCdr();
        $done = $lab->worker()->recoverCdr($id, $lab->token);
        self::assertSame(FiscalOutcome::AcceptedWithObservations, $done->outcome);
        self::assertTrue($done->allowsTransit());
        self::assertSame(['Observación ficticia'], $done->status?->cdr()?->notes());
        $local = $lab->worker()->recoverCdr($id, $lab->token);
        self::assertSame($bytes, $local->status?->cdrZip);
        self::assertSame($first->archive->zipBytes(), $local->archive->zipBytes());
        self::assertSame($first->signedXml, $local->signedXml);
        self::assertCount(4, $lab->http->requests());
        $rows = $lab->connect()->query('SELECT count(*) FROM gre_history');
        self::assertNotFalse($rows);
        self::assertSame(5, $rows->fetchColumn());
        $parser = new CdrParser(new SafeXml(), new ZipInspector());
        self::assertNull((new SqliteGreJournal($lab->connect(), 'otro', $parser))->find($id));
    }

    public function testLostTicketCommitLeavesDurableReservationAndForbidsReplay(): void
    {
        $lab = $this->lab;
        $guide = GreFixtures::carrierGuide();
        $worker = $lab->worker();
        $lab->connect()->exec("CREATE TRIGGER fail_ticket BEFORE INSERT ON gre_history
            WHEN NEW.state = 'TICKET_RECEIVED' BEGIN SELECT RAISE(ABORT, 'simulated crash'); END");
        $lab->queueTicket();
        $identity = TestCertificates::identity();
        $profile = SignatureProfile::testOnlySha256();
        try {
            $worker->submit($guide, $identity, $profile, $lab->token);
            self::fail('Se esperaba interrupción.');
        } catch (PDOException) {
            $attempt = $lab->worker()->status($guide->id());
            self::assertSame(WorkflowState::Submitting, $attempt->state);
            self::assertNull($attempt->ticket);
            self::assertNotEmpty($attempt->signedXml);
        }
        try {
            $lab->worker()->submit($guide, $identity, $profile, $lab->token);
            self::fail('Reenvío tras interrupción.');
        } catch (CpeException) {
            self::assertCount(1, $lab->http->requests());
        }
    }

    public function testUniqueOperationProtectsBytesAndDetectsCorruption(): void
    {
        $guide = GreFixtures::carrierGuide();
        $worker = $this->lab->worker();
        $parser = new CdrParser(new SafeXml(), new ZipInspector());
        $first = new SqliteGreJournal($this->lab->connect(), 'offline', $parser);
        $second = new SqliteGreJournal($this->lab->connect(), 'offline', $parser);
        $a = $worker->sign($guide, TestCertificates::identity(), SignatureProfile::testOnlySha256());
        $b = $worker->sign($guide, TestCertificates::identity(), SignatureProfile::testOnlySha256());
        $first->reserve($a, $worker->package($a));
        try {
            $second->reserve($b, $worker->package($b));
            self::fail('Conflicto de bytes no detectado.');
        } catch (CpeException) {
            self::assertSame($a->bytes(), $worker->status($guide->id())->signedXml);
        }
        $this->lab->connect()->exec("UPDATE gre_attempts SET zip = 'corrupto'");
        $this->expectException(CpeException::class);
        $worker->status($guide->id());
    }

    public function testTwoWorkersSubmitExactlyOnce(): void
    {
        $monitor = $this->lab->worker();
        $code = <<<'PHP'
        require 'vendor/autoload.php';
        $lab = new Open9\Cpe\Tests\Support\GreLab($argv[1]);
        $worker = $lab->worker();
        $guide = Open9\Cpe\Tests\Support\GreFixtures::carrierGuide();
        $identity = Open9\Cpe\Tests\Support\TestCertificates::identity();
        $profile = Open9\Cpe\Signature\SignatureProfile::testOnlySha256();
        $lab->queueTicket();
        fwrite(STDOUT, "ready\n");
        if (trim((string) fgets(STDIN)) !== 'start') {
            exit(20);
        }
        try {
            $worker->submit($guide, $identity, $profile, $lab->token);
        } catch (Open9\Cpe\Core\Exception\CpeException $error) {
            if (!str_contains($error->getMessage(), 'activo') && !str_contains($error->getMessage(), 'previo')) {
                exit(21);
            }
        }
        exit(count($lab->http->requests()));
        PHP;
        $children = [];
        $spec = [['pipe', 'r'], ['pipe', 'w']];
        for ($i = 0; $i < 2; ++$i) {
            $cmd = [PHP_BINARY, '-r', $code, $this->lab->directory];
            $proc = proc_open($cmd, $spec, $pipes, dirname(__DIR__, 3));
            self::assertIsResource($proc);
            self::assertSame('ready', trim((string) fgets($pipes[1])));
            fclose($pipes[1]);
            $children[] = [$proc, $pipes[0]];
        }
        foreach ($children as [, $input]) {
            fwrite($input, "start\n");
            fclose($input);
        }
        $counts = [];
        foreach ($children as [$child]) {
            $counts[] = proc_close($child);
        }
        sort($counts);
        self::assertSame([0, 1], $counts);
        $attempt = $monitor->status(GreFixtures::carrierGuide()->id());
        self::assertSame(WorkflowState::TicketReceived, $attempt->state);
        self::assertSame(GreLab::TICKET, $attempt->ticket?->number());
    }

    public function testLockExcludesAnotherPhpProcess(): void
    {
        $id = GreFixtures::carrierGuide()->id();
        $lock = new FileDocumentLock($this->lab->directory);
        self::assertTrue($lock->acquire($id));
        $code = <<<'PHP'
        require 'vendor/autoload.php';
        $lock = new Open9\Cpe\Core\Storage\FileDocumentLock($argv[1]);
        exit($lock->acquire(Open9\Cpe\Tests\Support\GreFixtures::carrierGuide()->id()) ? 0 : 10);
        PHP;
        foreach ([10, 0] as $expected) {
            $proc = proc_open([PHP_BINARY, '-r', $code, $this->lab->directory], [], $pipes, dirname(__DIR__, 3));
            self::assertIsResource($proc);
            self::assertSame($expected, proc_close($proc));
            $lock->release($id);
        }
    }

    public function testForeignOrExpiredTokenCannotPost(): void
    {
        $lab = $this->lab;
        $guide = GreFixtures::carrierGuide();
        $identity = TestCertificates::identity();
        foreach (
            [
            new AccessToken('demo', 'Bearer', new \DateTimeImmutable('-1 hour'), $lab->context->cacheKey()),
            new AccessToken('demo', 'Bearer', new \DateTimeImmutable('+1 hour'), 'other'),
            ] as $token
        ) {
            try {
                $lab->worker()->submit($guide, $identity, SignatureProfile::testOnlySha256(), $token);
                self::fail('Se admitió token inválido.');
            } catch (CpeException) {
                self::assertCount(0, $lab->http->requests());
            }
        }
    }

    public function testForeignCdrIsIsolatedAndRetainsTicket(): void
    {
        $lab = $this->lab;
        $guide = GreFixtures::carrierGuide();
        $lab->queueTicket();
        $lab->worker()->submit($guide, TestCertificates::identity(), SignatureProfile::testOnlySha256(), $lab->token);
        $bytes = $lab->queueCdr('0', 'V001-2');
        try {
            $lab->worker()->recoverCdr($guide->id(), $lab->token);
            self::fail('CDR ajena aceptada.');
        } catch (CpeException) {
            $attempt = $lab->worker()->status($guide->id());
            self::assertSame(WorkflowState::ReconciliationRequired, $attempt->state);
            self::assertSame(GreLab::TICKET, $attempt->ticket?->number());
            self::assertFalse($attempt->allowsTransit());
            self::assertNull($attempt->status?->cdrZip);
            $row = $lab->connect()->query('SELECT quarantined_zip FROM gre_history WHERE quarantined_zip IS NOT NULL');
            self::assertNotFalse($row);
            self::assertSame($bytes, $row->fetchColumn());
        }
    }
}
