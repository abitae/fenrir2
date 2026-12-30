<?php

declare(strict_types=1);

namespace Open9\Cpe\Transport\OAuth;

use Open9\Cpe\Core\Exception\InvalidValue;
use Open9\Cpe\Core\ValueObject\Ruc;

final readonly class OAuthCredentials
{
    public function __construct(
        private string $clientId,
        private string $clientSecret,
        private Ruc $ruc,
        private string $solUser,
        private string $solPassword,
        private ServiceScope $scope,
        private string $environment,
    ) {
        if (
            $this->clientId === ''
            || $this->clientSecret === ''
            || trim($this->environment) === ''
            || ($this->scope !== ServiceScope::IntegratedQuery && ($this->solUser === '' || $this->solPassword === ''))
        ) {
            throw InvalidValue::because('Las credenciales OAuth no pueden estar vacías.');
        }
    }

    public static function integratedQuery(
        string $clientId,
        string $clientSecret,
        Ruc $consultant,
        string $environment,
    ): self {
        return new self($clientId, $clientSecret, $consultant, '', '', ServiceScope::IntegratedQuery, $environment);
    }

    public function clientId(): string
    {
        return $this->clientId;
    }

    public function clientSecret(): string
    {
        return $this->clientSecret;
    }

    public function ruc(): Ruc
    {
        return $this->ruc;
    }

    public function username(): string
    {
        return $this->ruc->value() . $this->solUser;
    }

    public function solPassword(): string
    {
        return $this->solPassword;
    }

    public function scope(): ServiceScope
    {
        return $this->scope;
    }

    public function environment(): string
    {
        return $this->environment;
    }

    public function cacheKey(): string
    {
        return implode('|', [
            'oauth',
            $this->environment,
            $this->ruc->value(),
            $this->clientId,
            $this->scope->value,
        ]);
    }
}
