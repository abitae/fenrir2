<?php

declare(strict_types=1);

namespace Open9\Cpe\Tests\Support;

use Open9\Cpe\Core\ValueObject\Ruc;
use Open9\Cpe\Signature\SigningIdentity;
use RuntimeException;

final class TestCertificates
{
    public static function identity(string $ruc = '20100000001'): SigningIdentity
    {
        $config = [
            'digest_alg' => 'sha256',
            'private_key_bits' => 2048,
            'private_key_type' => OPENSSL_KEYTYPE_RSA,
        ];
        $private = openssl_pkey_new($config);
        if ($private === false) {
            throw new RuntimeException('No se pudo generar clave de prueba.');
        }

        $csr = openssl_csr_new(['commonName' => 'Open9 Test'], $private, $config);
        if (!$csr instanceof \OpenSSLCertificateSigningRequest) {
            throw new RuntimeException('No se pudo generar CSR de prueba.');
        }

        $certificate = openssl_csr_sign($csr, null, $private, 2, $config);
        if ($certificate === false) {
            throw new RuntimeException('No se pudo firmar el certificado de prueba.');
        }

        openssl_x509_export($certificate, $certificatePem);
        openssl_pkey_export($private, $privateKeyPem);
        if (!is_string($certificatePem) || !is_string($privateKeyPem)) {
            throw new RuntimeException('No se pudo exportar el material de prueba.');
        }

        return SigningIdentity::fromPem(
            $certificatePem,
            $privateKeyPem,
            Ruc::fromString($ruc),
            'Transportes Ficticios SAC',
        );
    }
}
