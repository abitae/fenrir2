<?php

declare(strict_types=1);

namespace Open9\Cpe\Gre;

use Open9\Cpe\Archive\ZipInspector;
use Open9\Cpe\Core\Exception\CpeException;
use Open9\Cpe\Core\Result\FiscalOutcome;
use Open9\Cpe\Core\ValueObject\DocumentId;
use Open9\Cpe\Document\Summary\SummaryId;
use Open9\Cpe\Xml\Parser\SafeXml;
use Open9\Cpe\Xml\NamespaceRegistry;
use ZipArchive;

final class CdrParser
{
    public function __construct(
        private SafeXml $safeXml,
        private ZipInspector $zipInspector,
    ) {
    }

    public function parseZip(string $zipBytes, DocumentId|SummaryId $expected): CdrResult
    {
        $xmlName = 'R-' . $expected->filenameStem() . '.xml';
        $this->zipInspector->inspect($zipBytes, $xmlName);

        $tmp = tempnam(sys_get_temp_dir(), 'o9c');
        if ($tmp === false) {
            throw new CpeException('No se pudo crear temporal para CDR.');
        }

        try {
            file_put_contents($tmp, $zipBytes);
            $zip = new ZipArchive();
            if ($zip->open($tmp) !== true) {
                throw new CpeException('No se pudo abrir el ZIP de CDR.');
            }
            $xml = $zip->getFromName($xmlName);
            $zip->close();
            if ($xml === false) {
                throw new CpeException('No se pudo extraer el XML de CDR.');
            }

            return $this->parseXml($xml, $expected);
        } finally {
            @unlink($tmp);
        }
    }

    public function parseXml(string $xml, DocumentId|SummaryId $expected): CdrResult
    {
        $document = $this->safeXml->load($xml);
        $xpath = $this->safeXml->xpath($document);
        $block = '/doc:ApplicationResponse/cac:DocumentResponse';
        $ref = $block . '/cac:DocumentReference';
        $response = $block . '/cac:Response';
        if ($document->documentElement?->namespaceURI !== NamespaceRegistry::APPLICATION_RESPONSE) {
            throw new CpeException('Espacio de nombres de CDR incorrecto.');
        }
        foreach ([$block, $response, $response . '/cbc:ResponseCode', $ref, $ref . '/cbc:ID'] as $path) {
            if ($xpath->evaluate("count($path)") !== 1.0) {
                throw new CpeException('La CDR requiere una respuesta y referencia inequívocas.');
            }
        }
        if (
            $xpath->evaluate('count(//cac:DocumentResponse)') !== 1.0
            || $xpath->evaluate('count(//cbc:ResponseCode)') !== 1.0
            || $xpath->evaluate('count(//cac:DocumentReference)') !== 1.0
            || $xpath->evaluate('count(//cbc:ResponseCode/* | //cac:DocumentReference/cbc:ID/*)') !== 0.0
        ) {
            throw new CpeException('Respuesta CDR ambigua.');
        }
        $code = $this->safeXml->stringValue($document, $response . '/cbc:ResponseCode') ?? '';
        $description = $this->safeXml->stringValue($document, $response . '/cbc:Description') ?? '';
        $reference = $this->safeXml->stringValue($document, $ref . '/cbc:ID');
        $issuer = $expected->issuerRuc()->value();
        $type = $expected instanceof SummaryId ? $expected->kind() : $expected->type()->code();
        foreach (
            [
            $ref . '/cbc:DocumentTypeCode' => $type,
            $ref . '/cac:IssuerParty/cac:PartyIdentification/cbc:ID' => $issuer,
            '/doc:ApplicationResponse/cac:ReceiverParty/cac:PartyIdentification/cbc:ID' => $issuer,
            $response . '/cbc:ReferenceID' => $reference,
            ] as $path => $value
        ) {
            if (
                $xpath->evaluate("count($path)") > 0
                && (
                    $xpath->evaluate("count($path)") !== 1.0
                    || $this->safeXml->stringValue($document, $path) !== $value
                )
            ) {
                throw new CpeException('La CDR presenta datos incompatibles con el documento.');
            }
        }
        $number = $expected instanceof SummaryId ? $expected->identifier() : $expected->seriesAndNumber();
        if ($reference !== $number && $reference !== (string) $expected) {
            throw new CpeException('La CDR no corresponde a la identidad del documento enviado.');
        }

        $notes = [];
        $noteNodes = $xpath->query('//cbc:Note');
        if ($noteNodes !== false) {
            foreach ($noteNodes as $node) {
                $text = trim($node->textContent ?? '');
                if ($text !== '') {
                    $notes[] = $text;
                }
            }
        }

        return new CdrResult(
            $expected,
            $code,
            $description,
            $this->mapOutcome($code, $notes),
            $notes,
            $xml,
        );
    }

    /**
     * @param list<string> $notes
     */
    private function mapOutcome(string $code, array $notes): FiscalOutcome
    {
        if ($code === '0') {
            return $notes === [] ? FiscalOutcome::Accepted : FiscalOutcome::AcceptedWithObservations;
        }

        if ($code !== '' && ctype_digit($code) && (int) $code >= 2000) {
            return FiscalOutcome::Rejected;
        }

        return FiscalOutcome::Unknown;
    }
}
