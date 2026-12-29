<?php

declare(strict_types=1);

namespace Open9\Cpe\Core\ValueObject;

use Open9\Cpe\Core\Exception\InvalidValue;
use Stringable;

/**
 * RUC peruano como cadena de 11 dígitos.
 *
 * Formato verificado en SUN-10 (n11) y SUN-14. El dígito verificador
 * no está especificado en las fuentes descargadas; no se inventa.
 */
final readonly class Ruc implements Stringable
{
    private function __construct(private string $value)
    {
    }

    public static function fromString(string $value): self
    {
        if (preg_match('/^[0-9]{11}$/', $value) !== 1) {
            throw InvalidValue::because(
                'El RUC debe ser una cadena de 11 dígitos, conservando ceros a la izquierda.'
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
