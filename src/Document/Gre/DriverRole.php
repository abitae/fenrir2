<?php

declare(strict_types=1);

namespace Open9\Cpe\Document\Gre;

/**
 * Valores de cbc:JobTitle en SUN-10: Principal / Secundario.
 */
enum DriverRole: string
{
    case Principal = 'Principal';
    case Secondary = 'Secundario';
}
