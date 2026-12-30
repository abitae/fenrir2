<?php

declare(strict_types=1);

namespace Open9\Cpe\Tests\Unit\Tax;

use DateTimeImmutable;
use Open9\Cpe\Core\Exception\InvalidValue;
use Open9\Cpe\Core\ValueObject\Decimal;
use Open9\Cpe\Core\ValueObject\RoundingMode;
use Open9\Cpe\Tax\SaleLineInput;
use Open9\Cpe\Tax\TaxContext;
use Open9\Cpe\Tax\TaxEngine;
use Open9\Cpe\Tax\TaxRateSchedule;
use PHPUnit\Framework\TestCase;

final class TaxEngineTest extends TestCase
{
    public function testTaxedExemptUnaffectedFreeAndExport(): void
    {
        $engine = new TaxEngine();
        $context = $this->context();

        $taxed = $engine->calculate([
            new SaleLineInput(1, 'Gravado', Decimal::fromString('2', 0), 'NIU', Decimal::fromString('10.00', 2), '10'),
        ], $context);
        self::assertSame('20.00', $taxed->lineExtensionAmount()->value());
        self::assertSame('3.60', $taxed->taxAmount()->value());
        self::assertSame('23.60', $taxed->payableAmount()->value());

        $exempt = $engine->calculate([
            new SaleLineInput(
                1,
                'Exonerado',
                Decimal::fromString('1', 0),
                'NIU',
                Decimal::fromString('10.00', 2),
                '20'
            ),
        ], $context);
        self::assertSame('0.00', $exempt->taxAmount()->value());
        self::assertSame('10.00', $exempt->payableAmount()->value());

        $unaffected = $engine->calculate([
            new SaleLineInput(1, 'Inafecto', Decimal::fromString('1', 0), 'NIU', Decimal::fromString('10.00', 2), '30'),
        ], $context);
        self::assertSame('10.00', $unaffected->payableAmount()->value());

        $free = $engine->calculate([
            new SaleLineInput(1, 'Gratuito', Decimal::fromString('1', 0), 'NIU', Decimal::fromString('10.00', 2), '11'),
        ], $context);
        self::assertSame('0.00', $free->payableAmount()->value());
        self::assertSame('10.00', $free->lineExtensionAmount()->value());

        $export = $engine->calculate([
            new SaleLineInput(
                1,
                'Exportacion',
                Decimal::fromString('1', 0),
                'NIU',
                Decimal::fromString('10.00', 2),
                '40'
            ),
        ], $context);
        self::assertSame('0.00', $export->taxAmount()->value());
        self::assertSame('10.00', $export->payableAmount()->value());
    }

    public function testDiscountAndMissingRate(): void
    {
        $engine = new TaxEngine();
        $calc = $engine->calculate([
            new SaleLineInput(
                1,
                'Con descuento',
                Decimal::fromString('1', 0),
                'NIU',
                Decimal::fromString('10.00', 2),
                '10',
                Decimal::fromString('1.00', 2),
            ),
        ], $this->context());
        self::assertSame('9.00', $calc->lineExtensionAmount()->value());
        self::assertSame('1.62', $calc->taxAmount()->value());

        $this->expectException(InvalidValue::class);
        $engine->calculate([
            new SaleLineInput(1, 'IVAP', Decimal::fromString('1', 0), 'NIU', Decimal::fromString('10.00', 2), '17'),
        ], $this->context());
    }

