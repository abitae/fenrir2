<?php

declare(strict_types=1);

namespace Open9\Cpe\Sire;

use Open9\Cpe\Core\Exception\CpeException;

final class ExternalTusUploadGateway implements SireUploadGateway
{
    /** @param (\Closure(string, array<string, string>): string)|null $client */
    public function __construct(private ?\Closure $client = null)
    {
    }

    public function upload(string $filePath, array $metadata, MutationConsent $consent): string
    {
        if (!$consent->approved()) {
            throw new CpeException('La carga TUS requiere consentimiento explícito.');
        }

        if ($this->client === null || !is_file($filePath) || !is_readable($filePath)) {
            throw new CpeException('Se requiere cliente TUS externo y archivo legible.');
        }
        try {
            $result = ($this->client)($filePath, $metadata);
        } catch (\Throwable) {
            throw new CpeException('Carga externa incierta. Consultar el estado antes de continuar.');
        }
        if (trim($result) === '') {
            throw new CpeException('El cliente TUS externo no devolvió referencia.');
        }
        return $result;
    }
}
