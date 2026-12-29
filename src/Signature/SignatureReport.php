<?php

declare(strict_types=1);

namespace Open9\Cpe\Signature;

final readonly class SignatureReport
{
    /**
     * @param list<string> $errors
     */
    public function __construct(
        private bool $valid,
        private array $errors,
        private string $profileSource,
    ) {
    }

    public function isValid(): bool
    {
        return $this->valid;
    }

    /**
     * @return list<string>
     */
    public function errors(): array
    {
        return $this->errors;
    }

    public function profileSource(): string
    {
        return $this->profileSource;
    }
}
