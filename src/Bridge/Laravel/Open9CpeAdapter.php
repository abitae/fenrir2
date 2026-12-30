<?php

declare(strict_types=1);

namespace Open9\Cpe\Bridge\Laravel;

use Open9\Cpe\Core\Storage\InMemoryDocumentLock;
use Open9\Cpe\Core\Storage\InMemorySubmissionStore;
use Open9\Cpe\Core\Storage\FileSubmissionStore;

/**
 * Adaptador de integración. No registra ServiceProvider de Laravel en el núcleo.
 * Un paquete Laravel futuro puede envolver esta clase.
 */
final class Open9CpeAdapter
{
    public function __construct(private CompanyContext $company)
    {
    }

    public function company(): CompanyContext
    {
        return $this->company;
    }

    public function submissionStore(): InMemorySubmissionStore
    {
        return new InMemorySubmissionStore();
    }

    public function documentLock(): InMemoryDocumentLock
    {
        return new InMemoryDocumentLock();
    }

    public function persistentSubmissionStore(string $directory): FileSubmissionStore
    {
        return new FileSubmissionStore($directory);
    }

    public static function laravelAvailable(): bool
    {
        return class_exists('Illuminate\\Support\\ServiceProvider');
    }
}
