<?php

declare(strict_types=1);

namespace Open9\Cpe\Xml\Builder;

use DOMElement;
use Open9\Cpe\Document\Common\Party;
use Open9\Cpe\Document\Gre\Driver;
use Open9\Cpe\Document\Gre\GeoPoint;
use Open9\Cpe\Document\Gre\RelatedDocument;
use Open9\Cpe\Document\Gre\ShipmentItem;
use Open9\Cpe\Document\Gre\TransportLocation;
use Open9\Cpe\Document\Gre\Vehicle;
use Open9\Cpe\Document\Gre\Weight;
use Open9\Cpe\Xml\NamespaceRegistry;

final class GreXmlSupport
{
    public function __construct(private UblWriter $writer)
    {
    }

    public function partyIdentification(DOMElement $party, Party $model): void
    {
        $identification = $this->writer->cac($party, 'PartyIdentification');
        $id = $this->writer->cbc($identification, 'ID', $model->identity()->number());
        $id->setAttribute('schemeID', $model->identity()->type()->value);
        $id->setAttribute('schemeName', 'Documento de Identidad');
        $id->setAttribute('schemeAgencyName', 'PE:SUNAT');
        $id->setAttribute('schemeURI', 'urn:pe:gob:sunat:cpe:see:gem:catalogos:catalogo06');
    }

    public function legalName(DOMElement $party, Party $model): void
    {
        $legal = $this->writer->cac($party, 'PartyLegalEntity');
        $this->writer->cbc($legal, 'RegistrationName', $model->legalName());
    }

    public function relatedDocument(DOMElement $root, RelatedDocument $document): void
    {
        $reference = $this->writer->cac($root, 'AdditionalDocumentReference');
        $this->writer->cbc($reference, 'ID', $document->number());
        if ($document->description() !== null) {
            $this->writer->cbc($reference, 'DocumentType', $document->description());
        }
        $this->writer->cbc($reference, 'DocumentTypeCode', $document->typeCode());
        if ($document->issuerRuc() !== null) {
            $issuer = $this->writer->cac($reference, 'IssuerParty');
            $identification = $this->writer->cac($issuer, 'PartyIdentification');
            $id = $this->writer->cbc($identification, 'ID', $document->issuerRuc()->value());
            $id->setAttribute('schemeID', '6');
        }
    }

    public function location(
        DOMElement $parent,
        string $nodeName,
        TransportLocation $location,
        bool $includeEstablishment
    ): void {

        $address = $this->writer->cac($parent, $nodeName);
        if ($location->ubigeo() !== null) {
            $this->writer->cbc($address, 'ID', $location->ubigeo()->value());
        }
        if ($includeEstablishment && $location->establishmentCode() !== null) {
            $code = $this->writer->cbc($address, 'AddressTypeCode', $location->establishmentCode());
            if ($location->associatedRuc() !== null) {
                $code->setAttribute('listID', $location->associatedRuc()->value());
            }
        }
        if ($location->line() !== null) {
            $line = $this->writer->cac($address, 'AddressLine');
            $this->writer->cbc($line, 'Line', $location->line());
        }
        if ($location->geoPoint() !== null) {
            $this->geo($address, $location->geoPoint());
        }
    }

    public function geo(DOMElement $address, GeoPoint $point): void
    {
        $coordinate = $this->writer->cac($address, 'LocationCoordinate');
        $this->writer->cbc($coordinate, 'LatitudeDegreesMeasure', $point->latitude()->value());
        $this->writer->cbc($coordinate, 'LongitudeDegreesMeasure', $point->longitude()->value());
    }

    public function driver(DOMElement $stage, Driver $driver): void
    {
        $person = $this->writer->cac($stage, 'DriverPerson');
        $id = $this->writer->cbc($person, 'ID', $driver->identity()->number());
        $id->setAttribute('schemeID', $driver->identity()->type()->value);
        $this->writer->cbc($person, 'FirstName', $driver->fullName());
        $this->writer->cbc($person, 'JobTitle', $driver->role()->value);
        $license = $this->writer->cac($person, 'IdentityDocumentReference');
        $this->writer->cbc($license, 'ID', $driver->licenseNumber());
    }

