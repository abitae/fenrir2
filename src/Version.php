<?php

declare(strict_types=1);

namespace Open9\Cpe;

/**
 * Identidad mínima de la librería. No implica soporte de emisión SUNAT.
 */
final class Version
{
    public const STRING = '0.1.0-dev';

    public const PACKAGE = 'open9/cpe';

    public static function string(): string
    {
        return self::STRING;
    }

    public static function package(): string
    {
        return self::PACKAGE;
    }
}