    public function testMasterArithmeticCases(): void
    {
        $engine = new TaxEngine();
        $context = $this->context();

        $general = $engine->calculate([
            new SaleLineInput(1, 'Gravado', Decimal::fromString('2', 0), 'NIU', Decimal::fromString('50.00', 2), '10'),
        ], $context);
        self::assertSame('100.00', $general->lineExtensionAmount()->value());
        self::assertSame('18.00', $general->taxAmount()->value());
        self::assertSame('118.00', $general->payableAmount()->value());

        $discounted = $engine->calculate([
            new SaleLineInput(
                1,
                'Descuento',
                Decimal::fromString('2', 0),
                'NIU',
                Decimal::fromString('50.00', 2),
                '10',
                Decimal::fromString('10.00', 2),
            ),
        ], $context);
        self::assertSame('90.00', $discounted->lineExtensionAmount()->value());
        self::assertSame('16.20', $discounted->taxAmount()->value());
        self::assertSame('106.20', $discounted->payableAmount()->value());

        $mixed = $engine->calculate([
            new SaleLineInput(1, 'Gravado', Decimal::fromString('1', 0), 'NIU', Decimal::fromString('100.00', 2), '10'),
            new SaleLineInput(
                2,
                'Exonerado',
                Decimal::fromString('1', 0),
                'NIU',
                Decimal::fromString('50.00', 2),
                '20'
            ),
        ], $context);
        self::assertSame('150.00', $mixed->lineExtensionAmount()->value());
        self::assertSame('18.00', $mixed->taxAmount()->value());
        self::assertSame('168.00', $mixed->payableAmount()->value());

        $included = $engine->calculate([
            new SaleLineInput(
                1,
                'Incluido',
                Decimal::fromString('1', 0),
                'NIU',
                Decimal::fromString('118.00', 2),
                '10',
                null,
                true,
            ),
        ], $context);
        self::assertSame('100.00', $included->lineExtensionAmount()->value());
        self::assertSame('18.00', $included->taxAmount()->value());
        self::assertSame('118.00', $included->payableAmount()->value());
    }

    public function testGlobalDiscountDistributesRemainderByLineId(): void
    {
        $calc = (new TaxEngine())->calculate(
            [
                new SaleLineInput(
                    1,
                    'A',
                    Decimal::fromString('1', 0),
                    'NIU',
                    Decimal::fromString('50.00', 2),
                    '10'
                ),
                new SaleLineInput(
                    2,
                    'B',
                    Decimal::fromString('1', 0),
                    'NIU',
                    Decimal::fromString('50.00', 2),
                    '10'
                ),
            ],
            $this->context(),
            Decimal::fromString('10.00', 2),
        );
        self::assertSame('90.00', $calc->lineExtensionAmount()->value());
        self::assertSame('16.20', $calc->taxAmount()->value());
        self::assertSame('106.20', $calc->payableAmount()->value());
    }

    public function testZeroAndRemainderCannotCreateNegativeBases(): void
    {
        $engine = new TaxEngine();
        $zero = Decimal::zero(2);
        $one = Decimal::fromString('1', 0);
        $free = new SaleLineInput(5, 'Gratis', $one, 'NIU', $one, '21');
        $empty = new SaleLineInput(1, 'Cero', $one, 'NIU', $zero, '20');
        $result = $engine->calculate([$empty], $this->context(), $zero);
        self::assertSame('0.00', $result->payableAmount()->value());
        $items = [$free];
        foreach ([4, 1, 3, 2] as $index) {
            $items[] = new SaleLineInput($index, 'A', $one, 'NIU', Decimal::fromString('0.01', 2), '20');
        }
        $result = $engine->calculate($items, $this->context(), Decimal::fromString('0.02', 2));
        self::assertSame('0.02', $result->payableAmount()->value());
        foreach ($result->lines() as $line) {
            self::assertFalse($line->lineExtension()->isNegative());
        }
        self::assertSame('1.00', $result->lines()[4]->lineExtension()->value());
    }

    public function testExpiredRatesAreNotReusedForLaterDocuments(): void
    {
        $rates = new TaxRateSchedule([[
            'taxCode' => '1000',
            'rate' => Decimal::fromString('18', 0),
            'source' => 'TEST',
            'effectiveFrom' => new DateTimeImmutable('2026-01-01'),
            'effectiveUntil' => new DateTimeImmutable('2026-12-31'),
        ]]);
        self::assertSame('18', $rates->rateFor('1000', new DateTimeImmutable('2026-12-31 23:59'))->value());
        $this->expectException(\Open9\Cpe\Core\Exception\InvalidValue::class);
        $rates->rateFor('1000', new DateTimeImmutable('2027-01-01'));
    }

    private function context(): TaxContext
    {
        return new TaxContext(
            new DateTimeImmutable('2026-12-29'),
            'PEN',
            new TaxRateSchedule([
                [
                    'taxCode' => '1000',
                    'rate' => Decimal::fromString('18.000', 3),
                    'effectiveFrom' => new DateTimeImmutable('2020-01-01'),
                    'source' => 'TEST_FIXTURE_NOT_SUNAT_CONSTANT',
                ],
            ]),
            2,
            RoundingMode::HalfUp,
            '0101',
        );
    }
}
