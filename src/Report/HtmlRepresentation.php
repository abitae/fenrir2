<?php

declare(strict_types=1);

namespace Open9\Cpe\Report;

use Open9\Cpe\Xml\Parser\SafeXml;
use Open9\Cpe\Xml\SignedXml;
use Open9\Cpe\Xml\UnsignedXml;

/**
 * Representación HTML mínima para consumo humano.
 * No genera QR ni PDF: el perfil normativo de representación no está confirmado.
 * El HTML no sustituye XML ni CDR.
 */
final class HtmlRepresentation
{
    public function __construct(private SafeXml $safeXml)
    {
    }

    public function render(UnsignedXml|SignedXml $xml): string
    {
        $document = $this->safeXml->load($xml->bytes());
        $id = htmlspecialchars($xml->documentId()->seriesAndNumber(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $type = htmlspecialchars($xml->documentId()->type()->code(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $root = htmlspecialchars($xml->rootLocalName(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $issueDate = htmlspecialchars(
            $this->safeXml->stringValue($document, '/' . $xml->rootLocalName() . '/cbc:IssueDate') ?? '',
            ENT_QUOTES | ENT_SUBSTITUTE,
            'UTF-8'
        );

        return '<!DOCTYPE html><html lang="es"><head><meta charset="UTF-8"><title>'
            . $id . '</title></head><body>'
            . '<p>Representación informativa. No sustituye el XML ni la CDR.</p>'
            . '<p>Documento: ' . $root . ' ' . $type . ' ' . $id . '</p>'
            . '<p>Fecha: ' . $issueDate . '</p>'
            . '<p>QR/PDF: bloqueados hasta confirmar el perfil normativo.</p>'
            . '</body></html>';
    }
}
