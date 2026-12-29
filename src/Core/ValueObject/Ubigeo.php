<?php

declare(strict_types=1);

namespace Open9\Cpe\Core\ValueObject;

use Open9\Cpe\Core\Exception\InvalidValue;
use Stringable;

/**
 * Ubigeo de 6 dígitos (SUN-10, catálogo 13).
 * La existencia en el listado INEI no se valida: el catálogo no está ingerido.
 */
final readonly class Ubigeo implements Stringable
{
    private function __construct(private string $value)
    {
    }

    public static function fromString(string $value): self
    {
        if (preg_match('/^[0-9]{6}$/', $value) !== 1) {
            throw InvalidValue::because(
                'El ubigeo debe ser una cadena de 6 dígitos, conservando ceros a la izquierda.'
            );
        }

        return new self($value);
    }

    public function value(): string
    {
        return $this->value;
    }

    public function equals(self $other): bool
    {
        return $this->value === $other->value;
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
