<?php

declare(strict_types=1);

namespace Open9\Cpe\Core\Result;

final readonly class Failure
{
    public function __construct(
        public ProcessingStage $stage,
        public string $code,
        public string $message,
    ) {
    }
}
