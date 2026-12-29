<?php

declare(strict_types=1);

namespace Open9\Cpe\Core\Result;

final readonly class ValidationReport
{
    /**
     * @param list<ValidationIssue> $issues
     */
    public function __construct(private array $issues)
    {
    }

    public static function empty(): self
    {
        return new self([]);
    }

    /**
     * @return list<ValidationIssue>
     */
    public function issues(): array
    {
        return $this->issues;
    }

    public function isValid(): bool
    {
        foreach ($this->issues as $issue) {
            if ($issue->severity === IssueSeverity::Error) {
                return false;
            }
        }

        return true;
    }

    public function hasObservations(): bool
    {
        foreach ($this->issues as $issue) {
            if ($issue->severity === IssueSeverity::Observation) {
                return true;
            }
        }

        return false;
    }
}
