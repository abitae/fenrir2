<?php

declare(strict_types=1);

namespace Open9\Cpe\Core\ValueObject;

use Open9\Cpe\Core\Exception\InvalidValue;
use Stringable;

final readonly class Series implements Stringable
{
    private function __construct(private string $value)
    {
    }

    public static function fromString(string $value): self
    {
        if ($value === '') {
            throw InvalidValue::because('La serie no puede estar vacía.');
        }

        return new self($value);
    }

    public function value(): string
    {
        return $this->value;
    }

    public function startsWithDigit(): bool
    {
        return preg_match('/^[0-9]/', $this->value) === 1;
    }

    public function equals(self $other): bool
    {
        return $this->value === $other->value;
    }

    public function assertCompatibleWith(DocumentType $type): void
    {
        $series = $this->value;
        $code = $type->code();

        $ok = match ($code) {
            '31' => preg_match('/^V[A-Z0-9]{3}$/', $series) === 1,
            '09' => preg_match('/^T[A-Z0-9]{3}$/', $series) === 1,
            '01' => preg_match('/^F[A-Z0-9]{3}$/', $series) === 1
                || preg_match('/^[0-9]{1,4}$/', $series) === 1,
            '03' => preg_match('/^B[A-Z0-9]{3}$/', $series) === 1
                || preg_match('/^[0-9]{1,4}$/', $series) === 1,
            '07', '08' => preg_match('/^[FB][A-Z0-9]{3}$/', $series) === 1
                || preg_match('/^[0-9]{1,4}$/', $series) === 1,
            '20' => preg_match('/^R[A-Z0-9]{3}$/', $series) === 1
                || preg_match('/^[0-9]{1,4}$/', $series) === 1,
            '40' => preg_match('/^P[A-Z0-9]{3}$/', $series) === 1
                || preg_match('/^[0-9]{1,4}$/', $series) === 1,
            default => preg_match('/^[A-Z0-9]{1,4}$/', $series) === 1,
        };

        if (!$ok) {
            throw InvalidValue::because(
                sprintf('La serie "%s" es incompatible con el tipo de documento %s.', $series, $code)
            );
        }
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
