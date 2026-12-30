<?php

declare(strict_types=1);

namespace Open9\Cpe\Tax;

use Open9\Cpe\Core\Exception\InvalidValue;
use Open9\Cpe\Core\ValueObject\Decimal;

final class TaxEngine
{
    /** @var array<int|string, array{tax: string, name: string, type: string, taxed: bool, free: bool}> */
    private const AFFECTION = [
        '10' => ['tax' => '1000', 'name' => 'IGV', 'type' => 'VAT', 'taxed' => true, 'free' => false],
        '11' => ['tax' => '9996', 'name' => 'GRA', 'type' => 'FRE', 'taxed' => true, 'free' => true],
        '12' => ['tax' => '9996', 'name' => 'GRA', 'type' => 'FRE', 'taxed' => true, 'free' => true],
        '13' => ['tax' => '9996', 'name' => 'GRA', 'type' => 'FRE', 'taxed' => true, 'free' => true],
        '14' => ['tax' => '9996', 'name' => 'GRA', 'type' => 'FRE', 'taxed' => true, 'free' => true],
        '15' => ['tax' => '9996', 'name' => 'GRA', 'type' => 'FRE', 'taxed' => true, 'free' => true],
        '16' => ['tax' => '9996', 'name' => 'GRA', 'type' => 'FRE', 'taxed' => true, 'free' => true],
        '17' => ['tax' => '1016', 'name' => 'IVAP', 'type' => 'VAT', 'taxed' => true, 'free' => false],
        '20' => ['tax' => '9997', 'name' => 'EXO', 'type' => 'VAT', 'taxed' => false, 'free' => false],
        '21' => ['tax' => '9996', 'name' => 'GRA', 'type' => 'FRE', 'taxed' => false, 'free' => true],
        '30' => ['tax' => '9998', 'name' => 'INA', 'type' => 'FRE', 'taxed' => false, 'free' => false],
        '31' => ['tax' => '9996', 'name' => 'GRA', 'type' => 'FRE', 'taxed' => false, 'free' => true],
        '32' => ['tax' => '9996', 'name' => 'GRA', 'type' => 'FRE', 'taxed' => false, 'free' => true],
        '33' => ['tax' => '9996', 'name' => 'GRA', 'type' => 'FRE', 'taxed' => false, 'free' => true],
        '34' => ['tax' => '9996', 'name' => 'GRA', 'type' => 'FRE', 'taxed' => false, 'free' => true],
        '35' => ['tax' => '9996', 'name' => 'GRA', 'type' => 'FRE', 'taxed' => false, 'free' => true],
        '36' => ['tax' => '9996', 'name' => 'GRA', 'type' => 'FRE', 'taxed' => false, 'free' => true],
        '37' => ['tax' => '9996', 'name' => 'GRA', 'type' => 'FRE', 'taxed' => false, 'free' => true],
        '40' => ['tax' => '9995', 'name' => 'EXP', 'type' => 'FRE', 'taxed' => false, 'free' => false],
    ];

    /**
     * @param list<SaleLineInput> $lines
     */
    public function calculate(array $lines, TaxContext $context, ?Decimal $globalDiscount = null): TaxCalculation
    {
        if ($lines === []) {
            throw InvalidValue::because('El cálculo tributario requiere al menos una línea.');
        }

        $scale = $context->amountScale();
        $mode = $context->roundingMode();
        $prepared = [];
        $lineIds = [];
        foreach ($lines as $line) {
            if (isset($lineIds[$line->lineId()])) {
                throw InvalidValue::because('El número de línea está duplicado: ' . $line->lineId() . '.');
            }
            $lineIds[$line->lineId()] = true;
            $prepared[] = $this->prepareLine($line, $context);
        }

        if ($globalDiscount?->isNegative()) {
            throw InvalidValue::because('El descuento global no puede ser negativo.');
        }
        if ($globalDiscount !== null) {
            $prepared = $this->applyGlobalDiscount($prepared, $globalDiscount->rescale($scale, $mode), $context);
        }

        $breakdowns = [];
        $lineExtension = Decimal::zero($scale);
        $taxTotal = Decimal::zero($scale);
        $payable = Decimal::zero($scale);
        $taxedSale = Decimal::zero($scale);

        foreach ($prepared as $item) {
            $breakdown = $item['breakdown'];
            $breakdowns[] = $breakdown;
            $lineExtension = $lineExtension->add($breakdown->lineExtension());
            $taxTotal = $taxTotal->add($breakdown->taxAmount());
            if ($breakdown->payable()) {
                $payable = $payable->add($breakdown->lineTotal());
            }
            $map = self::AFFECTION[$breakdown->affectionCode()] ?? null;
            if ($map !== null && $map['taxed'] && !$map['free']) {
                $taxedSale = $taxedSale->add($breakdown->taxableAmount());
            }
        }

        return new TaxCalculation(
            $breakdowns,
            $lineExtension,
            $taxTotal,
            $lineExtension->add($taxTotal),
            $payable,
            $taxedSale,
            $context->currency(),
        );
    }

