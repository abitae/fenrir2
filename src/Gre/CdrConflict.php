<?php

declare(strict_types=1);

namespace Open9\Cpe\Gre;

use Open9\Cpe\Core\Exception\CpeException;

/** El archivo se conserva separado de las CDR válidas y nunca se incluye en el mensaje. */
final class CdrConflict extends CpeException
{
    public function __construct(public readonly string $responseCode, private readonly string $zip)
    {
        parent::__construct('CDR inválida, ajena o contradictoria. Conciliar el ticket.');
    }

    public function quarantinedZip(): string
    {
        return $this->zip;
    }
}
