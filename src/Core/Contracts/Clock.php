<?php

declare(strict_types=1);

namespace Open9\Cpe\Core\Contracts;

use DateTimeImmutable;

/**
 * Reloj inyectable. Los timestamps técnicos se obtienen en UTC.
 * La fecha fiscal del documento la aporta el integrador; no se infiere de este reloj.
 */
interface Clock
{
    public function now(): DateTimeImmutable;
}
