<?php

declare(strict_types=1);

namespace Open9\Cpe\Xml\Builder;

use DOMElement;
use Open9\Cpe\Tax\LineBreakdown;
use Open9\Cpe\Tax\TaxCalculation;

final class TaxXmlSupport
{
    public static function appendTaxTotal(
        UblWriter $writer,
        DOMElement $parent,
        TaxCalculation $calculation,
        string $currency,
    ): void {
        $taxTotal = $writer->cac($parent, 'TaxTotal');
        self::money($writer->cbc($taxTotal, 'TaxAmount', $calculation->taxAmount()->value()), $currency);

        /** @var array<string, array{line: LineBreakdown, taxable: \Open9\Cpe\Core\ValueObject\Decimal, tax: \Open9\Cpe\Core\ValueObject\Decimal}> $groups */
        $groups = [];
        foreach ($calculation->lines() as $line) {
            $key = implode('|', [$line->taxCode(), $line->affectionCode(), $line->taxRate()->value()]);
            if (!isset($groups[$key])) {
                $groups[$key] = [
                    'line' => $line,
                    'taxable' => $line->taxableAmount(),
                    'tax' => $line->taxAmount(),
                ];
                continue;
            }
            $groups[$key]['taxable'] = $groups[$key]['taxable']->add($line->taxableAmount());
            $groups[$key]['tax'] = $groups[$key]['tax']->add($line->taxAmount());
        }

        foreach ($groups as $group) {
            $line = $group['line'];
            $subtotal = $writer->cac($taxTotal, 'TaxSubtotal');
            self::money($writer->cbc($subtotal, 'TaxableAmount', $group['taxable']->value()), $currency);
            self::money($writer->cbc($subtotal, 'TaxAmount', $group['tax']->value()), $currency);
            self::appendCategory($writer, $subtotal, $line);
        }
    }

    public static function appendLineTax(
        UblWriter $writer,
        DOMElement $parent,
        LineBreakdown $line,
        string $currency,
    ): void {
        $taxTotal = $writer->cac($parent, 'TaxTotal');
        self::money($writer->cbc($taxTotal, 'TaxAmount', $line->taxAmount()->value()), $currency);
        $subtotal = $writer->cac($taxTotal, 'TaxSubtotal');
        self::money($writer->cbc($subtotal, 'TaxableAmount', $line->taxableAmount()->value()), $currency);
        self::money($writer->cbc($subtotal, 'TaxAmount', $line->taxAmount()->value()), $currency);
        self::appendCategory($writer, $subtotal, $line);
    }

    private static function appendCategory(UblWriter $writer, DOMElement $subtotal, LineBreakdown $line): void
    {
        $category = $writer->cac($subtotal, 'TaxCategory');
        $writer->cbc($category, 'Percent', $line->taxRate()->value());
        $writer->cbc($category, 'TaxExemptionReasonCode', $line->affectionCode());
        $scheme = $writer->cac($category, 'TaxScheme');
        $writer->cbc($scheme, 'ID', $line->taxCode());
        $writer->cbc($scheme, 'Name', $line->taxName());
        $writer->cbc($scheme, 'TaxTypeCode', $line->taxTypeCode());
    }

    private static function money(DOMElement $element, string $currency): void
    {
        $element->setAttribute('currencyID', $currency);
    }
}
