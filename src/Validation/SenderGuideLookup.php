<?php

declare(strict_types=1);

namespace Open9\Cpe\Validation;

use Open9\Cpe\Document\Gre\RelatedDocument;
use Open9\Cpe\Document\Gre\SenderGuide;

/** Lectura local del ERP por tipo, emisor y número. */
interface SenderGuideLookup
{
    public function find(RelatedDocument $reference): ?SenderGuide;
}
