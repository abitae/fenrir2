<?php

declare(strict_types=1);

namespace Open9\Cpe\Document\Summary;

use DateTimeImmutable;
use Open9\Cpe\Core\Exception\InvalidValue;
use Open9\Cpe\Core\ValueObject\Ruc;
use Stringable;

final readonly class SummaryId implements Stringable
{
    private function __construct(
        private Ruc $issuerRuc,
        private string $kind,
        private DateTimeImmutable $issueDate,
        private int $sequence,
    ) {
    }

    public static function dailySummary(Ruc $ruc, DateTimeImmutable $issueDate, int $sequence): self
    {
        return self::create($ruc, 'RC', $issueDate, $sequence);
    }

    public static function voidedDocuments(Ruc $ruc, DateTimeImmutable $issueDate, int $sequence): self
    {
        return self::create($ruc, 'RA', $issueDate, $sequence);
    }

    public static function reversion(Ruc $ruc, DateTimeImmutable $issueDate, int $sequence): self
    {
        return self::create($ruc, 'RR', $issueDate, $sequence);
    }

    public function issuerRuc(): Ruc
    {
        return $this->issuerRuc;
    }

    public function kind(): string
    {
        return $this->kind;
    }

    public function issueDate(): DateTimeImmutable
    {
        return $this->issueDate;
    }

    public function sequence(): int
    {
        return $this->sequence;
    }

    public function identifier(): string
    {
        return sprintf('%s-%s-%d', $this->kind, $this->issueDate->format('Ymd'), $this->sequence);
    }

    public function filenameStem(): string
    {
        return $this->issuerRuc->value() . '-' . $this->identifier();
    }

    public function __toString(): string
    {
        return $this->filenameStem();
    }

    private static function create(Ruc $ruc, string $kind, DateTimeImmutable $issueDate, int $sequence): self
    {
        if ($sequence < 1 || $sequence > 99999) {
            throw InvalidValue::because('El correlativo de resumen/baja debe estar entre 1 y 99999.');
        }

        return new self($ruc, $kind, $issueDate, $sequence);
    }
}
