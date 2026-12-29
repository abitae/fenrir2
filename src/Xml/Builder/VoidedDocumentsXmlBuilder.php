<?php

declare(strict_types=1);

namespace Open9\Cpe\Xml\Builder;

use Open9\Cpe\Document\Summary\VoidedDocuments;
use Open9\Cpe\Xml\NamespaceRegistry;
use Open9\Cpe\Xml\SummaryXml;

final class VoidedDocumentsXmlBuilder
{
    public function build(VoidedDocuments $voided): SummaryXml
    {
        $writer = new UblWriter('VoidedDocuments', [
            '' => NamespaceRegistry::VOIDED_DOCUMENTS,
            'cac' => NamespaceRegistry::CAC,
            'cbc' => NamespaceRegistry::CBC,
            'ext' => NamespaceRegistry::EXT,
            'ds' => NamespaceRegistry::DS,
            'sac' => NamespaceRegistry::SAC,
        ]);
        $root = $writer->root();
        $writer->appendSignaturePlaceholder();
        $writer->cbc($root, 'UBLVersionID', '2.0');
        $writer->cbc($root, 'CustomizationID', '1.0');
        $writer->cbc($root, 'ID', $voided->id()->identifier());
        $writer->cbc($root, 'ReferenceDate', $voided->referenceDate()->format('Y-m-d'));
        $writer->cbc($root, 'IssueDate', $voided->id()->issueDate()->format('Y-m-d'));

        $supplier = $writer->cac($root, 'AccountingSupplierParty');
        $writer->cbc($supplier, 'CustomerAssignedAccountID', $voided->supplier()->identity()->number());
        $writer->cbc($supplier, 'AdditionalAccountID', '6');
        $party = $writer->cac($supplier, 'Party');
        $legal = $writer->cac($party, 'PartyLegalEntity');
        $writer->cbc($legal, 'RegistrationName', $voided->supplier()->legalName());

        $lineNumber = 1;
        foreach ($voided->lines() as $line) {
            $voidedLine = $writer->element($root, NamespaceRegistry::SAC, 'sac:VoidedDocumentsLine');
            $writer->cbc($voidedLine, 'LineID', (string) $lineNumber);
            $writer->cbc($voidedLine, 'DocumentTypeCode', $line['type']);
            $writer->text($voidedLine, NamespaceRegistry::SAC, 'sac:DocumentSerialID', $line['series']);
            $writer->text($voidedLine, NamespaceRegistry::SAC, 'sac:DocumentNumberID', $line['number']);
            $writer->text($voidedLine, NamespaceRegistry::SAC, 'sac:VoidReasonDescription', $line['reason']);
            $lineNumber++;
        }

        return new SummaryXml($writer->toXml(), $voided->id(), 'VoidedDocuments');
    }
}
