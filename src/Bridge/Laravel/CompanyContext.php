<?php

declare(strict_types=1);

namespace Open9\Cpe\Bridge\Laravel;

use Open9\Cpe\Core\ValueObject\Ruc;

/**
 * Aislamiento multiempresa. El núcleo no depende de Laravel.
 */
final readonly class CompanyContext
{
    public function __construct(
        private Ruc $ruc,
        private string $environment,
        private string $storagePrefix,
    ) {
    }

    public function ruc(): Ruc
    {
        return $this->ruc;
    }

    public function environment(): string
    {
        return $this->environment;
    }

    public function storagePrefix(): string
    {
        return $this->storagePrefix;
    }

    public function cacheNamespace(): string
    {
        return $this->environment . ':' . $this->ruc->value();
    }
}
