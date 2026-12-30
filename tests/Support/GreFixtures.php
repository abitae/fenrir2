<?php

declare(strict_types=1);

namespace Open9\Cpe\Tests\Support;

use DateTimeImmutable;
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
use Open9\Cpe\Document\Gre\SenderGuide;
use Open9\Cpe\Document\Gre\Shipment;
use Open9\Cpe\Document\Gre\ShipmentItem;
use Open9\Cpe\Document\Gre\TransportLocation;
use Open9\Cpe\Document\Gre\Vehicle;
use Open9\Cpe\Document\Gre\Weight;

final class GreFixtures
{
    public static function carrierGuide(bool $withSecondary = false, bool $withSubcontractor = false): CarrierGuide
    {
        $carrier = Party::withRuc(Ruc::fromString('20100000001'), 'Transportes Ficticios SAC');
        $sender = Party::withRuc(Ruc::fromString('20100000002'), 'Remitente Ficticio SAC');
        $recipient = Party::withRuc(Ruc::fromString('20100000003'), 'Destinatario Ficticio SAC');
        $secondaryVehicles = $withSecondary ? [new Vehicle('SEC001', 'TUCSEC0001')] : [];
        $secondaryDrivers = $withSecondary
            ? [new Driver(
                DriverRole::Secondary,
                IdentityDocument::fromParts('1', '87654321'),
                'Conductor Secundario',
                'Q87654321'
            )]
            : [];

        $shipment = new Shipment(
            departure: new TransportLocation(Ubigeo::fromString('150101'), 'Av Partida 123'),
            arrival: new TransportLocation(Ubigeo::fromString('150122'), 'Av Llegada 456'),
            grossWeight: new Weight(Decimal::fromString('12.500', 3), 'KGM'),
            startDate: new DateTimeImmutable('2026-12-29'),
            mainVehicle: new Vehicle('ABC123', 'TUC1234567'),
            secondaryVehicles: $secondaryVehicles,
            principalDriver: new Driver(
                DriverRole::Principal,
                IdentityDocument::fromParts('1', '12345678'),
                'Conductor Principal',
                'Q12345678'
            ),
            secondaryDrivers: $secondaryDrivers,
            mtcRegistration: 'MTC123',
            subcontractor: $withSubcontractor
                ? Party::withRuc(Ruc::fromString('20100000004'), 'Subcontratista Ficticio SAC')
                : null,
        );

        return CarrierGuide::create(
            DocumentId::fromParts('20100000001', '31', 'V001', 1),
            new DateTimeImmutable('2026-12-29T11:00:00-05:00'),
            $carrier,
            $sender,
            $recipient,
            $shipment,
            [new RelatedDocument('09', 'T001-10', Ruc::fromString('20100000002'), 'Guia remitente')],
            [new ShipmentItem(1, Decimal::fromString('2.000', 3), 'NIU', 'Cajas ficticias')],
        );
    }

    public static function senderGuidePrivate(): SenderGuide
    {
        $sender = Party::withRuc(Ruc::fromString('20100000002'), 'Remitente Ficticio SAC');
        $recipient = Party::withRuc(Ruc::fromString('20100000003'), 'Destinatario Ficticio SAC');
        $shipment = new Shipment(
            departure: new TransportLocation(Ubigeo::fromString('150101'), 'Av Partida 123'),
            arrival: new TransportLocation(Ubigeo::fromString('150122'), 'Av Llegada 456'),
            grossWeight: new Weight(Decimal::fromString('8.000', 3), 'KGM'),
            startDate: new DateTimeImmutable('2026-12-29'),
            mainVehicle: new Vehicle('XYZ987'),
            principalDriver: new Driver(
                DriverRole::Principal,
                IdentityDocument::fromParts('1', '12345678'),
                'Conductor Principal',
                'Q12345678'
            ),
            handlingCode: '01',
            transportModeCode: '02',
        );

        return SenderGuide::create(
            DocumentId::fromParts('20100000002', '09', 'T001', 10),
            new DateTimeImmutable('2026-12-29T11:00:00-05:00'),
            $sender,
            $recipient,
            $shipment,
            [],
            [new ShipmentItem(1, Decimal::fromString('1.000', 3), 'NIU', 'Bien ficticio')],
        );
    }
}
