<?php

declare(strict_types=1);

namespace Open9\Cpe\Xml\Builder;

use Open9\Cpe\Document\Summary\DailySummary;
use Open9\Cpe\Xml\NamespaceRegistry;
use Open9\Cpe\Xml\SummaryXml;

final class DailySummaryXmlBuilder
{
    public function build(DailySummary $summary): SummaryXml
    {
        $writer = new UblWriter('SummaryDocuments', [
            '' => NamespaceRegistry::SUMMARY_DOCUMENTS,
            'cac' => NamespaceRegistry::CAC,
            'cbc' => NamespaceRegistry::CBC,
            'ext' => NamespaceRegistry::EXT,
            'ds' => NamespaceRegistry::DS,
            'sac' => NamespaceRegistry::SAC,
        ]);
        $root = $writer->root();
        $writer->appendSignaturePlaceholder();
        $writer->cbc($root, 'UBLVersionID', '2.0');
        $writer->cbc($root, 'CustomizationID', '1.1');
        $writer->cbc($root, 'ID', $summary->id()->identifier());
        $writer->cbc($root, 'ReferenceDate', $summary->referenceDate()->format('Y-m-d'));
        $writer->cbc($root, 'IssueDate', $summary->id()->issueDate()->format('Y-m-d'));

        $supplier = $writer->cac($root, 'AccountingSupplierParty');
        $writer->cbc($supplier, 'CustomerAssignedAccountID', $summary->supplier()->identity()->number());
        $writer->cbc($supplier, 'AdditionalAccountID', '6');
        $party = $writer->cac($supplier, 'Party');
        $legal = $writer->cac($party, 'PartyLegalEntity');
        $writer->cbc($legal, 'RegistrationName', $summary->supplier()->legalName());

        $lineNumber = 1;
        foreach ($summary->lines() as $line) {
            $summaryLine = $writer->element($root, NamespaceRegistry::SAC, 'sac:SummaryDocumentsLine');
            $writer->cbc($summaryLine, 'LineID', (string) $lineNumber);
            $writer->cbc($summaryLine, 'DocumentTypeCode', $line['type']);
            $writer->cbc($summaryLine, 'ID', $line['id']);
            if ($line['customerDoc'] !== '') {
                $customer = $writer->cac($summaryLine, 'AccountingCustomerParty');
                $writer->cbc($customer, 'CustomerAssignedAccountID', $line['customerDoc']);
            }
            $status = $writer->cac($summaryLine, 'Status');
            $writer->cbc($status, 'ConditionCode', $line['conditionCode'] ?? '1');
            $total = $writer->text(
                $summaryLine,
                NamespaceRegistry::SAC,
                'sac:TotalAmount',
                $line['total']
            );
            $currency = \Open9\Cpe\Core\ValueObject\Currency::fromCode($line['currency'] ?? 'PEN');
            $total->setAttribute('currencyID', $currency->code());
            $lineNumber++;
        }

        return new SummaryXml($writer->toXml(), $summary->id(), 'SummaryDocuments');
    }
}
