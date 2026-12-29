<?php

declare(strict_types=1);

namespace Open9\Cpe\Core\Result;

/**
 * @template T
 */
final readonly class Success
{
    /**
     * @param T $payload
     */
    public function __construct(private mixed $payload)
    {
    }

    /**
     * @return T
     */
    public function payload(): mixed
    {
        return $this->payload;
    }
}
