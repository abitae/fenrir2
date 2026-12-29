<?php

declare(strict_types=1);

namespace Open9\Cpe\Gre;

use Open9\Cpe\Archive\ZipInspector;
use Open9\Cpe\Core\Exception\CpeException;
use Open9\Cpe\Core\Result\FiscalOutcome;
use Open9\Cpe\Core\ValueObject\DocumentId;
use Open9\Cpe\Xml\Parser\SafeXml;
use ZipArchive;

final class CdrParser
{
    public function __construct(
        private SafeXml $safeXml,
        private ZipInspector $zipInspector,
    ) {
    }

    public function parseZip(string $zipBytes, DocumentId $expected): CdrResult
    {
        $names = $this->zipInspector->inspect($zipBytes);
        $xmlName = null;
        foreach ($names as $name) {
            if (str_ends_with(strtolower($name), '.xml')) {
                $xmlName = $name;
                break;
            }
        }

        if ($xmlName === null) {
            throw new CpeException('El ZIP de CDR no contiene XML.');
        }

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

    public function parseXml(string $xml, DocumentId $expected): CdrResult
    {
        $document = $this->safeXml->load($xml);
        $code = $this->safeXml->stringValue($document, '//cbc:ResponseCode') ?? '';
        $description = $this->safeXml->stringValue($document, '//cbc:Description') ?? '';
        $reference = $this->safeXml->stringValue($document, '//cac:DocumentReference/cbc:ID')
            ?? $this->safeXml->stringValue($document, '//cac:DocumentResponse/cac:DocumentReference/cbc:ID');

        if ($reference !== null && $reference !== $expected->seriesAndNumber() && $reference !== (string) $expected) {
            throw new CpeException('La CDR no corresponde a la identidad del documento enviado.');
        }

        $notes = [];
        $xpath = $this->safeXml->xpath($document);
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
