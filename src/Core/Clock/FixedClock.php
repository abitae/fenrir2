<?php

declare(strict_types=1);

namespace Open9\Cpe\Core\Clock;

use DateTimeImmutable;
use DateTimeZone;
use Open9\Cpe\Core\Contracts\Clock;

final readonly class FixedClock implements Clock
{
    private DateTimeImmutable $instant;

    public function __construct(DateTimeImmutable $instant)
    {
        $this->instant = $instant->setTimezone(new DateTimeZone('UTC'));
    }

    public function now(): DateTimeImmutable
    {
        return $this->instant;
    }
}
