<?php

declare(strict_types=1);

namespace Open9\Cpe\Gre;

use Psr\Http\Client\ClientInterface;

/** Doble PSR-18 que garantiza que no abre conexiones. */
interface OfflineGreClient extends ClientInterface
{
}
