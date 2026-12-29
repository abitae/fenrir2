<?php

declare(strict_types=1);

namespace Open9\Cpe\Core\Result;

final readonly class ValidationIssue
{
    public function __construct(
        public IssueSeverity $severity,
        public string $code,
        public string $message,
        public string $path,
        public string $origin,
    ) {
    }
}
