<?php

declare(strict_types=1);

namespace Open9\Cpe\Core\ValueObject;

use Stringable;

/**
 * Identidad inequívoca: RUC emisor, tipo, serie y correlativo.
 */
final readonly class DocumentId implements Stringable
{
    private function __construct(
        private Ruc $issuerRuc,
        private DocumentType $type,
        private Series $series,
        private Correlative $correlative,
    ) {
    }

    public static function fromParts(
        Ruc|string $issuerRuc,
        DocumentType|string $type,
        Series|string $series,
        Correlative|int|string $correlative,
    ): self {
        $ruc = $issuerRuc instanceof Ruc ? $issuerRuc : Ruc::fromString($issuerRuc);
        $documentType = $type instanceof DocumentType ? $type : DocumentType::fromCode($type);
        $resolvedSeries = $series instanceof Series ? $series : Series::fromString($series);
        $resolvedCorrelative = match (true) {
            $correlative instanceof Correlative => $correlative,
            is_int($correlative) => Correlative::fromInt($correlative),
            default => Correlative::fromString($correlative),
        };

        $resolvedSeries->assertCompatibleWith($documentType);

        return new self($ruc, $documentType, $resolvedSeries, $resolvedCorrelative);
    }

    public function issuerRuc(): Ruc
    {
        return $this->issuerRuc;
    }

    public function type(): DocumentType
    {
        return $this->type;
    }

    public function series(): Series
    {
        return $this->series;
    }

    public function correlative(): Correlative
    {
        return $this->correlative;
    }

    public function seriesAndNumber(): string
    {
        return $this->series->value() . '-' . $this->correlative->toCanonicalString();
    }

    public function filenameStem(): string
    {
        return sprintf(
            '%s-%s-%s-%s',
            $this->issuerRuc->value(),
            $this->type->code(),
            $this->series->value(),
            $this->correlative->toCanonicalString()
        );
    }

    public function equals(self $other): bool
    {
        return $this->issuerRuc->equals($other->issuerRuc)
            && $this->type->equals($other->type)
            && $this->series->equals($other->series)
            && $this->correlative->equals($other->correlative);
    }

    public function __toString(): string
    {
        return $this->filenameStem();
    }
}
