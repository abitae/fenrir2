<?php

declare(strict_types=1);

namespace Open9\Cpe\Signature;

use Open9\Cpe\Xml\Parser\SafeXml;
use Open9\Cpe\Xml\SignedXml;
use RobRichards\XMLSecLibs\XMLSecurityDSig;
use RobRichards\XMLSecLibs\XMLSecurityKey;

final class SignatureVerifier
{
    public function __construct(private SafeXml $safeXml)
    {
    }

    public function verify(SignedXml $xml, SignatureProfile $profile): SignatureReport
    {
        $errors = [];
        $document = $this->safeXml->load($xml->bytes());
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
            $key->loadKey($pem, false, true);
        }

        try {
            $valid = $dsig->verify($key) === 1;
        } catch (\Throwable $exception) {
            return new SignatureReport(false, [$exception->getMessage()], $profile->source());
        }

        if (!$valid) {
            $errors[] = 'La verificación criptográfica de la firma falló.';
        }

        try {
            $dsig->validateReference();
        } catch (\Throwable $exception) {
            $errors[] = $exception->getMessage();
        }

        $cacId = $this->safeXml->stringValue($document, '//cac:Signature/cbc:ID');
        if ($cacId === null) {
            $errors[] = 'Falta cac:Signature/cbc:ID.';
        }

        return new SignatureReport($errors === [], $errors, $profile->source());
    }
}
