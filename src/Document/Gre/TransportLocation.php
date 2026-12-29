<?php

declare(strict_types=1);

namespace Open9\Cpe\Document\Gre;

use Open9\Cpe\Core\ValueObject\Ruc;
use Open9\Cpe\Core\ValueObject\Ubigeo;

final readonly class TransportLocation
{
    public function __construct(
        private ?Ubigeo $ubigeo = null,
        private ?string $line = null,
        private ?GeoPoint $geoPoint = null,
        private ?Ruc $associatedRuc = null,
        private ?string $establishmentCode = null,
    ) {
    }

    public function ubigeo(): ?Ubigeo
    {
        return $this->ubigeo;
    }

    public function line(): ?string
    {
        return $this->line;
    }

    public function geoPoint(): ?GeoPoint
    {
        return $this->geoPoint;
    }

    public function associatedRuc(): ?Ruc
    {
        return $this->associatedRuc;
    }

    public function establishmentCode(): ?string
    {
        return $this->establishmentCode;
    }
}
