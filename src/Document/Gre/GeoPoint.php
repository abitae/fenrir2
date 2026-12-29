<?php

declare(strict_types=1);

namespace Open9\Cpe\Document\Gre;

use Open9\Cpe\Core\Exception\InvalidValue;
use Open9\Cpe\Core\ValueObject\Decimal;

final readonly class GeoPoint
{
    public function __construct(
        private Decimal $latitude,
        private Decimal $longitude,
    ) {
        if ($this->latitude->scale() > 8 || $this->longitude->scale() > 8) {
            throw InvalidValue::because('La georreferencia admite hasta 8 decimales según SUN-10 n(3,8).');
        }
    }

    public function latitude(): Decimal
    {
        return $this->latitude;
    }

    public function longitude(): Decimal
    {
        return $this->longitude;
    }
}
