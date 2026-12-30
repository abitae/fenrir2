<?php

declare(strict_types=1);

namespace Open9\Cpe\Tests\Support;

use DateTimeImmutable;
use Nyholm\Psr7\Factory\Psr17Factory;
use Open9\Cpe\Archive\ArchiveBuilder;
use Open9\Cpe\Archive\HashEncoding;
use Open9\Cpe\Archive\ZipInspector;
use Open9\Cpe\Core\Clock\SystemClock;
use Open9\Cpe\Core\Storage\FileDocumentLock;
use Open9\Cpe\Gre\CarrierService;
use Open9\Cpe\Gre\CdrParser;
use Open9\Cpe\Gre\GreGateway;
use Open9\Cpe\Gre\SqliteGreJournal;
use Open9\Cpe\Signature\XmlSigner;
use Open9\Cpe\Transport\OAuth\AccessToken;
use Open9\Cpe\Transport\OAuth\OAuthCredentials;
use Open9\Cpe\Transport\OAuth\ServiceScope;
use Open9\Cpe\Validation\CarrierGuideValidator;
use Open9\Cpe\Xml\Parser\SafeXml;
use PDO;
use RuntimeException;
use ZipArchive;

final readonly class GreLab
{
    public const TICKET = '7f7b00ab-4fee-4ae2-9e04-fbd16ca18677';

    public string $directory;
    public MockHttpClient $http;
    public OAuthCredentials $context;
    public AccessToken $token;

    public function __construct(private ?string $sharedDirectory = null, bool $sender = false)
    {
        $this->directory = $sharedDirectory
            ?? sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'o9-' . bin2hex(random_bytes(8));
        if ($sharedDirectory === null) {
            mkdir($this->directory, 0700);
        }
        $this->http = new MockHttpClient();
        $this->context = new OAuthCredentials(
            'lab',
            'mock',
            ($sender ? GreFixtures::senderGuidePrivate() : GreFixtures::carrierGuide())->id()->issuerRuc(),
            'demo',
            'mock',
            ServiceScope::Gre,
            'offline',
        );
        $this->token = new AccessToken('demo', 'Bearer', new DateTimeImmutable('+1 hour'), $this->context->cacheKey());
    }

    public function connect(): PDO
    {
        return new PDO('sqlite:' . $this->directory . DIRECTORY_SEPARATOR . 'journal.db');
    }

    public function worker(?CarrierGuideValidator $validator = null): CarrierService
    {
        $factory = new Psr17Factory();
        $parser = new CdrParser(new SafeXml(), new ZipInspector());
        $gateway = new GreGateway(
            $this->http,
            $factory,
            $factory,
            $parser,
            HashEncoding::Hex,
            'https://mock.invalid/comprobantes',
        );
        return new CarrierService(
            $this->context,
            new SqliteGreJournal($this->connect(), 'offline', $parser),
            new FileDocumentLock($this->directory),
            $gateway,
            new XmlSigner(new SafeXml(), new SystemClock()),
            new ArchiveBuilder(new ZipInspector()),
            $validator ?? new CarrierGuideValidator(),
        );
    }

    public function queueTicket(): void
    {
        $this->http->enqueue(['body' => json_encode([
            'numTicket' => self::TICKET,
            'fecRecepcion' => '2026-12-29T11:00:00',
        ], JSON_THROW_ON_ERROR)]);
    }

    public function queueCdr(string $code = '0', string $reference = 'V001-1'): string
    {
        $xml = '<ApplicationResponse xmlns="urn:oasis:names:specification:ubl:schema:xsd:ApplicationResponse-2"'
            . ' xmlns:cac="urn:oasis:names:specification:ubl:schema:xsd:CommonAggregateComponents-2"'
            . ' xmlns:cbc="urn:oasis:names:specification:ubl:schema:xsd:CommonBasicComponents-2">'
            . '<cbc:Note>Observación ficticia</cbc:Note>'
            . '<cac:DocumentResponse><cac:Response><cbc:ResponseCode>' . $code . '</cbc:ResponseCode>'
            . '</cac:Response><cac:DocumentReference><cbc:ID>' . $reference . '</cbc:ID></cac:DocumentReference>'
            . '</cac:DocumentResponse></ApplicationResponse>';
        $path = $this->directory . DIRECTORY_SEPARATOR . 'cdr.zip';
        $zip = new ZipArchive();
        $zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $stem = $this->context->ruc()->value() === '20100000002' ? '20100000002-09-T001-10' : '20100000001-31-V001-1';
        $zip->addFromString('R-' . $stem . '.xml', $xml);
        $zip->close();
        $bytes = file_get_contents($path);
        if ($bytes === false) {
            throw new RuntimeException('Falta el ZIP simulado.');
        }
        $this->http->enqueue(['body' => json_encode([
            'codRespuesta' => '0',
            'indCdrGenerado' => '1',
            'arcCdr' => base64_encode($bytes),
        ], JSON_THROW_ON_ERROR)]);
        return $bytes;
    }

    public function cleanup(): void
    {
        if ($this->sharedDirectory !== null) {
            return;
        }
        foreach (glob($this->directory . DIRECTORY_SEPARATOR . '*') ?: [] as $file) {
            unlink($file);
        }
        rmdir($this->directory);
    }
}
