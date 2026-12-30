<?php

declare(strict_types=1);

namespace Open9\Cpe\Tests\Unit\Gre;

use Open9\Cpe\Core\Exception\CpeException;
use Open9\Cpe\Core\ValueObject\DocumentId;
use Open9\Cpe\Document\Gre\CarrierGuide;
use Open9\Cpe\Document\Gre\RelatedDocument;
use Open9\Cpe\Document\Gre\SenderGuide;
use Open9\Cpe\Document\Gre\Shipment;
use Open9\Cpe\Tests\Support\GreFixtures;
use Open9\Cpe\Validation\CarrierGuideValidator;
use Open9\Cpe\Validation\MatrixXPathValidator;
use Open9\Cpe\Validation\RuleMatrix;
use Open9\Cpe\Validation\SenderGuideLookup;
use Open9\Cpe\Xml\Builder\CarrierGuideXmlBuilder;
use Open9\Cpe\Xml\Parser\SafeXml;
use PHPUnit\Framework\TestCase;

final class CarrierConsolidationTest extends TestCase
{
    public function testCompareEachSenderGuideWithCarrier(): void
    {
        $guide = GreFixtures::carrierGuide();
        self::assertTrue((new CarrierGuideValidator())->validate($guide)->isValid());
        $a = GreFixtures::senderGuidePrivate();
        $pair = CarrierGuide::create(
            $guide->id(),
            $guide->issueAt(),
            $guide->carrier(),
            $guide->sender(),
            $guide->recipient(),
            $guide->shipment(),
            [$guide->relatedDocuments()[0], new RelatedDocument('09', 'T001-11', $guide->sender()->ruc())],
            $guide->items(),
        );
        self::assertNotEmpty((new CarrierGuideXmlBuilder())->build($pair)->bytes());
        self::assertFalse((new CarrierGuideValidator())->validate($pair)->isValid());
        foreach (['compatible', 'destinatario', 'partida', 'llegada', 'pendientes'] as $scenario) {
            $shipment = $a->shipment();
            $b = SenderGuide::create(
                DocumentId::fromParts('20100000002', '09', 'T001', 11),
                $a->issueAt(),
                $a->sender(),
                $scenario === 'destinatario' ? $a->sender() : $a->recipient(),
                new Shipment(
                    $scenario === 'partida' ? $shipment->arrival() : $shipment->departure(),
                    $scenario === 'llegada' ? $shipment->departure() : $shipment->arrival(),
                    $shipment->grossWeight(),
                ),
                [],
                $a->items(),
            );
            $lookup = $this->createStub(SenderGuideLookup::class);
            $lookup->method('find')->willReturnCallback(static fn (RelatedDocument $ref) =>
                $ref->number() === 'T001-10' ? $a : ($scenario === 'pendientes' ? null : $b));
            $validator = new CarrierGuideValidator($lookup);
            $report = $validator->validate($pair);
            self::assertSame($scenario === 'compatible', $report->isValid(), $scenario);
            if (!$report->isValid()) {
                self::assertSame('relatedDocuments.T001-11', $report->issues()[0]->path);
                self::assertStringContainsString($scenario, $report->issues()[0]->message);
            }
        }
        $this->expectException(CpeException::class);
        (new CarrierGuideValidator())->assertReady($pair);
    }

    public function testMatrixChecksValuesAttributesAndEveryDriver(): void
    {
        $matrix = RuleMatrix::load(dirname(__DIR__, 3) . '/resources/rules/gre31-matrix.json');
        $validator = new MatrixXPathValidator(new SafeXml());
        $xml = (new CarrierGuideXmlBuilder())->build(GreFixtures::carrierGuide(true, true))->bytes();
        self::assertTrue($validator->validate($xml, $matrix, false)->isValid());
        foreach (
            [
            ['>2.1<', '>0.0<'],
            ['<cbc:UBLVersionID>2.1</cbc:UBLVersionID>', ''],
            ['<cbc:CustomizationID>2.0</cbc:CustomizationID>', ''],
            ['<cbc:JobTitle>Principal</cbc:JobTitle>', ''],
            ['<cbc:ID>ABC123</cbc:ID>', ''],
            ['>20100000001<', '><'],
            ['Q12345678', '000000000'],
            ['TUC1234567', 'BAD'],
            ['SEC001', '00'],
            ['unitCode="KGM"', ''],
            ['>Q12345678<', '><'],

            ['>2.0<', '>1.0<'],
            [' schemeID="6"', ''],
            [' schemeID="6"', ' schemeID="1"'],
            ['>31<', '>09<'],
            ['Secundario</cbc:JobTitle>', 'Principal</cbc:JobTitle>'],
            ['schemeID="1">87654321', '>87654321'],
            ['TUCSEC0001', 'BAD'],
            ['Q87654321', '000000000'],
            ['unitCode="KGM"', 'unitCode="BAD"'],
            ['>12.500<', '>0.000<'],
            ['ABC123', '000000'],
            ['<cbc:UBLVersionID>', '<cbc:UBLVersionID>2.1</cbc:UBLVersionID><cbc:UBLVersionID>'],
            ] as [$from, $to]
        ) {
            $changed = str_replace($from, $to, $xml);
            self::assertNotSame($xml, $changed, $from);
            self::assertFalse($validator->validate($changed, $matrix, false)->isValid(), $from);
        }
    }
}
