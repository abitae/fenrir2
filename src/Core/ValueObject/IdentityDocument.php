<?php

declare(strict_types=1);

namespace Open9\Cpe\Core\ValueObject;

use Open9\Cpe\Core\Exception\InvalidValue;

final readonly class IdentityDocument
{
    private function __construct(
        private IdentityDocumentType $type,
        private string $number,
    ) {
    }

    public static function fromParts(IdentityDocumentType|string $type, string $number): self
    {
        $resolvedType = $type instanceof IdentityDocumentType
            ? $type
            : IdentityDocumentType::fromCode($type);

        if ($number === '') {
            throw InvalidValue::because('El número de documento de identidad no puede estar vacío.');
        }

        if ($resolvedType === IdentityDocumentType::Ruc) {
            Ruc::fromString($number);
        }

        if ($resolvedType === IdentityDocumentType::Dni && preg_match('/^[0-9]{8}$/', $number) !== 1) {
            throw InvalidValue::because('El DNI debe ser una cadena de 8 dígitos.');
        }

        return new self($resolvedType, $number);
    }

    public static function fromRuc(Ruc $ruc): self
    {
        return new self(IdentityDocumentType::Ruc, $ruc->value());
    }

    public function type(): IdentityDocumentType
    {
        return $this->type;
    }

    public function number(): string
    {
        return $this->number;
    }

    public function ruc(): ?Ruc
    {
        if ($this->type !== IdentityDocumentType::Ruc) {
            return null;
        }

        return Ruc::fromString($this->number);
    }
}
