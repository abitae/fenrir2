<?php

declare(strict_types=1);

namespace Open9\Cpe\Core\Exception;

use Throwable;

final class SubmissionException extends CpeException
{
    public function __construct(
        string $message,
        private readonly bool $requiresReconciliation,
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, 0, $previous);
    }

    public function requiresReconciliation(): bool
    {
        return $this->requiresReconciliation;
    }
}
