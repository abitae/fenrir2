<?php

declare(strict_types=1);

namespace Open9\Cpe\Sire;

/**
 * TUS se delega a un cliente externo. SUN-16/SUN-17 instruyen cliente Java.
 */
interface SireUploadGateway
{
    /**
     * @param array<string, string> $metadata
     */
    public function upload(string $filePath, array $metadata, MutationConsent $consent): string;
}
