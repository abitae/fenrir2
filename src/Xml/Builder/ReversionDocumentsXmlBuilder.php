<?php

declare(strict_types=1);

namespace Open9\Cpe\Xml\Builder;

use Open9\Cpe\Document\Summary\ReversionDocuments;
use Open9\Cpe\Xml\NamespaceRegistry;
use Open9\Cpe\Xml\SummaryXml;

/**
 * RR reutiliza la raíz VoidedDocuments de SUN-03. Los namespaces ya usados por RA
 * se conservan; el XSD oficial sigue bloqueado.
 */
final class ReversionDocumentsXmlBuilder
{
    public function build(ReversionDocuments $reversion): SummaryXml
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
        $writer->cbc($root, 'ID', $reversion->id()->identifier());
        $writer->cbc($root, 'ReferenceDate', $reversion->referenceDate()->format('Y-m-d'));
        $writer->cbc($root, 'IssueDate', $reversion->id()->issueDate()->format('Y-m-d'));

        $supplier = $writer->cac($root, 'AccountingSupplierParty');
        $writer->cbc($supplier, 'CustomerAssignedAccountID', $reversion->supplier()->identity()->number());
        $writer->cbc($supplier, 'AdditionalAccountID', '6');
        $party = $writer->cac($supplier, 'Party');
        $legal = $writer->cac($party, 'PartyLegalEntity');
        $writer->cbc($legal, 'RegistrationName', $reversion->supplier()->legalName());

        $lineNumber = 1;
        foreach ($reversion->lines() as $line) {
            $voidedLine = $writer->element($root, NamespaceRegistry::SAC, 'sac:VoidedDocumentsLine');
            $writer->cbc($voidedLine, 'LineID', (string) $lineNumber);
            $writer->cbc($voidedLine, 'DocumentTypeCode', $line['type']);
            $writer->text($voidedLine, NamespaceRegistry::SAC, 'sac:DocumentSerialID', $line['series']);
            $writer->text($voidedLine, NamespaceRegistry::SAC, 'sac:DocumentNumberID', $line['number']);
            $writer->text($voidedLine, NamespaceRegistry::SAC, 'sac:VoidReasonDescription', $line['reason']);
            $lineNumber++;
        }

        return new SummaryXml($writer->toXml(), $reversion->id(), 'VoidedDocuments');
    }
}
