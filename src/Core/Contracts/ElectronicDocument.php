<?php

declare(strict_types=1);

namespace Open9\Cpe\Core\Contracts;

use DateTimeImmutable;
use Open9\Cpe\Core\ValueObject\DocumentId;
use Open9\Cpe\Document\Common\Party;

/**
 * Contrato mínimo de documento. Sin referencias a transporte, firma ni XML.
 */
interface ElectronicDocument
{
    public function id(): DocumentId;

    public function issueAt(): DateTimeImmutable;

    public function issuer(): Party;
}
