<?php

declare(strict_types=1);

namespace Open9\Cpe\Core\Result;

enum IssueSeverity: string
{
    case Error = 'ERROR';
    case Observation = 'OBSERV';
    case Info = 'INFO';
}
