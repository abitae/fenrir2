<?php

declare(strict_types=1);

namespace Open9\Cpe\Core\ValueObject;

use Open9\Cpe\Core\Exception\InvalidValue;
use Stringable;

/**
 * Código de moneda an3. El catálogo 02 vigente se aporta; no se inventan códigos.
 */
final readonly class Currency implements Stringable
{
    private function __construct(private string $code)
    {
    }

    public static function fromCode(string $code): self
    {
        if (preg_match('/^[A-Z]{3}$/', $code) !== 1) {
            throw InvalidValue::because('La moneda debe ser un código an3 en mayúsculas.');
        }

        return new self($code);
    }

    public function code(): string
    {
        return $this->code;
    }

    public function equals(self $other): bool
    {
        return $this->code === $other->code;
    }

    public function __toString(): string
    {
        return $this->code;
    }
}
