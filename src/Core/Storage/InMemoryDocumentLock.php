<?php

declare(strict_types=1);

namespace Open9\Cpe\Core\Storage;

use Open9\Cpe\Core\Contracts\DocumentLock;
use Open9\Cpe\Core\ValueObject\DocumentId;

final class InMemoryDocumentLock implements DocumentLock
{
    /** @var array<string, true> */
    private array $held = [];

    public function acquire(DocumentId $id): bool
    {
        $key = (string) $id;
        if (isset($this->held[$key])) {
            return false;
        }

        $this->held[$key] = true;

        return true;
    }

    public function release(DocumentId $id): void
    {
        unset($this->held[(string) $id]);
    }
}
