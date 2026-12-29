<?php

declare(strict_types=1);

namespace Open9\Cpe\Transport\OAuth;

use DateTimeImmutable;
use Open9\Cpe\Core\Exception\InvalidValue;

final readonly class AccessToken
{
    public function __construct(
        private string $value,
        private string $tokenType,
        private DateTimeImmutable $expiresAt,
        private string $cacheKey,
    ) {
        if ($this->value === '') {
            throw InvalidValue::because('El access_token no puede estar vacío.');
        }
    }

    public function value(): string
    {
        return $this->value;
    }

    public function tokenType(): string
    {
        return $this->tokenType;
    }

    public function expiresAt(): DateTimeImmutable
    {
        return $this->expiresAt;
    }

    public function cacheKey(): string
    {
        return $this->cacheKey;
    }

    public function isExpiredAt(DateTimeImmutable $instant, int $marginSeconds): bool
    {
        return $instant->getTimestamp() + $marginSeconds >= $this->expiresAt->getTimestamp();
    }
}
