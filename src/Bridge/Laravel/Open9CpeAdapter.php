<?php

declare(strict_types=1);

namespace Open9\Cpe\Bridge\Laravel;

use Open9\Cpe\Core\Storage\InMemoryDocumentLock;
use Open9\Cpe\Core\Storage\InMemorySubmissionStore;
use Open9\Cpe\Core\Storage\FileSubmissionStore;
use Open9\Cpe\Core\Storage\FileDocumentLock;
use Open9\Cpe\Core\Exception\CpeException;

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

    public function privateDirectory(string $base, string $service): string
    {
        $environment = $this->company->environment();
        if (trim($environment) === '' || trim($service) === '' || trim($base) === '') {
            throw new CpeException('Empresa, ambiente, servicio y ruta de almacenamiento son obligatorios.');
        }
        $scope = [$this->company->storagePrefix(), $environment, $this->company->ruc()->value(), $service];
        $dir = $base . DIRECTORY_SEPARATOR . hash('sha256', json_encode($scope, JSON_THROW_ON_ERROR));
        if (!is_dir($dir) && !@mkdir($dir, 0700, true) && !is_dir($dir)) {
            throw new CpeException('No se pudo preparar el almacenamiento privado.');
        }
        return $dir;
    }

    public function scopedStore(string $base, string $service): FileSubmissionStore
    {
        return new FileSubmissionStore($this->privateDirectory($base, $service));
    }

    public function scopedLock(string $base, string $service): FileDocumentLock
    {
        return new FileDocumentLock($this->privateDirectory($base, $service));
    }

    public static function laravelAvailable(): bool
    {
        return class_exists('Illuminate\\Support\\ServiceProvider');
    }
}
