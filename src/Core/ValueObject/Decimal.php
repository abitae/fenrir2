<?php

declare(strict_types=1);

namespace Open9\Cpe\Core\ValueObject;

use Open9\Cpe\Core\Exception\InvalidValue;
use Stringable;

/**
 * Decimal de precisión arbitraria basado en bcmath. Prohibido float.
 */
final readonly class Decimal implements Stringable
{
    /**
     * @param numeric-string $value
     */
    private function __construct(
        private string $value,
        private int $scale,
    ) {
    }

    public static function fromString(string $value, int $scale): self
    {
        self::assertBcmath();
        self::assertScale($scale);

        $normalized = trim($value);
        if (preg_match('/^-?(?:0|[1-9][0-9]*)(?:\.[0-9]+)?$/', $normalized) !== 1) {
            throw InvalidValue::because(
                'El decimal debe ser una cadena numérica sin notación científica ni float.'
            );
        }

        $fraction = '';
        if (str_contains($normalized, '.')) {
            $fraction = explode('.', $normalized, 2)[1];
        }

        if (strlen($fraction) > $scale) {
            throw InvalidValue::because(
                sprintf(
                    'El valor "%s" tiene más decimales que la escala %d; el redondeo debe ser explícito.',
                    $normalized,
                    $scale
                )
            );
        }

        return new self(self::numeric(bcadd(self::numeric($normalized), '0', $scale)), $scale);
    }

    public static function zero(int $scale): self
    {
        return self::fromString('0', $scale);
    }

    public function value(): string
    {
        return $this->value;
    }

    public function scale(): int
    {
        return $this->scale;
    }

    public function add(self $other): self
    {
        $scale = max($this->scale, $other->scale);

        return new self(self::numeric(bcadd($this->value, $other->value, $scale)), $scale);
    }

    public function subtract(self $other): self
    {
        $scale = max($this->scale, $other->scale);

        return new self(self::numeric(bcsub($this->value, $other->value, $scale)), $scale);
    }

    public function multiply(self $other): self
    {
        $scale = $this->scale + $other->scale;

        return new self(self::numeric(bcmul($this->value, $other->value, $scale)), $scale);
    }

    public function divide(self $other, int $scale, RoundingMode $mode): self
    {
        self::assertScale($scale);
        if (bccomp($other->value, '0', $other->scale) === 0) {
            throw InvalidValue::because('No se puede dividir entre cero.');
        }

        $raw = bcdiv($this->value, $other->value, $scale + 8);

        return (new self(self::numeric($raw), $scale + 8))->rescale($scale, $mode);
    }

    public function rescale(int $scale, RoundingMode $mode): self
    {
        self::assertScale($scale);
        if ($scale === $this->scale) {
            return $this;
        }

        if ($scale > $this->scale) {
            return new self(self::numeric(bcadd($this->value, '0', $scale)), $scale);
        }

        return new self(self::numeric($this->roundTo($scale, $mode)), $scale);
    }

    public function compare(self $other): int
    {
        $scale = max($this->scale, $other->scale);

        return bccomp($this->value, $other->value, $scale);
    }

    public function equals(self $other): bool
    {
        return $this->compare($other) === 0;
    }

    public function isNegative(): bool
    {
        return bccomp($this->value, '0', $this->scale) < 0;
    }

    public function __toString(): string
    {
        return $this->value;
    }

    private function roundTo(int $scale, RoundingMode $mode): string
    {
        $factor = self::numeric(bcpow('10', (string) $scale, 0));
        $shifted = self::numeric(bcmul($this->value, $factor, $this->scale));
        $truncated = self::numeric(bcadd($shifted, '0', 0));
        $remainder = self::numeric(bcsub($shifted, $truncated, $this->scale));
        $zero = bccomp($remainder, '0', $this->scale) === 0;

        if ($zero) {
            return self::numeric(bcdiv($truncated, $factor, $scale));
        }

        $negative = bccomp($this->value, '0', $this->scale) < 0;
        $absRemainder = $negative ? self::numeric(bcmul($remainder, '-1', $this->scale)) : $remainder;
        $half = '0.5';

        $adjustAwayFromZero = match ($mode) {
            RoundingMode::Down => false,
            RoundingMode::Up => true,
            RoundingMode::HalfUp => bccomp($absRemainder, $half, $this->scale) >= 0,
        };

        if ($adjustAwayFromZero) {
            $truncated = $negative
                ? self::numeric(bcsub($truncated, '1', 0))
                : self::numeric(bcadd($truncated, '1', 0));
        }

        return self::numeric(bcdiv($truncated, $factor, $scale));
    }

    /**
     * @return numeric-string
     */
    private static function numeric(string $value): string
    {
        if (!is_numeric($value)) {
            throw InvalidValue::because('El cálculo decimal produjo un valor no numérico.');
        }

        return $value;
    }

    private static function assertScale(int $scale): void
    {
        if ($scale < 0 || $scale > 18) {
            throw InvalidValue::because('La escala decimal debe estar entre 0 y 18.');
        }
    }

    private static function assertBcmath(): void
    {
        if (!extension_loaded('bcmath')) {
            throw InvalidValue::because('Decimal requiere la extensión bcmath.');
        }
    }
}
