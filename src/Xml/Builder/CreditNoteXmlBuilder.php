<?php

declare(strict_types=1);

namespace Open9\Cpe\Xml\Builder;

use Open9\Cpe\Document\Sale\CreditNote;
use Open9\Cpe\Xml\NamespaceRegistry;
use Open9\Cpe\Xml\UnsignedXml;

final class CreditNoteXmlBuilder
{
    public function build(CreditNote $note): UnsignedXml
    {
        $writer = new UblWriter('CreditNote', [
            '' => NamespaceRegistry::CREDIT_NOTE,
            'cac' => NamespaceRegistry::CAC,
            'cbc' => NamespaceRegistry::CBC,
            'ext' => NamespaceRegistry::EXT,
            'ds' => NamespaceRegistry::DS,
        ]);
        $root = $writer->root();
        $calc = $note->calculation();
        $currency = $calc->currency();

        $writer->appendSignaturePlaceholder();
        $writer->cbc($root, 'UBLVersionID', '2.1');
        $writer->cbc($root, 'CustomizationID', '2.0');
        $writer->cbc($root, 'ID', $note->id()->seriesAndNumber());
        $writer->cbc($root, 'IssueDate', $note->issueAt()->format('Y-m-d'));
        $writer->cbc($root, 'IssueTime', $note->issueAt()->format('H:i:s'));
        $discrepancy = $writer->cac($root, 'DiscrepancyResponse');
        $writer->cbc($discrepancy, 'ReferenceID', $note->modifiedDocument()->seriesAndNumber());
        $writer->cbc($discrepancy, 'ResponseCode', $note->reasonCode());
        $writer->cbc($discrepancy, 'Description', $note->reasonDescription());
        $billing = $writer->cac($root, 'BillingReference');
        $invoiceRef = $writer->cac($billing, 'InvoiceDocumentReference');
        $writer->cbc($invoiceRef, 'ID', $note->modifiedDocument()->seriesAndNumber());
        $writer->cbc($invoiceRef, 'DocumentTypeCode', $note->modifiedDocument()->type()->code());
        $writer->cbc($root, 'DocumentCurrencyCode', $currency);

        $supplier = $writer->cac($root, 'AccountingSupplierParty');
        $supplierParty = $writer->cac($supplier, 'Party');
        $identification = $writer->cac($supplierParty, 'PartyIdentification');
        $id = $writer->cbc($identification, 'ID', $note->supplier()->identity()->number());
        $id->setAttribute('schemeID', '6');
        $legal = $writer->cac($supplierParty, 'PartyLegalEntity');
        $writer->cbc($legal, 'RegistrationName', $note->supplier()->legalName());

        $customer = $writer->cac($root, 'AccountingCustomerParty');
        $customerParty = $writer->cac($customer, 'Party');
        $customerIdentification = $writer->cac($customerParty, 'PartyIdentification');
        $customerId = $writer->cbc($customerIdentification, 'ID', $note->customer()->identity()->number());
        $customerId->setAttribute('schemeID', $note->customer()->identity()->type()->value);
        $customerLegal = $writer->cac($customerParty, 'PartyLegalEntity');
        $writer->cbc($customerLegal, 'RegistrationName', $note->customer()->legalName());

        $taxTotal = $writer->cac($root, 'TaxTotal');
        $taxAmount = $writer->cbc($taxTotal, 'TaxAmount', $calc->taxAmount()->value());
        $taxAmount->setAttribute('currencyID', $currency);

        $monetary = $writer->cac($root, 'LegalMonetaryTotal');
        $payable = $writer->cbc($monetary, 'PayableAmount', $calc->payableAmount()->value());
        $payable->setAttribute('currencyID', $currency);

        foreach ($calc->lines() as $line) {
            $creditLine = $writer->cac($root, 'CreditNoteLine');
            $writer->cbc($creditLine, 'ID', (string) $line->lineId());
            $qty = $writer->cbc($creditLine, 'CreditedQuantity', $line->quantity()->value());
            $qty->setAttribute('unitCode', $line->unitCode());
            $extension = $writer->cbc($creditLine, 'LineExtensionAmount', $line->lineExtension()->value());
            $extension->setAttribute('currencyID', $currency);
            $item = $writer->cac($creditLine, 'Item');
            $writer->cbc($item, 'Description', $line->description());
            $price = $writer->cac($creditLine, 'Price');
            $unit = $writer->cbc($price, 'PriceAmount', $line->unitValue()->value());
            $unit->setAttribute('currencyID', $currency);
        }

        return new UnsignedXml($writer->toXml(), $note->id(), 'CreditNote');
    }
}
