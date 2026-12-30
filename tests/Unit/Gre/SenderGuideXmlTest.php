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

    public function testSenderMatrixAndPublicTransport(): void
    {
        $private = GreFixtures::senderGuidePrivate();
        $shipment = $private->shipment();
        $public = \Open9\Cpe\Document\Gre\SenderGuide::create(
            $private->id(),
            $private->issueAt(),
            $private->sender(),
            $private->recipient(),
            new \Open9\Cpe\Document\Gre\Shipment(
                $shipment->departure(),
                $shipment->arrival(),
                $shipment->grossWeight(),
                handlingCode: '01',
                transportModeCode: '01',
                carrier: GreFixtures::carrierGuide()->carrier(),
                carrierDeliveryDate: $private->issueAt(),
            ),
            [],
            $private->items(),
        );
        $validator = new \Open9\Cpe\Validation\MatrixXPathValidator(new SafeXml());
        $matrix = \Open9\Cpe\Validation\RuleMatrix::load(dirname(__DIR__, 3) . '/resources/rules/gre09-matrix.json');
        self::assertCount(80, $matrix->fields());
        $builder = new SenderGuideXmlBuilder();
        $bytes = $builder->build($public)->bytes();
        self::assertTrue((new SenderGuideValidator())->validate($public)->isValid());
        self::assertTrue($validator->validate($bytes, $matrix, false)->isValid());
        self::assertStringContainsString('20100000001', $bytes);
        self::assertStringNotContainsString('DriverPerson', $bytes);
        $mutations = [
            ['>2.1<', '><'],
            ['>2.1<', '>0.0<'],
            ['>2.0<', '><'],
            ['>2.0<', '>0.0<'],
            ['>09<', '><'],
            ['>09<', '>31<'],
            [' schemeID="6"', ''],
            [' schemeID="6"', ' schemeID="1"'],
            ['>01</cbc:TransportModeCode>', '></cbc:TransportModeCode>'],
            ['>01</cbc:TransportModeCode>', '>99</cbc:TransportModeCode>'],
            ['>2026-12-29</cbc:OccurrenceDate>', '></cbc:OccurrenceDate>'],
        ];
        foreach ($mutations as [$from, $to]) {
            $changed = str_replace($from, $to, $bytes);
            self::assertNotSame($bytes, $changed, $from);
            self::assertFalse($validator->validate($changed, $matrix, false)->isValid(), $from);
        }
        $missing = str_replace('>2026-12-29</cbc:StartDate>', '></cbc:StartDate>', $builder->build($private)->bytes());
        self::assertFalse($validator->validate($missing, $matrix, false)->isValid());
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
