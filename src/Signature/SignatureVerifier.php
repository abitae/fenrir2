<?php

declare(strict_types=1);

namespace Open9\Cpe\Signature;

use Open9\Cpe\Core\Clock\SystemClock;
use Open9\Cpe\Core\Contracts\Clock;
use Open9\Cpe\Xml\Parser\SafeXml;
use Open9\Cpe\Xml\SignedXml;
use RobRichards\XMLSecLibs\XMLSecurityDSig;

final class SignatureVerifier
{
    public function __construct(private SafeXml $safeXml, private Clock $clock = new SystemClock())
    {
    }

    public function verify(
        SignedXml $xml,
        SignatureProfile $profile,
        ?SigningIdentity $expected = null,
    ): SignatureReport {
        $errors = [];
        $document = $this->safeXml->load($xml->bytes());
        $xpath = $this->safeXml->xpath($document);
        $sig = '/*/ext:UBLExtensions/ext:UBLExtension/ext:ExtensionContent/ds:Signature';
        $info = $sig . '/ds:SignedInfo';
        $ref = $info . '/ds:Reference';
        $cert = $sig . '/ds:KeyInfo/ds:X509Data/ds:X509Certificate';
        foreach (
            [
            '//ds:Signature', $sig, $info, $ref, $ref . '[@URI=""]', $ref . '/ds:Transforms',
            $cert, '//ds:X509Certificate', $sig . '/ds:SignatureValue', '/*/cac:Signature/cbc:ID',
            ] as $path
        ) {
            if ($xpath->evaluate("count($path)") !== 1.0) {
                return new SignatureReport(false, ['Firma o referencia ambigua o ausente.'], $profile->source());
            }
        }
        foreach (
            [
            $info . '/ds:CanonicalizationMethod' => $profile->canonicalizationUri(),
            $info . '/ds:SignatureMethod' => $profile->signatureMethodUri(),
            $ref . '/ds:DigestMethod' => $profile->digestMethodUri(),
            $ref . '/ds:Transforms/ds:Transform' => $profile->transformUri(),
            ] as $path => $algorithm
        ) {
            if (
                $xpath->evaluate("count($path)") !== 1.0
                || $xpath->evaluate("string($path/@Algorithm)") !== $algorithm
            ) {
                return new SignatureReport(false, ['Algoritmo ajeno al perfil.'], $profile->source());
            }
        }
        $dsig = new XMLSecurityDSig();
        $signatureNode = $dsig->locateSignature($document);
        if ($signatureNode === null) {
            return new SignatureReport(false, ['No se encontró ds:Signature.'], $profile->source());
        }

        $dsig->canonicalizeSignedInfo();
        $key = $dsig->locateKey();
        if ($key === null) {
            return new SignatureReport(false, ['No se encontró la clave de la firma.'], $profile->source());
        }

        $certificate = $this->safeXml->stringValue($document, '//ds:X509Certificate');
        if ($certificate === null) {
            $errors[] = 'La firma no incluye ds:X509Certificate.';
        } else {
            $pem = "-----BEGIN CERTIFICATE-----\n"
                . chunk_split(preg_replace('/\s+/', '', $certificate) ?? $certificate, 64, "\n")
                . "-----END CERTIFICATE-----\n";
            $fingerprint = openssl_x509_fingerprint($pem, 'sha256');
            if (
                $fingerprint === false
                || ($expected !== null && (
                    !$expected->isValidAt($this->clock->now())
                    || !$expected->holderRuc()->equals($xml->documentId()->issuerRuc())
                    || $expected->holderRuc()->value() !== $xpath->evaluate('string(/*/cac:Signature/cbc:ID)')
                    || $fingerprint !== openssl_x509_fingerprint($expected->certificatePem(), 'sha256')
                ))
            ) {
                return new SignatureReport(false, ['Certificado inesperado o vencido.'], $profile->source());
            }
            $key->loadKey($pem, false, true);
        }

        try {
            $valid = $dsig->verify($key) === 1;
        } catch (\Throwable) {
            return new SignatureReport(false, ['Verificación XMLDSig fallida.'], $profile->source());
        }

        if (!$valid) {
            $errors[] = 'La verificación criptográfica de la firma falló.';
        }

        try {
            $dsig->validateReference();
        } catch (\Throwable) {
            $errors[] = 'Verificación XMLDSig fallida.';
        }

        $cacId = $this->safeXml->stringValue($document, '//cac:Signature/cbc:ID');
        if ($cacId === null) {
            $errors[] = 'Falta cac:Signature/cbc:ID.';
        }

        return new SignatureReport($errors === [], $errors, $profile->source());
    }
}
