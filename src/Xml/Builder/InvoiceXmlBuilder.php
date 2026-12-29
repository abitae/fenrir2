<?php

declare(strict_types=1);

namespace Open9\Cpe\Xml\Builder;

use Open9\Cpe\Document\Sale\Invoice;
use Open9\Cpe\Xml\NamespaceRegistry;
use Open9\Cpe\Xml\UnsignedXml;

final class InvoiceXmlBuilder
{
    public function build(Invoice $invoice): UnsignedXml
    {
        $writer = new UblWriter('Invoice', NamespaceRegistry::invoice());
        $root = $writer->root();
        $calc = $invoice->calculation();
        $currency = $calc->currency();

        $writer->appendSignaturePlaceholder();
        $writer->cbc($root, 'UBLVersionID', '2.1');
        $writer->cbc($root, 'CustomizationID', '2.0');
        $writer->cbc($root, 'ID', $invoice->id()->seriesAndNumber());
        $writer->cbc($root, 'IssueDate', $invoice->issueAt()->format('Y-m-d'));
        $writer->cbc($root, 'IssueTime', $invoice->issueAt()->format('H:i:s'));
        $type = $writer->cbc($root, 'InvoiceTypeCode', $invoice->id()->type()->code());
        $type->setAttribute('listID', $invoice->operationTypeCode());
        $type->setAttribute('listAgencyName', 'PE:SUNAT');
        $type->setAttribute('listName', 'Tipo de Documento');
        $type->setAttribute('listURI', 'urn:pe:gob:sunat:cpe:see:gem:catalogos:catalogo01');
        if ($invoice->note() !== null) {
            $writer->cbc($root, 'Note', $invoice->note());
        }
        $writer->cbc($root, 'DocumentCurrencyCode', $currency);

        $supplier = $writer->cac($root, 'AccountingSupplierParty');
        $supplierParty = $writer->cac($supplier, 'Party');
        $identification = $writer->cac($supplierParty, 'PartyIdentification');
        $supplierId = $writer->cbc($identification, 'ID', $invoice->supplier()->identity()->number());
        $supplierId->setAttribute('schemeID', '6');
        $legal = $writer->cac($supplierParty, 'PartyLegalEntity');
        $writer->cbc($legal, 'RegistrationName', $invoice->supplier()->legalName());

        $customer = $writer->cac($root, 'AccountingCustomerParty');
        $customerParty = $writer->cac($customer, 'Party');
        $customerIdentification = $writer->cac($customerParty, 'PartyIdentification');
        $customerId = $writer->cbc($customerIdentification, 'ID', $invoice->customer()->identity()->number());
        $customerId->setAttribute('schemeID', $invoice->customer()->identity()->type()->value);
        $customerLegal = $writer->cac($customerParty, 'PartyLegalEntity');
        $writer->cbc($customerLegal, 'RegistrationName', $invoice->customer()->legalName());

        $taxTotal = $writer->cac($root, 'TaxTotal');
        $taxAmount = $writer->cbc($taxTotal, 'TaxAmount', $calc->taxAmount()->value());
        $taxAmount->setAttribute('currencyID', $currency);
        $subtotal = $writer->cac($taxTotal, 'TaxSubtotal');
        $taxable = $writer->cbc($subtotal, 'TaxableAmount', $calc->taxedSaleAmount()->value());
        $taxable->setAttribute('currencyID', $currency);
        $subTax = $writer->cbc($subtotal, 'TaxAmount', $calc->taxAmount()->value());
        $subTax->setAttribute('currencyID', $currency);
        $category = $writer->cac($subtotal, 'TaxCategory');
        $scheme = $writer->cac($category, 'TaxScheme');
        $writer->cbc($scheme, 'ID', '1000');
        $writer->cbc($scheme, 'Name', 'IGV');
        $writer->cbc($scheme, 'TaxTypeCode', 'VAT');

        $monetary = $writer->cac($root, 'LegalMonetaryTotal');
        $lineExt = $writer->cbc($monetary, 'LineExtensionAmount', $calc->lineExtensionAmount()->value());
        $lineExt->setAttribute('currencyID', $currency);
        $inclusive = $writer->cbc($monetary, 'TaxInclusiveAmount', $calc->taxInclusiveAmount()->value());
        $inclusive->setAttribute('currencyID', $currency);
        $payable = $writer->cbc($monetary, 'PayableAmount', $calc->payableAmount()->value());
        $payable->setAttribute('currencyID', $currency);

        $plan = $invoice->paymentPlan();
        if ($plan !== null) {
            $terms = $writer->cac($root, 'PaymentTerms');
            $writer->cbc($terms, 'ID', 'FormaPago');
            $writer->cbc($terms, 'PaymentMeansID', $plan->means());
            if ($plan->isCredit() && $plan->pendingAmount() !== null) {
                $pending = $writer->cbc($terms, 'Amount', $plan->pendingAmount()->value());
                $pending->setAttribute('currencyID', $currency);
            }
            foreach ($plan->installments() as $installment) {
                $quota = $writer->cac($root, 'PaymentTerms');
                $writer->cbc($quota, 'ID', 'FormaPago');
                $writer->cbc($quota, 'PaymentMeansID', $installment->identifier());
                $amount = $writer->cbc($quota, 'Amount', $installment->amount()->value());
                $amount->setAttribute('currencyID', $currency);
                $writer->cbc($quota, 'PaymentDueDate', $installment->dueDate()->format('Y-m-d'));
            }
        }

        foreach ($calc->lines() as $line) {
            $invoiceLine = $writer->cac($root, 'InvoiceLine');
            $writer->cbc($invoiceLine, 'ID', (string) $line->lineId());
            $qty = $writer->cbc($invoiceLine, 'InvoicedQuantity', $line->quantity()->value());
            $qty->setAttribute('unitCode', $line->unitCode());
            $extension = $writer->cbc($invoiceLine, 'LineExtensionAmount', $line->lineExtension()->value());
            $extension->setAttribute('currencyID', $currency);
            $pricing = $writer->cac($invoiceLine, 'PricingReference');
            $alt = $writer->cac($pricing, 'AlternativeConditionPrice');
            $priceAmount = $writer->cbc($alt, 'PriceAmount', $line->salePrice()->value());
            $priceAmount->setAttribute('currencyID', $currency);
            $writer->cbc($alt, 'PriceTypeCode', $line->payable() ? '01' : '02');
            $lineTax = $writer->cac($invoiceLine, 'TaxTotal');
            $lineTaxAmount = $writer->cbc($lineTax, 'TaxAmount', $line->taxAmount()->value());
            $lineTaxAmount->setAttribute('currencyID', $currency);
            $lineSub = $writer->cac($lineTax, 'TaxSubtotal');
            $lineTaxable = $writer->cbc($lineSub, 'TaxableAmount', $line->taxableAmount()->value());
            $lineTaxable->setAttribute('currencyID', $currency);
            $lineTaxValue = $writer->cbc($lineSub, 'TaxAmount', $line->taxAmount()->value());
            $lineTaxValue->setAttribute('currencyID', $currency);
            $lineCategory = $writer->cac($lineSub, 'TaxCategory');
            $writer->cbc($lineCategory, 'Percent', $line->taxRate()->value());
            $writer->cbc($lineCategory, 'TaxExemptionReasonCode', $line->affectionCode());
            $lineScheme = $writer->cac($lineCategory, 'TaxScheme');
            $writer->cbc($lineScheme, 'ID', $line->taxCode());
            $writer->cbc($lineScheme, 'Name', $line->taxName());
            $writer->cbc($lineScheme, 'TaxTypeCode', $line->taxTypeCode());
            $item = $writer->cac($invoiceLine, 'Item');
            $writer->cbc($item, 'Description', $line->description());
            $price = $writer->cac($invoiceLine, 'Price');
            $unit = $writer->cbc($price, 'PriceAmount', $line->unitValue()->value());
            $unit->setAttribute('currencyID', $currency);
        }

        return new UnsignedXml($writer->toXml(), $invoice->id(), 'Invoice');
    }
}
