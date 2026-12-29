<?php

declare(strict_types=1);

namespace Open9\Cpe\Signature;

use Open9\Cpe\Core\Exception\InvalidValue;

/**
 * Perfil XMLDSig explícito. SUN-03/SUN-10 exigen los tags de algoritmo,
 * pero no enumeran los URI. El llamador debe aportar el perfil; no se infiere.
 */
final readonly class SignatureProfile
{
    public function __construct(
        private string $canonicalizationUri,
        private string $signatureMethodUri,
        private string $digestMethodUri,
        private string $transformUri,
        private string $source,
    ) {
        foreach ([$canonicalizationUri, $signatureMethodUri, $digestMethodUri, $transformUri, $source] as $value) {
            if (trim($value) === '') {
                throw InvalidValue::because('El perfil de firma requiere URI y fuente no vacíos.');
            }
        }
    }

    /**
     * Perfil de laboratorio. No declara conformidad SUNAT (OPEN-03).
     */
    public static function testOnlySha256(): self
    {
        return new self(
            'http://www.w3.org/2001/10/xml-exc-c14n#',
            'http://www.w3.org/2001/04/xmldsig-more#rsa-sha256',
            'http://www.w3.org/2001/04/xmlenc#sha256',
            'http://www.w3.org/2000/09/xmldsig#enveloped-signature',
            'TEST_ONLY',
        );
    }

    public function canonicalizationUri(): string
    {
        return $this->canonicalizationUri;
    }

    public function signatureMethodUri(): string
    {
        return $this->signatureMethodUri;
    }

    public function digestMethodUri(): string
    {
        return $this->digestMethodUri;
    }

    public function transformUri(): string
    {
        return $this->transformUri;
    }

    public function source(): string
    {
        return $this->source;
    }

    public function isTestOnly(): bool
    {
        return $this->source === 'TEST_ONLY';
    }
}
