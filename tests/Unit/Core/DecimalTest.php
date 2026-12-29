<?php

declare(strict_types=1);

namespace Open9\Cpe\Tests\Unit\Core;

use Open9\Cpe\Core\Exception\InvalidValue;
use Open9\Cpe\Core\ValueObject\Decimal;
use Open9\Cpe\Core\ValueObject\RoundingMode;
use PHPUnit\Framework\TestCase;

final class DecimalTest extends TestCase
{
    public function testPreservesScaleAndRejectsSilentRounding(): void
    {
        $amount = Decimal::fromString('10.50', 2);

        self::assertSame('10.50', $amount->value());
        self::assertSame(2, $amount->scale());

        $this->expectException(InvalidValue::class);
        Decimal::fromString('10.501', 2);
    }

    public function testAddsWithoutFloat(): void
    {
        $sum = Decimal::fromString('0.10', 2)->add(Decimal::fromString('0.20', 2));

        self::assertSame('0.30', $sum->value());
        self::assertTrue($sum->equals(Decimal::fromString('0.30', 2)));
    }

    public function testMultipliesAndKeepsCombinedScale(): void
    {
        $product = Decimal::fromString('1.50', 2)->multiply(Decimal::fromString('2.00', 2));

        self::assertSame('3.0000', $product->value());
    }

    public function testHalfUpRescaleIsExplicit(): void
    {
        $rounded = Decimal::fromString('1.225', 3)->rescale(2, RoundingMode::HalfUp);

        self::assertSame('1.23', $rounded->value());
    }

    public function testRejectsScientificNotationAndDivisionByZero(): void
    {
        try {
            Decimal::fromString('1e2', 2);
            self::fail('Debió rechazar notación científica.');
        } catch (InvalidValue) {
        }

        $this->expectException(InvalidValue::class);
        Decimal::fromString('1.00', 2)->divide(Decimal::zero(2), 2, RoundingMode::HalfUp);
    }
}
