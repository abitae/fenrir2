<?php

declare(strict_types=1);

namespace Open9\Cpe\Archive;

use Open9\Cpe\Core\Exception\CpeException;
use ZipArchive;

final class ZipInspector
{
    public const MAX_ZIP_BYTES = 1_048_576;

    public const MAX_ENTRIES = 5;

    public const MAX_UNCOMPRESSED_BYTES = 2_097_152;

    public const MAX_RATIO = 100;

    /**
     * @return list<string>
     */
    public function inspect(string $zipBytes, ?string $expectedXmlName = null): array
    {
        if (strlen($zipBytes) > self::MAX_ZIP_BYTES) {
            throw new CpeException('El ZIP supera el tamaño máximo permitido.');
        }

        $tmp = tempnam(sys_get_temp_dir(), 'o9z');
        if ($tmp === false) {
            throw new CpeException('No se pudo crear un temporal para inspeccionar el ZIP.');
        }

        try {
            if (file_put_contents($tmp, $zipBytes) === false) {
                throw new CpeException('No se pudo escribir el ZIP temporal.');
            }

            $zip = new ZipArchive();
            if ($zip->open($tmp) !== true) {
                throw new CpeException('El archivo no es un ZIP válido.');
            }

            if ($zip->numFiles < 1 || $zip->numFiles > self::MAX_ENTRIES) {
                $zip->close();
                throw new CpeException('El ZIP tiene un número de entradas no permitido.');
            }

            $names = [];
            $uncompressed = 0;
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $stat = $zip->statIndex($i);
                if ($stat === false) {
                    $zip->close();
                    throw new CpeException('No se pudo leer una entrada del ZIP.');
                }

                $name = $stat['name'];
                if ($this->isUnsafePath($name)) {
                    $zip->close();
                    throw new CpeException('El ZIP contiene una ruta insegura.');
                }

                $uncompressed += $stat['size'];
                if ($stat['comp_size'] > 0 && ($stat['size'] / $stat['comp_size']) > self::MAX_RATIO) {
                    $zip->close();
                    throw new CpeException('El ZIP supera el ratio de compresión permitido.');
                }

                $names[] = $name;
            }

            $zip->close();

            if ($uncompressed > self::MAX_UNCOMPRESSED_BYTES) {
                throw new CpeException('El contenido descomprimido del ZIP supera el límite.');
            }

            if ($expectedXmlName !== null && $names !== [$expectedXmlName]) {
                throw new CpeException('El ZIP debe contener exactamente el XML esperado.');
            }

            $xmlCount = 0;
            foreach ($names as $name) {
                if (str_ends_with(strtolower($name), '.xml')) {
                    $xmlCount++;
                }
            }
            if ($xmlCount > 1) {
                throw new CpeException('El ZIP no puede contener más de un XML.');
            }

            return $names;
        } finally {
            @unlink($tmp);
        }
    }

    private function isUnsafePath(string $name): bool
    {
        return str_contains($name, '..')
            || str_starts_with($name, '/')
            || str_starts_with($name, '\\')
            || str_contains($name, ':');
    }
}
