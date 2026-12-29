<?php

declare(strict_types=1);

namespace Open9\Cpe\Tests\Unit\Gre;

use Open9\Cpe\Core\Exception\InvalidValue;
use Open9\Cpe\Core\ValueObject\DocumentId;
use Open9\Cpe\Document\Gre\CarrierGuide;
use Open9\Cpe\Tests\Support\GreFixtures;
use Open9\Cpe\Validation\CarrierGuideValidator;
use Open9\Cpe\Validation\MatrixXPathValidator;
use Open9\Cpe\Validation\RuleMatrix;
use Open9\Cpe\Validation\XmlSchemaValidator;
use Open9\Cpe\Xml\Builder\CarrierGuideXmlBuilder;
use Open9\Cpe\Xml\Parser\SafeXml;
use PHPUnit\Framework\TestCase;

final class CarrierGuideXmlTest extends TestCase
{
    public function testBuildsUnsignedGre31WithSeparatedRoles(): void
    {
        $guide = GreFixtures::carrierGuide();
        $report = (new CarrierGuideValidator())->validate($guide);
        self::assertTrue($report->isValid());

        $xml = (new CarrierGuideXmlBuilder())->build($guide);
        $safe = new SafeXml();
        $document = $safe->load($xml->bytes());

        self::assertSame('2.1', $safe->stringValue($document, '/DespatchAdvice/cbc:UBLVersionID'));
        self::assertSame('2.0', $safe->stringValue($document, '/DespatchAdvice/cbc:CustomizationID'));
        self::assertSame('31', $safe->stringValue($document, '/DespatchAdvice/cbc:DespatchAdviceTypeCode'));
        self::assertSame('V001-1', $safe->stringValue($document, '/DespatchAdvice/cbc:ID'));
        self::assertSame(
            '20100000001',
            $safe->stringValue(
                $document,
                '/DespatchAdvice/cac:DespatchSupplierParty/cac:Party/cac:PartyIdentification/cbc:ID'
            )
        );
        self::assertSame(
            '20100000002',
            $safe->stringValue(
                $document,
                '/DespatchAdvice/cac:Shipment/cac:Delivery/cac:Despatch/'
                . 'cac:DespatchParty/cac:PartyIdentification/cbc:ID'
            )
        );
        self::assertSame('SUNAT_Envio', $safe->stringValue($document, '/DespatchAdvice/cac:Shipment/cbc:ID'));
        self::assertStringContainsString('&', htmlspecialchars('A & B', ENT_XML1));
        self::assertStringNotContainsString('<ds:Signature', $xml->bytes());

        $matrix = RuleMatrix::load(dirname(__DIR__, 3) . '/resources/rules/gre31-matrix.json');
        $xpathReport = (new MatrixXPathValidator($safe))->validate($xml->bytes(), $matrix, false);
        self::assertTrue(
            $xpathReport->isValid(),
            json_encode(
                array_map(static fn ($issue) => $issue->message, $xpathReport->issues()),
                JSON_THROW_ON_ERROR
            )
        );
    }

    public function testSecondaryVehicleAndSubcontractorUseOfficialXpaths(): void
    {
        $xml = (new CarrierGuideXmlBuilder())->build(GreFixtures::carrierGuide(true, true));
        $safe = new SafeXml();
        $document = $safe->load($xml->bytes());

        self::assertSame(
            'SEC001',
            $safe->stringValue(
                $document,
                '/DespatchAdvice/cac:Shipment/cac:TransportHandlingUnit/'
                . 'cac:TransportEquipment/cac:AttachedTransportEquipment/cbc:ID'
            )
        );
        self::assertSame(
            '20100000004',
            $safe->stringValue(
                $document,
                '/DespatchAdvice/cac:Shipment/cac:Consignment/cac:LogisticsOperatorParty/cac:PartyIdentification/cbc:ID'
            )
        );
        self::assertSame(
            'SUNAT_Envio',
            $safe->stringValue($document, '/DespatchAdvice/cac:Shipment/cac:Consignment/cbc:ID')
        );
    }

    public function testRejectsSenderSeriesAndType09(): void
    {
        $this->expectException(InvalidValue::class);
        DocumentId::fromParts('20100000001', '31', 'T001', 1);
    }

    public function testCarrierGuideRejectsType09Identity(): void
    {
        $guide = GreFixtures::carrierGuide();
        $this->expectException(InvalidValue::class);
        CarrierGuide::create(
            DocumentId::fromParts('20100000001', '09', 'T001', 1),
            $guide->issueAt(),
            $guide->carrier(),
            $guide->sender(),
            $guide->recipient(),
            $guide->shipment(),
        );
    }

    public function testXsdValidationIsBlockedWithoutOfficialSchema(): void
    {
        $xml = (new CarrierGuideXmlBuilder())->build(GreFixtures::carrierGuide());
        $report = (new XmlSchemaValidator(new SafeXml(), dirname(__DIR__, 3) . '/resources/schemas'))
            ->validate($xml, 'UBL-DespatchAdvice-2.1.xsd');
        self::assertFalse($report->isValid());
        self::assertSame('XML-02', $report->issues()[0]->code);
    }

    public function testMultipleRelatedSenderGuidesMustShareIssuer(): void
    {
        $guide = GreFixtures::carrierGuide();
        $incompatible = CarrierGuide::create(
            $guide->id(),
            $guide->issueAt(),
            $guide->carrier(),
            $guide->sender(),
            $guide->recipient(),
            $guide->shipment(),
            [
                new \Open9\Cpe\Document\Gre\RelatedDocument(
                    '09',
                    'T001-10',
                    \Open9\Cpe\Core\ValueObject\Ruc::fromString('20100000002'),
                    'Guia A'
                ),
                new \Open9\Cpe\Document\Gre\RelatedDocument(
                    '09',
                    'T001-11',
                    \Open9\Cpe\Core\ValueObject\Ruc::fromString('20100000009'),
                    'Guia B'
                ),
            ],
            $guide->items(),
        );
        self::assertFalse((new CarrierGuideValidator())->validate($incompatible)->isValid());
    }

    public function testEscapesSpecialCharacters(): void
    {
        $guide = GreFixtures::carrierGuide();
        $xml = (new CarrierGuideXmlBuilder())->build(
            CarrierGuide::create(
                $guide->id(),
                $guide->issueAt(),
                $guide->carrier(),
                $guide->sender(),
                $guide->recipient(),
                $guide->shipment(),
                $guide->relatedDocuments(),
                $guide->items(),
                'Obs A & B <tag>',
            )
        );
        self::assertStringContainsString('Obs A &amp; B &lt;tag&gt;', $xml->bytes());
    }
}
