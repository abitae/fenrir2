<?php

declare(strict_types=1);

namespace Open9\Cpe\Tests\Unit\Signature;

use Open9\Cpe\Archive\ArchiveBuilder;
use Open9\Cpe\Archive\HashEncoding;
use Open9\Cpe\Archive\ZipInspector;
use Open9\Cpe\Core\Clock\SystemClock;
use Open9\Cpe\Core\Exception\CpeException;
use Open9\Cpe\Signature\SignatureProfile;
use Open9\Cpe\Signature\SignatureVerifier;
use Open9\Cpe\Signature\XmlSigner;
use Open9\Cpe\Tests\Support\GreFixtures;
use Open9\Cpe\Tests\Support\TestCertificates;
use Open9\Cpe\Xml\Builder\CarrierGuideXmlBuilder;
use Open9\Cpe\Xml\Parser\SafeXml;
use Open9\Cpe\Xml\SignedXml;
use PHPUnit\Framework\TestCase;
use ZipArchive;

final class SignatureAndZipTest extends TestCase
{
    public function testSignsAndVerifiesThenDetectsTampering(): void
    {
        $unsigned = (new CarrierGuideXmlBuilder())->build(GreFixtures::carrierGuide());
        $profile = SignatureProfile::testOnlySha256();
        $identity = TestCertificates::identity();
        $signed = (new XmlSigner(new SafeXml(), new SystemClock()))->sign($unsigned, $identity, $profile);

        $report = (new SignatureVerifier(new SafeXml()))->verify($signed, $profile);
        self::assertTrue($report->isValid(), implode('; ', $report->errors()));
        self::assertTrue($profile->isTestOnly());

        $tampered = new SignedXml(
            str_replace('Transportes Ficticios SAC', 'Transportes Alterados SAC', $signed->bytes()),
            $signed->documentId(),
            $signed->rootLocalName(),
            $signed->profileSource(),
        );
        $tamperedReport = (new SignatureVerifier(new SafeXml()))->verify($tampered, $profile);
        self::assertFalse($tamperedReport->isValid());
    }

    public function testRejectsWrongCertificateExpiryReferenceDuplicateAndProfile(): void
    {
        $xml = (new CarrierGuideXmlBuilder())->build(GreFixtures::carrierGuide());
        $profile = SignatureProfile::testOnlySha256();
        $identity = TestCertificates::identity();
        $safe = new SafeXml();
        $signed = (new XmlSigner($safe, new SystemClock()))->sign($xml, $identity, $profile);
        $verifier = new SignatureVerifier($safe);
        self::assertFalse($verifier->verify($signed, $profile, TestCertificates::identity())->isValid());
        $late = new \Open9\Cpe\Core\Clock\FixedClock(new \DateTimeImmutable('+7 days'));
        self::assertFalse((new SignatureVerifier($safe, $late))->verify($signed, $profile, $identity)->isValid());
        $wrong = new SignatureProfile(
            $profile->canonicalizationUri(),
            $profile->signatureMethodUri(),
            $profile->digestMethodUri(),
            'invalid',
            'TEST_ONLY',
        );
        self::assertFalse($verifier->verify($signed, $wrong, $identity)->isValid());
        foreach (
            [
            str_replace('URI=""', 'URI="#otro"', $signed->bytes()),
            str_replace('</ds:Signature>', '</ds:Signature><ds:Signature/>', $signed->bytes()),
            ] as $bytes
        ) {
            self::assertNotSame($signed->bytes(), $bytes);
            $changed = new SignedXml($bytes, $xml->documentId(), $xml->rootLocalName(), $profile->source());
            self::assertFalse($verifier->verify($changed, $profile, $identity)->isValid());
        }
    }

    public function testPacksZipWithCanonicalNameAndHash(): void
    {
        $unsigned = (new CarrierGuideXmlBuilder())->build(GreFixtures::carrierGuide());
        $signed = (new XmlSigner(new SafeXml(), new SystemClock()))
            ->sign($unsigned, TestCertificates::identity(), SignatureProfile::testOnlySha256());
        $archive = (new ArchiveBuilder(new ZipInspector()))->pack($unsigned->documentId(), $signed);

        self::assertSame('20100000001-31-V001-1.zip', $archive->zipFileName());
        self::assertSame(hash('sha256', $archive->zipBytes()), $archive->zipSha256(HashEncoding::Hex));
        self::assertNotSame('', $archive->zipSha256(HashEncoding::Base64));
    }

    public function testRejectsZipTraversalAndMultipleXml(): void
    {
        $tmp = tempnam(sys_get_temp_dir(), 'bad');
        self::assertNotFalse($tmp);
        $zip = new ZipArchive();
        $zip->open($tmp, ZipArchive::OVERWRITE);
        $zip->addFromString('../evil.xml', '<a/>');
        $zip->close();
        $bytes = file_get_contents($tmp);
        @unlink($tmp);
        self::assertNotFalse($bytes);

        $this->expectException(CpeException::class);
        (new ZipInspector())->inspect($bytes);
    }

    public function testRejectsMultipleXml(): void
    {
        $tmp = tempnam(sys_get_temp_dir(), 'multi');
        self::assertNotFalse($tmp);
        $zip = new ZipArchive();
        $zip->open($tmp, ZipArchive::OVERWRITE);
        $zip->addFromString('a.xml', '<a/>');
        $zip->addFromString('b.xml', '<b/>');
        $zip->close();
        $bytes = file_get_contents($tmp);
        @unlink($tmp);
        self::assertNotFalse($bytes);

        $this->expectException(CpeException::class);
        (new ZipInspector())->inspect($bytes);
    }

    public function testRejectsNameMismatch(): void
    {
        $tmp = tempnam(sys_get_temp_dir(), 'name');
        self::assertNotFalse($tmp);
        $zip = new ZipArchive();
        $zip->open($tmp, ZipArchive::OVERWRITE);
        $zip->addFromString('otro.xml', '<a/>');
        $zip->close();
        $named = file_get_contents($tmp);
        @unlink($tmp);
        self::assertNotFalse($named);

        $this->expectException(CpeException::class);
        (new ZipInspector())->inspect($named, '20100000001-31-V001-1.xml');
    }
}
