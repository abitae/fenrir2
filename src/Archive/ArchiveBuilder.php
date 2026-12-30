<?php

declare(strict_types=1);

namespace Open9\Cpe\Archive;

use Open9\Cpe\Core\Exception\CpeException;
use Open9\Cpe\Core\ValueObject\DocumentId;
use Open9\Cpe\Document\Summary\SummaryId;
use Open9\Cpe\Xml\SignedXml;
use ZipArchive;

final class ArchiveBuilder
{
    public function __construct(private ZipInspector $inspector)
    {
    }

    public function pack(DocumentId|SummaryId $documentId, SignedXml $xml): DocumentArchive
    {
        if ((string) $documentId !== (string) $xml->documentId()) {
            throw new CpeException('La identidad del XML firmado no coincide con el DocumentId.');
        }

        $xmlName = $documentId->filenameStem() . '.xml';
        $zipName = $documentId->filenameStem() . '.zip';
        $tmp = tempnam(sys_get_temp_dir(), 'o9p');
        if ($tmp === false) {
            throw new CpeException('No se pudo crear un temporal para empaquetar el ZIP.');
        }

        try {
            $zip = new ZipArchive();
            if ($zip->open($tmp, ZipArchive::OVERWRITE) !== true) {
                throw new CpeException('No se pudo crear el ZIP.');
            }
            $zip->addFromString($xmlName, $xml->bytes());
            $zip->close();

            $bytes = file_get_contents($tmp);
            if ($bytes === false) {
                throw new CpeException('No se pudo leer el ZIP generado.');
            }

            $this->inspector->inspect($bytes, $xmlName);

            return new DocumentArchive(
                $documentId,
                $zipName,
                $xmlName,
                $bytes,
                $xml->sha256Hex(),
                $xml->profileSource(),
            );
        } finally {
            @unlink($tmp);
        }
    }
}
