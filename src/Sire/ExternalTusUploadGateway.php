<?php

declare(strict_types=1);

namespace Open9\Cpe\Sire;

use Open9\Cpe\Core\Exception\CpeException;

final class ExternalTusUploadGateway implements SireUploadGateway
{
    public function upload(string $filePath, array $metadata, MutationConsent $consent): string
    {
        unset($filePath, $metadata);
        if (!$consent->approved()) {
            throw new CpeException('La carga TUS requiere consentimiento explícito.');
        }

        throw new CpeException(
            'TUS no se implementa en PHP: SUN-16/SUN-17 instruyen cliente Java. Use un adaptador externo.'
        );
    }
}