    /**
     * @return array{
     *     breakdown: LineBreakdown,
     *     line: SaleLineInput,
     *     map: array{tax: string, name: string, type: string, taxed: bool, free: bool},
     *     unitValue: Decimal,
     *     rate: Decimal
     * }
     */
    private function prepareLine(SaleLineInput $line, TaxContext $context): array
    {
        $map = self::AFFECTION[$line->affectionCode()] ?? null;
        if ($map === null) {
            throw InvalidValue::because('La afectación ' . $line->affectionCode() . ' no está en el catálogo 07.');
        }

        $scale = $context->amountScale();
        $mode = $context->roundingMode();
        $rate = Decimal::zero(5);
        if ($map['taxed'] && !$map['free']) {
            $rate = $context->rates()->rateFor($map['tax'], $context->issueDate());
        }

        $unitValue = $line->unitValue();
        if ($line->priceIncludesTax()) {
            if (!$map['taxed'] || $map['free']) {
                throw InvalidValue::because('El precio con impuesto solo aplica a líneas gravadas onerosas.');
            }
            $hundred = Decimal::fromString('100', 0);
            $factor = Decimal::fromString('1', 0)->add($rate->divide($hundred, 8, $mode));
            $unitValue = $unitValue->divide($factor, max($scale, 6), $mode);
        }

        $gross = $line->quantity()->multiply($unitValue)->rescale($scale, $mode);
        if ($line->discount() !== null) {
            $gross = $gross->subtract($line->discount()->rescale($scale, $mode));
        }
        if ($gross->isNegative()) {
            throw InvalidValue::because('La base de línea no puede ser negativa.');
        }

        return $this->breakdownFromBase($line, $map, $unitValue, $gross, $rate, $context);
    }

    /**
     * @param list<array{
     *     breakdown: LineBreakdown,
     *     line: SaleLineInput,
     *     map: array{tax: string, name: string, type: string, taxed: bool, free: bool},
     *     unitValue: Decimal,
     *     rate: Decimal
     * }> $prepared
     * @return list<array{
     *     breakdown: LineBreakdown,
     *     line: SaleLineInput,
     *     map: array{tax: string, name: string, type: string, taxed: bool, free: bool},
     *     unitValue: Decimal,
     *     rate: Decimal
     * }>
     */
    private function applyGlobalDiscount(array $prepared, Decimal $globalDiscount, TaxContext $context): array
    {
        $scale = $context->amountScale();
        $mode = $context->roundingMode();
        $base = Decimal::zero($scale);
        if ($globalDiscount->equals($base)) {
            return $prepared;
        }
        foreach ($prepared as $item) {
            if ($item['breakdown']->payable()) {
                $base = $base->add($item['breakdown']->lineExtension());
            }
        }
        if ($globalDiscount->compare($base) > 0) {
            throw InvalidValue::because('El descuento global no puede superar la base.');
        }

        usort(
            $prepared,
            static fn (array $left, array $right): int => $left['breakdown']->lineId() <=> $right['breakdown']->lineId()
        );

        $allocated = Decimal::zero($scale);
        $cumulative = Decimal::zero($scale);
        $updated = [];
        foreach ($prepared as $item) {
            if (!$item['breakdown']->payable()) {
                $updated[] = $item;
                continue;
            }
            // La diferencia de acumulados redondeados distribuye el residuo sin crear bases negativas.
            $cumulative = $cumulative->add($item['breakdown']->lineExtension());
            $target = $cumulative->multiply($globalDiscount)->divide($base, $scale, $mode);
            $share = $target->subtract($allocated);
            $allocated = $target;
            $newBase = $item['breakdown']->lineExtension()->subtract($share);
            $updated[] = $this->breakdownFromBase(
                $item['line'],
                $item['map'],
                $item['unitValue'],
                $newBase,
                $item['rate'],
                $context,
            );
        }

        return $updated;
    }

    /**
     * @param array{tax: string, name: string, type: string, taxed: bool, free: bool} $map
     * @return array{
     *     breakdown: LineBreakdown,
     *     line: SaleLineInput,
     *     map: array{tax: string, name: string, type: string, taxed: bool, free: bool},
     *     unitValue: Decimal,
     *     rate: Decimal
     * }
     */
    private function breakdownFromBase(
        SaleLineInput $line,
        array $map,
        Decimal $unitValue,
        Decimal $gross,
        Decimal $rate,
        TaxContext $context,
    ): array {
        $scale = $context->amountScale();
        $mode = $context->roundingMode();
        $taxAmount = Decimal::zero($scale);
        if ($map['taxed'] && !$map['free']) {
            $hundred = Decimal::fromString('100', 0);
            $taxAmount = $gross->multiply($rate)->divide($hundred, $scale, $mode);
        }

        $salePrice = $map['free'] ? Decimal::zero($scale) : $gross->add($taxAmount);
        $unitPrice = $map['free'] ? $unitValue : $salePrice->divide($line->quantity(), max($scale, 6), $mode);
        $rounded = $unitPrice->rescale($scale, $mode);
        $breakdown = new LineBreakdown(
            $line->lineId(),
            $line->affectionCode(),
            $map['tax'],
            $map['name'],
            $map['type'],
            $line->quantity(),
            $line->unitCode(),
            $line->description(),
            $unitValue,
            $gross,
            $gross,
            $taxAmount,
            $rate,
            $salePrice,
            !$map['free'],
            $unitPrice->equals($rounded) ? $rounded : $unitPrice,
        );

        return [
            'breakdown' => $breakdown,
            'line' => $line,
            'map' => $map,
            'unitValue' => $unitValue,
            'rate' => $rate,
        ];
    }
}
