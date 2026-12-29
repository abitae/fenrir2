<?php

declare(strict_types=1);

namespace Open9\Cpe\Xml\Builder;

use Open9\Cpe\Core\Exception\CpeException;
use Open9\Cpe\Document\Gre\SenderGuide;
use Open9\Cpe\Xml\NamespaceRegistry;
use Open9\Cpe\Xml\UnsignedXml;

final class SenderGuideXmlBuilder
{
    public function build(SenderGuide $guide): UnsignedXml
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
        $support->typeCode($root, '09');
        if ($guide->note() !== null) {
            $writer->cbc($root, 'Note', $guide->note());
        }

        foreach ($guide->relatedDocuments() as $related) {
            $support->relatedDocument($root, $related);
        }

        $supplier = $writer->cac($root, 'DespatchSupplierParty');
        $supplierParty = $writer->cac($supplier, 'Party');
        $support->partyIdentification($supplierParty, $guide->sender());
        $support->legalName($supplierParty, $guide->sender());

        $customer = $writer->cac($root, 'DeliveryCustomerParty');
        $customerParty = $writer->cac($customer, 'Party');
        $support->partyIdentification($customerParty, $guide->recipient());
        $support->legalName($customerParty, $guide->recipient());

        if ($guide->supplier() !== null) {
            $seller = $writer->cac($root, 'SellerSupplierParty');
            $sellerParty = $writer->cac($seller, 'Party');
            $support->partyIdentification($sellerParty, $guide->supplier());
            $support->legalName($sellerParty, $guide->supplier());
        }

        if ($guide->buyer() !== null) {
            $buyer = $writer->cac($root, 'BuyerCustomerParty');
            $buyerParty = $writer->cac($buyer, 'Party');
            $support->partyIdentification($buyerParty, $guide->buyer());
            $support->legalName($buyerParty, $guide->buyer());
        }

        $shipmentNode = $writer->cac($root, 'Shipment');
        $writer->cbc($shipmentNode, 'ID', 'SUNAT_Envio');
        if ($guide->shipment()->handlingCode() !== null) {
            $writer->cbc($shipmentNode, 'HandlingCode', $guide->shipment()->handlingCode());
        }
        if ($guide->shipment()->handlingInstructions() !== null) {
            $writer->cbc($shipmentNode, 'HandlingInstructions', $guide->shipment()->handlingInstructions());
        }
        $support->weight($shipmentNode, 'GrossWeightMeasure', $guide->shipment()->grossWeight());
        if ($guide->shipment()->itemsWeight() !== null) {
            $support->weight($shipmentNode, 'NetWeightMeasure', $guide->shipment()->itemsWeight());
        }
        if ($guide->shipment()->packageCount() !== null) {
            $writer->cbc(
                $shipmentNode,
                'TotalTransportHandlingUnitQuantity',
                (string) $guide->shipment()->packageCount()
            );
        }
        foreach ($guide->shipment()->specialInstructions() as $instruction) {
            $writer->cbc($shipmentNode, 'SpecialInstructions', $instruction);
        }

        $stage = $writer->cac($shipmentNode, 'ShipmentStage');
        if ($guide->shipment()->transportModeCode() !== null) {
            $writer->cbc($stage, 'TransportModeCode', $guide->shipment()->transportModeCode());
        }
        if ($guide->shipment()->startDate() !== null) {
            $period = $writer->cac($stage, 'TransitPeriod');
            $writer->cbc($period, 'StartDate', $guide->shipment()->startDate()->format('Y-m-d'));
        }
        if ($guide->shipment()->carrierDeliveryDate() !== null) {
            $event = $writer->cac($stage, 'LoadingTransportEvent');
            $writer->cbc($event, 'OccurrenceDate', $guide->shipment()->carrierDeliveryDate()->format('Y-m-d'));
        }
        if ($guide->shipment()->carrier() !== null) {
            $carrierParty = $writer->cac($stage, 'CarrierParty');
            $support->partyIdentification($carrierParty, $guide->shipment()->carrier());
            $support->legalName($carrierParty, $guide->shipment()->carrier());
            if ($guide->shipment()->mtcRegistration() !== null) {
                $legal = $writer->cac($carrierParty, 'PartyLegalEntity');
                $writer->cbc($legal, 'CompanyID', $guide->shipment()->mtcRegistration());
            }
        }
        if ($guide->shipment()->principalDriver() !== null) {
            $support->driver($stage, $guide->shipment()->principalDriver());
        }
        foreach ($guide->shipment()->secondaryDrivers() as $driver) {
            $support->driver($stage, $driver);
        }

        $delivery = $writer->cac($shipmentNode, 'Delivery');
        $support->location($delivery, 'DeliveryAddress', $guide->shipment()->arrival(), true);
        $despatch = $writer->cac($delivery, 'Despatch');
        $support->location($despatch, 'DespatchAddress', $guide->shipment()->departure(), true);

        if ($guide->shipment()->mainVehicle() !== null) {
            $handling = $writer->cac($shipmentNode, 'TransportHandlingUnit');
            $support->vehicleEquipment(
                $handling,
                $guide->shipment()->mainVehicle(),
                $guide->shipment()->secondaryVehicles()
            );
        }

        foreach ($guide->items() as $item) {
            $support->item($root, $item);
        }

        $xml = $writer->toXml();
        if ($xml === '') {
            throw new CpeException('El builder GRE 09 produjo XML vacío.');
        }

        return new UnsignedXml($xml, $guide->id(), 'DespatchAdvice');
    }
}
