<?php

declare(strict_types=1);

namespace Open9\Cpe\Core\Result;

enum ProcessingStage: string
{
    case Identity = 'IDENTITY';
    case Validation = 'VALIDATION';
    case Xml = 'XML';
    case Signature = 'SIGNATURE';
    case Archive = 'ARCHIVE';
    case Transport = 'TRANSPORT';
    case Cdr = 'CDR';
}
