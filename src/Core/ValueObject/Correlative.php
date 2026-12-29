<?php

declare(strict_types=1);

namespace Open9\Cpe\Core\ValueObject;

use Open9\Cpe\Core\Exception\InvalidValue;
use Stringable;

final readonly class Correlative implements Stringable
{
    private function __construct(private int $value)
    {
    }

    public static function fromInt(int $value): self
    {
        if ($value < 1 || $value > 99_999_999) {
            throw InvalidValue::because(
                'El correlativo debe ser un entero entre 1 y 99999999.'
            );
        }

        return new self($value);
    }

    public static function fromString(string $value): self
    {
        if (preg_match('/^[1-9][0-9]{0,7}$/', $value) !== 1) {
            throw InvalidValue::because(
                'El correlativo debe ser numérico de 1 a 8 dígitos y mayor que cero.'
            );
        }

        return new self((int) $value);
    }

    public function value(): int
    {
        return $this->value;
    }

    public function toCanonicalString(): string
    {
        return (string) $this->value;
    }

    public function equals(self $other): bool
    {
        return $this->value === $other->value;
    }

    public function __toString(): string
    {
        return $this->toCanonicalString();
    }
}
