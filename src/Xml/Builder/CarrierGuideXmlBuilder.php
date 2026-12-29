<?php

declare(strict_types=1);

namespace Open9\Cpe\Xml\Builder;

use Open9\Cpe\Core\Exception\CpeException;
use Open9\Cpe\Document\Gre\CarrierGuide;
use Open9\Cpe\Xml\NamespaceRegistry;
use Open9\Cpe\Xml\UnsignedXml;

final class CarrierGuideXmlBuilder
{
    public function build(CarrierGuide $guide): UnsignedXml
    {
        $writer = new UblWriter('DespatchAdvice', NamespaceRegistry::gre());
        $support = new GreXmlSupport($writer);
        $root = $writer->root();

        $writer->appendSignaturePlaceholder();
        $writer->cbc($root, 'UBLVersionID', '2.1');
        $writer->cbc($root, 'CustomizationID', '2.0');
        $writer->cbc($root, 'ID', $guide->id()->seriesAndNumber());
        $writer->cbc($root, 'IssueDate', $guide->issueAt()->format('Y-m-d'));
        $writer->cbc($root, 'IssueTime', $guide->issueAt()->format('H:i:s'));
        $support->typeCode($root, '31');
        if ($guide->note() !== null) {
            $writer->cbc($root, 'Note', $guide->note());
        }

        foreach ($guide->relatedDocuments() as $related) {
            $support->relatedDocument($root, $related);
        }

        $supplier = $writer->cac($root, 'DespatchSupplierParty');
        $supplierParty = $writer->cac($supplier, 'Party');
        $support->partyIdentification($supplierParty, $guide->carrier());
        $support->legalName($supplierParty, $guide->carrier());

        $customer = $writer->cac($root, 'DeliveryCustomerParty');
        $customerParty = $writer->cac($customer, 'Party');
        $support->partyIdentification($customerParty, $guide->recipient());
        $support->legalName($customerParty, $guide->recipient());

        if ($guide->freightPayer() !== null) {
            $originator = $writer->cac($root, 'OriginatorCustomerParty');
            $originatorParty = $writer->cac($originator, 'Party');
            $support->partyIdentification($originatorParty, $guide->freightPayer());
            $support->legalName($originatorParty, $guide->freightPayer());
        }

        $shipmentNode = $writer->cac($root, 'Shipment');
        $writer->cbc($shipmentNode, 'ID', 'SUNAT_Envio');
        $support->weight($shipmentNode, 'GrossWeightMeasure', $guide->shipment()->grossWeight());
        foreach ($guide->shipment()->specialInstructions() as $instruction) {
            $writer->cbc($shipmentNode, 'SpecialInstructions', $instruction);
        }

        $stage = $writer->cac($shipmentNode, 'ShipmentStage');
        if ($guide->shipment()->startDate() !== null) {
            $period = $writer->cac($stage, 'TransitPeriod');
            $writer->cbc($period, 'StartDate', $guide->shipment()->startDate()->format('Y-m-d'));
        }

        $carrierPartyNode = $writer->cac($stage, 'CarrierParty');
        if ($guide->shipment()->mtcRegistration() !== null) {
            $legal = $writer->cac($carrierPartyNode, 'PartyLegalEntity');
            $writer->cbc($legal, 'CompanyID', $guide->shipment()->mtcRegistration());
        }

        if ($guide->shipment()->principalDriver() !== null) {
            $support->driver($stage, $guide->shipment()->principalDriver());
        }
        foreach ($guide->shipment()->secondaryDrivers() as $driver) {
            $support->driver($stage, $driver);
        }

        $delivery = $writer->cac($shipmentNode, 'Delivery');
        $support->location($delivery, 'DeliveryAddress', $guide->shipment()->arrival(), false);
        $despatch = $writer->cac($delivery, 'Despatch');
        $despatchParty = $writer->cac($despatch, 'DespatchParty');
        $support->partyIdentification($despatchParty, $guide->sender());
        $support->legalName($despatchParty, $guide->sender());
        $support->location($despatch, 'DespatchAddress', $guide->shipment()->departure(), false);

        if ($guide->shipment()->mainVehicle() !== null) {
            $handling = $writer->cac($shipmentNode, 'TransportHandlingUnit');
            $support->vehicleEquipment(
                $handling,
                $guide->shipment()->mainVehicle(),
                $guide->shipment()->secondaryVehicles()
            );
        }

        if ($guide->shipment()->subcontractor() !== null) {
            $consignment = $writer->cac($shipmentNode, 'Consignment');
            $writer->cbc($consignment, 'ID', 'SUNAT_Envio');
            $operator = $writer->cac($consignment, 'LogisticsOperatorParty');
            $support->partyIdentification($operator, $guide->shipment()->subcontractor());
            $support->legalName($operator, $guide->shipment()->subcontractor());
        }

        foreach ($guide->items() as $item) {
            $support->item($root, $item);
        }

        $xml = $writer->toXml();
        if ($xml === '') {
            throw new CpeException('El builder GRE 31 produjo XML vacío.');
        }

        return new UnsignedXml($xml, $guide->id(), 'DespatchAdvice');
    }
}
