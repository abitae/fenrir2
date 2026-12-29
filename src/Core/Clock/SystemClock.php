<?php

declare(strict_types=1);

namespace Open9\Cpe\Core\Clock;

use DateTimeImmutable;
use DateTimeZone;
use Open9\Cpe\Core\Contracts\Clock;

final class SystemClock implements Clock
{
    public function now(): DateTimeImmutable
    {
        return new DateTimeImmutable('now', new DateTimeZone('UTC'));
    }
}
