<?php

declare(strict_types=1);

namespace Open9\Cpe\Core\ValueObject;

use Open9\Cpe\Core\Exception\InvalidValue;
use Stringable;

/**
 * Perfil documental. 09 es remitente y 31 es transportista.
 */
final readonly class ProfileId implements Stringable
{
    /** @var list<string> */
    private const CODES = ['01', '03', '07', '08', '09', '20', '31', '40', 'RC', 'RA', 'RR'];

    private function __construct(private string $code)
    {
    }

    public static function fromCode(string $code): self
    {
        if (!in_array($code, self::CODES, true)) {
            throw InvalidValue::because(
                sprintf('El perfil "%s" no está en el conjunto implementable o en backlog explícito.', $code)
            );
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
