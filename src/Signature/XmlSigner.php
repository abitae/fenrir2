<?php

declare(strict_types=1);

namespace Open9\Cpe\Signature;

use DOMElement;
use Open9\Cpe\Core\Contracts\Clock;
use Open9\Cpe\Core\Exception\CpeException;
use Open9\Cpe\Xml\NamespaceRegistry;
use Open9\Cpe\Xml\Parser\SafeXml;
use Open9\Cpe\Xml\SignedXml;
use Open9\Cpe\Xml\UnsignedXml;
use Open9\Cpe\Xml\SummaryXml;
use RobRichards\XMLSecLibs\XMLSecurityDSig;
use RobRichards\XMLSecLibs\XMLSecurityKey;

final class XmlSigner
{
    public function __construct(
        private SafeXml $safeXml,
        private Clock $clock,
    ) {
    }

    public function sign(
        UnsignedXml|SummaryXml $xml,
        SigningIdentity $identity,
        SignatureProfile $profile,
    ): SignedXml {
        if (!$identity->isValidAt($this->clock->now())) {
            throw new CpeException('El certificado de firma está fuera de vigencia.');
        }

        if (!$identity->holderRuc()->equals($xml->documentId()->issuerRuc())) {
            throw new CpeException('El RUC del certificado no coincide con el emisor del documento.');
        }

        $document = $this->safeXml->load($xml->bytes());
        $xpath = $this->safeXml->xpath($document);
        if ($xml instanceof SummaryXml) {
            $id = $xml->summaryId();
            $root = $id->kind() === 'RC' ? 'SummaryDocuments' : 'VoidedDocuments';
            $issuer = '/*/cac:AccountingSupplierParty/cbc:CustomerAssignedAccountID';
            if (
                $document->documentElement?->localName !== $root
                || $xpath->evaluate('count(/*/cbc:ID)') !== 1.0
                || $this->safeXml->stringValue($document, '/*/cbc:ID') !== $id->identifier()
                || $this->safeXml->stringValue($document, $issuer) !== $id->issuerRuc()->value()
            ) {
                throw new CpeException('Identidad de resumen incompatible con su XML.');
            }
        }
        $nodes = $xpath->query('//ext:UBLExtensions/ext:UBLExtension/ext:ExtensionContent');
        $content = $nodes === false ? null : $nodes->item(0);
        if (!$content instanceof DOMElement) {
            throw new CpeException('El XML no contiene ext:ExtensionContent para la firma.');
        }

        $this->appendCacSignature($document, $identity);

        $dsig = new XMLSecurityDSig();
        $dsig->setCanonicalMethod($profile->canonicalizationUri());
        $dsig->addReference(
            $document,
            $profile->digestMethodUri(),
            [$profile->transformUri()],
            ['force_uri' => true]
        );

        $key = new XMLSecurityKey($profile->signatureMethodUri(), ['type' => 'private']);
        $key->loadKey($identity->privateKeyPem(), false);
        $dsig->sign($key);
        $dsig->add509Cert($identity->certificatePem(), true);
        $dsig->appendSignature($content);

        $signed = $document->saveXML();
        if ($signed === false) {
            throw new CpeException('No se pudo serializar el XML firmado.');
        }

        $result = new SignedXml($signed, $xml->documentId(), $xml->rootLocalName(), $profile->source());
        $report = (new SignatureVerifier($this->safeXml, $this->clock))->verify($result, $profile, $identity);
        if (!$report->isValid()) {
            throw new CpeException(implode(' ', $report->errors()));
        }

        return $result;
    }

    private function appendCacSignature(\DOMDocument $document, SigningIdentity $identity): void
    {
        $root = $document->documentElement;
        if ($root === null) {
            throw new CpeException('El XML firmado no tiene raíz.');
        }

        $signature = $document->createElementNS(NamespaceRegistry::CAC, 'cac:Signature');
        $id = $document->createElementNS(NamespaceRegistry::CBC, 'cbc:ID', $identity->holderRuc()->value());
        $signature->appendChild($id);

        $party = $document->createElementNS(NamespaceRegistry::CAC, 'cac:SignatoryParty');
        $identification = $document->createElementNS(NamespaceRegistry::CAC, 'cac:PartyIdentification');
        $partyId = $document->createElementNS(NamespaceRegistry::CBC, 'cbc:ID', $identity->holderRuc()->value());
        $identification->appendChild($partyId);
        $party->appendChild($identification);
        $partyName = $document->createElementNS(NamespaceRegistry::CAC, 'cac:PartyName');
        $name = $document->createElementNS(NamespaceRegistry::CBC, 'cbc:Name', $identity->holderName());
        $partyName->appendChild($name);
        $party->appendChild($partyName);
        $signature->appendChild($party);

        $attachment = $document->createElementNS(NamespaceRegistry::CAC, 'cac:DigitalSignatureAttachment');
        $external = $document->createElementNS(NamespaceRegistry::CAC, 'cac:ExternalReference');
        $uri = $document->createElementNS(NamespaceRegistry::CBC, 'cbc:URI', $identity->holderRuc()->value());
        $external->appendChild($uri);
        $attachment->appendChild($external);
        $signature->appendChild($attachment);

        $inserted = false;
        foreach ($root->childNodes as $child) {
            if (
                $child instanceof DOMElement
                && in_array($child->localName, ['DespatchSupplierParty', 'AccountingSupplierParty'], true)
            ) {
                $root->insertBefore($signature, $child);
                $inserted = true;
                break;
            }
        }

        if (!$inserted) {
            $root->appendChild($signature);
        }
    }
}
