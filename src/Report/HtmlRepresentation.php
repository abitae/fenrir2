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
        $identity = $xml->documentId();
        if ($identity instanceof \Open9\Cpe\Document\Summary\SummaryId) {
            $id = $identity->identifier();
            $type = $identity->kind();
            if ($this->safeXml->stringValue($document, '/*/cbc:ID') !== $id) {
                throw new \Open9\Cpe\Core\Exception\CpeException('Identificador de resumen ajeno.');
            }
        } else {
            (new \Open9\Cpe\Xml\Parser\IncomingDocumentReader($this->safeXml))->read($xml->bytes(), $identity);
            $id = $identity->seriesAndNumber();
            $type = $identity->type()->code();
        }
        $escape = static fn (string $text): string => htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $root = $escape($document->documentElement->localName ?? '');
        $issueDate = $escape($this->safeXml->stringValue($document, '/*/cbc:IssueDate') ?? '');
        $details = '<p>RUC emisor ' . $escape($identity->issuerRuc()->value()) . '</p>';
        foreach (
            [
                'Moneda' => '/*/cbc:DocumentCurrencyCode',
                'Total' => '/*/cac:LegalMonetaryTotal/cbc:PayableAmount',
                'Peso bruto' => '/*/cac:Shipment/cbc:GrossWeightMeasure',
                'Nota' => '/*/cbc:Note',
            ] as $label => $path
        ) {
            $value = $this->safeXml->stringValue($document, $path);
            if ($value !== null) {
                $details .= '<p>' . $label . ' ' . $escape($value) . '</p>';
            }
        }

        return '<!DOCTYPE html><html lang="es"><head><meta charset="UTF-8"><title>'
            . $id . '</title></head><body>'
            . '<p>Representación informativa. No sustituye el XML ni la CDR.</p>'
            . '<p>Documento: ' . $root . ' ' . $type . ' ' . $id . '</p>'
            . '<p>Fecha: ' . $issueDate . '</p>'
            . $details
            . '<p>QR/PDF: bloqueados hasta confirmar el perfil normativo.</p>'
            . '</body></html>';
    }
}
