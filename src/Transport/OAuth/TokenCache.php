<?php

declare(strict_types=1);

namespace Open9\Cpe\Transport\OAuth;

final class TokenCache
{
    /** @var array<string, AccessToken> */
    private array $tokens = [];

    public function get(string $key): ?AccessToken
    {
        return $this->tokens[$key] ?? null;
    }

    public function put(AccessToken $token): void
    {
        $this->tokens[$token->cacheKey()] = $token;
    }

    public function forget(string $key): void
    {
        unset($this->tokens[$key]);
    }
}