    /**
     * @param list<Vehicle> $secondary
     */
    public function vehicleEquipment(DOMElement $handling, Vehicle $main, array $secondary): void
    {
        $equipment = $this->writer->cac($handling, 'TransportEquipment');
        $this->writer->cbc($equipment, 'ID', $main->plate());
        if ($main->circulationCard() !== null) {
            $means = $this->writer->cac($equipment, 'ApplicableTransportMeans');
            $this->writer->cbc($means, 'RegistrationNationalityID', $main->circulationCard());
        }
        if ($main->authorizationNumber() !== null) {
            $auth = $this->writer->cac($equipment, 'ShipmentDocumentReference');
            $id = $this->writer->cbc($auth, 'ID', $main->authorizationNumber());
            if ($main->authorizationIssuerCode() !== null) {
                $id->setAttribute('schemeID', $main->authorizationIssuerCode());
            }
        }
        foreach ($secondary as $vehicle) {
            $attached = $this->writer->cac($equipment, 'AttachedTransportEquipment');
            $this->writer->cbc($attached, 'ID', $vehicle->plate());
            if ($vehicle->circulationCard() !== null) {
                $means = $this->writer->cac($attached, 'ApplicableTransportMeans');
                $this->writer->cbc($means, 'RegistrationNationalityID', $vehicle->circulationCard());
            }
            if ($vehicle->authorizationNumber() !== null) {
                $auth = $this->writer->cac($attached, 'ShipmentDocumentReference');
                $id = $this->writer->cbc($auth, 'ID', $vehicle->authorizationNumber());
                if ($vehicle->authorizationIssuerCode() !== null) {
                    $id->setAttribute('schemeID', $vehicle->authorizationIssuerCode());
                }
            }
        }
    }

    public function item(DOMElement $root, ShipmentItem $item): void
    {
        $line = $this->writer->cac($root, 'DespatchLine');
        $this->writer->cbc($line, 'ID', (string) $item->lineId());
        $quantity = $this->writer->cbc($line, 'DeliveredQuantity', $item->quantity()->value());
        $quantity->setAttribute('unitCode', $item->unitCode());
        $goods = $this->writer->cac($line, 'Item');
        $this->writer->cbc($goods, 'Description', $item->description());
        if ($item->sellerItemId() !== null) {
            $seller = $this->writer->cac($goods, 'SellersItemIdentification');
            $this->writer->cbc($seller, 'ID', $item->sellerItemId());
        }
        if ($item->sunatProductCode() !== null) {
            $classification = $this->writer->cac($goods, 'CommodityClassification');
            $this->writer->cbc($classification, 'ItemClassificationCode', $item->sunatProductCode());
        }
        if ($item->gtin() !== null) {
            $standard = $this->writer->cac($goods, 'StandardItemIdentification');
            $this->writer->cbc($standard, 'ID', $item->gtin());
        }
    }

    public function weight(DOMElement $shipment, string $node, Weight $weight): void
    {
        $measure = $this->writer->cbc($shipment, $node, $weight->value()->value());
        $measure->setAttribute('unitCode', $weight->unitCode());
    }

    public function typeCode(DOMElement $root, string $code): void
    {
        $element = $this->writer->cbc($root, 'DespatchAdviceTypeCode', $code);
        $element->setAttribute('listAgencyName', 'PE:SUNAT');
        $element->setAttribute('listName', 'Tipo de Documento');
        $element->setAttribute('listURI', 'urn:pe:gob:sunat:cpe:see:gem:catalogos:catalogo01');
    }

    public function writer(): UblWriter
    {
        return $this->writer;
    }

    public function ns(): string
    {
        return NamespaceRegistry::DESPATCH_ADVICE;
    }
}
