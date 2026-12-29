<?php

declare(strict_types=1);

namespace Open9\Cpe\Archive;

/**
 * OPEN-02: SUN-14 exige SHA-256 del ZIP, pero el ejemplo oficial de hashZip
 * no coincide con hex ni Base64 de un digest. El llamador elige la codificación.
 */
enum HashEncoding: string
{
    case Hex = 'hex';
    case Base64 = 'base64';
}
