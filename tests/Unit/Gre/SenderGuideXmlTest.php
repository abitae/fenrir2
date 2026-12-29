<?php

declare(strict_types=1);

namespace Open9\Cpe\Tests\Unit\Gre;

use Open9\Cpe\Tests\Support\GreFixtures;
use Open9\Cpe\Validation\CarrierGuideValidator;
use Open9\Cpe\Validation\SenderGuideValidator;
use Open9\Cpe\Xml\Builder\CarrierGuideXmlBuilder;
use Open9\Cpe\Xml\Builder\SenderGuideXmlBuilder;
use Open9\Cpe\Xml\Parser\SafeXml;
use PHPUnit\Framework\TestCase;

final class SenderGuideXmlTest extends TestCase
{
    public function testBuildsIndependentGre09(): void
    {
        $guide = GreFixtures::senderGuidePrivate();
        self::assertTrue((new SenderGuideValidator())->validate($guide)->isValid());

        $xml = (new SenderGuideXmlBuilder())->build($guide);
        $safe = new SafeXml();
        $document = $safe->load($xml->bytes());

        self::assertSame('09', $safe->stringValue($document, '/DespatchAdvice/cbc:DespatchAdviceTypeCode'));
        self::assertSame('T001-10', $safe->stringValue($document, '/DespatchAdvice/cbc:ID'));
        self::assertSame('01', $safe->stringValue($document, '/DespatchAdvice/cac:Shipment/cbc:HandlingCode'));
        self::assertSame(
            '02',
            $safe->stringValue($document, '/DespatchAdvice/cac:Shipment/cac:ShipmentStage/cbc:TransportModeCode')
        );
        self::assertSame(
            '20100000002',
            $safe->stringValue(
                $document,
                '/DespatchAdvice/cac:DespatchSupplierParty/cac:Party/cac:PartyIdentification/cbc:ID'
            )
        );
    }

    public function testCarrierGuideRegressionStillUsesType31(): void
    {
        $xml = (new CarrierGuideXmlBuilder())->build(GreFixtures::carrierGuide());
        $safe = new SafeXml();
        $document = $safe->load($xml->bytes());
        self::assertSame('31', $safe->stringValue($document, '/DespatchAdvice/cbc:DespatchAdviceTypeCode'));
        self::assertTrue((new CarrierGuideValidator())->validate(GreFixtures::carrierGuide())->isValid());
        self::assertStringNotContainsString('HandlingCode', $xml->bytes());
    }
}
