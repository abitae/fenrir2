<?php

declare(strict_types=1);

namespace Open9\Cpe\Core\Contracts;

use Open9\Cpe\Core\ValueObject\DocumentId;

interface DocumentLock
{
    public function acquire(DocumentId $id): bool;

    public function release(DocumentId $id): void;
}
