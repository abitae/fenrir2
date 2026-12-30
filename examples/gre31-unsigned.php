<?php

declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

use Open9\Cpe\Core\ValueObject\Decimal;
use Open9\Cpe\Core\ValueObject\DocumentId;
use Open9\Cpe\Core\ValueObject\IdentityDocument;
use Open9\Cpe\Core\ValueObject\Ruc;
use Open9\Cpe\Core\ValueObject\Ubigeo;
use Open9\Cpe\Document\Common\Party;
use Open9\Cpe\Document\Gre\CarrierGuide;
use Open9\Cpe\Document\Gre\Driver;
use Open9\Cpe\Document\Gre\DriverRole;
use Open9\Cpe\Document\Gre\RelatedDocument;
use Open9\Cpe\Document\Gre\Shipment;
use Open9\Cpe\Document\Gre\ShipmentItem;
use Open9\Cpe\Document\Gre\TransportLocation;
use Open9\Cpe\Document\Gre\Vehicle;
use Open9\Cpe\Document\Gre\Weight;
use Open9\Cpe\Validation\CarrierGuideValidator;
use Open9\Cpe\Xml\Builder\CarrierGuideXmlBuilder;
use Open9\Cpe\Xml\Parser\SafeXml;

$guide = CarrierGuide::create(
    DocumentId::fromParts('20100000001', '31', 'V001', 1),
    new DateTimeImmutable('2026-12-29T11:00:00-05:00'),
    Party::withRuc(Ruc::fromString('20100000001'), 'Transportes Ficticios SAC'),
    Party::withRuc(Ruc::fromString('20100000002'), 'Remitente Ficticio SAC'),
    Party::withRuc(Ruc::fromString('20100000003'), 'Destinatario Ficticio SAC'),
    new Shipment(
        departure: new TransportLocation(Ubigeo::fromString('150101'), 'Av Partida 123'),
        arrival: new TransportLocation(Ubigeo::fromString('150122'), 'Av Llegada 456'),
        grossWeight: new Weight(Decimal::fromString('12.500', 3), 'KGM'),
        startDate: new DateTimeImmutable('2026-12-29'),
        mainVehicle: new Vehicle('ABC123', 'TUC1234567'),
        principalDriver: new Driver(
            DriverRole::Principal,
            IdentityDocument::fromParts('1', '12345678'),
            'Conductor Principal',
            'Q12345678'
        ),
    ),
    [new RelatedDocument('09', 'T001-10', Ruc::fromString('20100000002'), 'Guia remitente')],
    [new ShipmentItem(1, Decimal::fromString('2.000', 3), 'NIU', 'Cajas ficticias')],
);

$report = (new CarrierGuideValidator())->validate($guide);
if (!$report->isValid()) {
    fwrite(STDERR, "La guía de ejemplo no pasó validación local.\n");
    exit(1);
}

$xml = (new CarrierGuideXmlBuilder())->build($guide);
$safe = new SafeXml();
$document = $safe->load($xml->bytes());
$type = $safe->stringValue($document, '/DespatchAdvice/cbc:DespatchAdviceTypeCode');

fwrite(STDOUT, $xml->documentId()->filenameStem() . ' | tipo ' . $type . ' | XML sin firmar' . PHP_EOL);
