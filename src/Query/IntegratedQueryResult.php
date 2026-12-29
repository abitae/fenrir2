<?php

declare(strict_types=1);

namespace Open9\Cpe\Query;

final readonly class IntegratedQueryResult
{
    /**
     * @param list<string> $observations
     */
    public function __construct(
        private bool $httpSuccess,
        private ?string $documentStatus,
        private ?string $rucStatus,
        private ?string $domicileCondition,
        private array $observations,
        private ?string $errorCode,
        private string $rawBody,
    ) {
    }

    public function httpSuccess(): bool
    {
        return $this->httpSuccess;
    }

    public function documentStatus(): ?string
    {
        return $this->documentStatus;
    }

    public function rucStatus(): ?string
    {
        return $this->rucStatus;
    }

    public function domicileCondition(): ?string
    {
        return $this->domicileCondition;
    }

    /**
     * @return list<string>
     */
    public function observations(): array
    {
        return $this->observations;
    }

    public function errorCode(): ?string
    {
        return $this->errorCode;
    }

    public function rawBody(): string
    {
        return $this->rawBody;
    }
}
