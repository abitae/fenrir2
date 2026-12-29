<?php

declare(strict_types=1);

namespace Open9\Cpe\Signature;

use DateTimeImmutable;
use Open9\Cpe\Core\Exception\InvalidValue;
use Open9\Cpe\Core\ValueObject\Ruc;

final readonly class SigningIdentity
{
    public function __construct(
        private string $certificatePem,
        private string $privateKeyPem,
        private Ruc $holderRuc,
        private string $holderName,
        private DateTimeImmutable $notBefore,
        private DateTimeImmutable $notAfter,
    ) {
        if (!str_contains($this->certificatePem, 'BEGIN CERTIFICATE')) {
            throw InvalidValue::because('El certificado debe entregarse en PEM.');
        }

        if (!str_contains($this->privateKeyPem, 'PRIVATE KEY')) {
            throw InvalidValue::because('La clave privada debe entregarse en PEM y no se persiste.');
        }

        if (trim($this->holderName) === '') {
            throw InvalidValue::because('El nombre del titular del certificado no puede estar vacío.');
        }
    }

    public static function fromPem(
        string $certificatePem,
        string $privateKeyPem,
        Ruc $holderRuc,
        string $holderName,
    ): self {
        $parsed = openssl_x509_parse($certificatePem);
        if ($parsed === false) {
            throw InvalidValue::because('No se pudo interpretar el certificado X.509.');
        }

        $from = $parsed['validFrom_time_t'] ?? null;
        $to = $parsed['validTo_time_t'] ?? null;
        if (!is_int($from) || !is_int($to)) {
            throw InvalidValue::because('El certificado no expone vigencia verificable.');
        }

        return new self(
            $certificatePem,
            $privateKeyPem,
            $holderRuc,
            $holderName,
            (new DateTimeImmutable())->setTimestamp($from),
            (new DateTimeImmutable())->setTimestamp($to),
        );
    }

    public function certificatePem(): string
    {
        return $this->certificatePem;
    }

    public function privateKeyPem(): string
    {
        return $this->privateKeyPem;
    }

    public function holderRuc(): Ruc
    {
        return $this->holderRuc;
    }

    public function holderName(): string
    {
        return $this->holderName;
    }

    public function isValidAt(DateTimeImmutable $instant): bool
    {
        return $instant >= $this->notBefore && $instant <= $this->notAfter;
    }
}
