<?php

declare(strict_types=1);

namespace Open9\Cpe\Xml\Parser;

use Open9\Cpe\Core\Exception\CpeException;
use Open9\Cpe\Core\ValueObject\DocumentId;
use Open9\Cpe\Xml\NamespaceRegistry;
use Open9\Cpe\Xml\UnsignedXml;

/** Lectura de identidad. El contenido entrante no adquiere confianza por contener una firma. */
final readonly class IncomingDocumentReader
{
    public function __construct(private SafeXml $safe = new SafeXml())
    {
    }

    public function read(string $bytes, ?DocumentId $expected = null): UnsignedXml
    {
        $doc = $this->safe->load($bytes);
        $root = $doc->documentElement;
        $xpath = $this->safe->xpath($doc);
        $single = static function (string $path) use ($xpath): string {
            $text = trim((string) $xpath->evaluate("string($path)"));
            if ($xpath->evaluate("count($path)") !== 1.0 || $text === '' || $xpath->evaluate("count($path/*)") > 0) {
                throw new CpeException('Campo de identidad XML ausente o ambiguo.');
            }
            return $text;
        };
        $name = $root?->localName;
        [$namespace, $type] = match ($name) {
            'Invoice' => [NamespaceRegistry::INVOICE, $single('/*/cbc:InvoiceTypeCode')],
            'DespatchAdvice' => [NamespaceRegistry::DESPATCH_ADVICE, $single('/*/cbc:DespatchAdviceTypeCode')],
            'CreditNote' => [NamespaceRegistry::CREDIT_NOTE, '07'],
            'DebitNote' => [NamespaceRegistry::DEBIT_NOTE, '08'],
            default => throw new CpeException('Raíz de documento no soportada.'),
        };
        if (
            $root->namespaceURI !== $namespace
            || ($name === 'Invoice' && !in_array($type, ['01', '03'], true))
            || ($name === 'DespatchAdvice' && !in_array($type, ['09', '31'], true))
        ) {
            throw new CpeException('Tipo o espacio de nombres incompatible con la raíz.');
        }
        $supplier = $name === 'DespatchAdvice' ? 'DespatchSupplierParty' : 'AccountingSupplierParty';
        $party = '/*/cac:' . $supplier . '/cac:Party/cac:PartyIdentification/cbc:ID';
        $ruc = $single($party);
        $number = explode('-', $single('/*/cbc:ID'));
        if (count($number) !== 2 || $single($party . '/@schemeID') !== '6') {
            throw new CpeException('Identidad de comprobante inválida.');
        }
        $id = DocumentId::fromParts($ruc, $type, $number[0], $number[1]);
        if ($expected !== null && !$id->equals($expected)) {
            throw new CpeException('El documento entrante no coincide con la identidad esperada.');
        }
        return new UnsignedXml($bytes, $id, $name);
    }
}
