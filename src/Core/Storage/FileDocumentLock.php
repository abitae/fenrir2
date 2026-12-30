<?php

declare(strict_types=1);

namespace Open9\Cpe\Core\Storage;

use Open9\Cpe\Core\Contracts\DocumentLock;
use Open9\Cpe\Core\Exception\CpeException;
use Open9\Cpe\Core\ValueObject\DocumentId;

final class FileDocumentLock implements DocumentLock
{
    /** @var array<string, resource> */
    private array $handles = [];

    public function __construct(private string $directory)
    {
        if (!is_dir($directory)) {
            throw new CpeException('Se requiere un directorio privado compartido entre trabajadores.');
        }
    }

    public function acquire(DocumentId $id): bool
    {
        if (isset($this->handles[(string) $id])) {
            return false;
        }
        $handle = fopen($this->directory . DIRECTORY_SEPARATOR . $id . '.lock', 'c+');
        if (!$handle) {
            throw new CpeException('No se pudo abrir el bloqueo de documento.');
        }
        if (!flock($handle, LOCK_EX | LOCK_NB)) {
            fclose($handle);
            return false;
        }
        $this->handles[(string) $id] = $handle;
        return true;
    }

    public function release(DocumentId $id): void
    {
        if (isset($this->handles[(string) $id])) {
            fclose($this->handles[(string) $id]);
            unset($this->handles[(string) $id]);
        }
    }
}
