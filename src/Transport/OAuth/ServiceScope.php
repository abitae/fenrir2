<?php

declare(strict_types=1);

namespace Open9\Cpe\Transport\OAuth;

enum ServiceScope: string
{
    case Gre = 'https://api-cpe.sunat.gob.pe';
    case Sire = 'https://api-sire.sunat.gob.pe';
    case IntegratedQuery = 'https://api.sunat.gob.pe';
}
