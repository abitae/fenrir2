<?php

declare(strict_types=1);

namespace Open9\Cpe\Document\Common;

use Open9\Cpe\Core\Exception\InvalidValue;
use Open9\Cpe\Core\ValueObject\IdentityDocument;
use Open9\Cpe\Core\ValueObject\Ruc;

final readonly class Party
{
    public function __construct(
        private IdentityDocument $identity,
        private string $legalName,
        private ?Address $address = null,
    ) {
        if (trim($legalName) === '') {
            throw InvalidValue::because('El nombre o razón social de la parte no puede estar vacío.');
        }
    }

    public static function withRuc(Ruc $ruc, string $legalName, ?Address $address = null): self
    {
        return new self(IdentityDocument::fromRuc($ruc), $legalName, $address);
    }

    public function identity(): IdentityDocument
    {
        return $this->identity;
    }

    public function legalName(): string
    {
        return $this->legalName;
    }

    public function address(): ?Address
    {
        return $this->address;
    }

    public function ruc(): ?Ruc
    {
        return $this->identity->ruc();
    }
}
