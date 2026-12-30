<?php

declare(strict_types=1);

namespace Open9\Cpe\Sire;

use Open9\Cpe\Core\Exception\CpeException;
use Open9\Cpe\Core\ValueObject\Currency;
use Open9\Cpe\Core\ValueObject\Decimal;
use Open9\Cpe\Core\ValueObject\DocumentId;

/**
 * Filas normalizadas por el ERP. No asume posiciones ni separadores del archivo SUNAT.
 * @phpstan-type Entry array{book: BookCode, period: string, id: DocumentId, currency: Currency, total: Decimal}
 */
final class ProposalReconciler
{
    /**
     * @param iterable<Entry> $local
     * @param iterable<Entry> $proposal
     * @return array{localOnly: list<string>, proposalOnly: list<string>, different: list<string>, matched: int}
     */
    public function compare(BookCode $book, string $period, iterable $local, iterable $proposal): array
    {
        $left = $this->index($book, $period, $local);
        $right = $this->index($book, $period, $proposal);
        $different = [];
        $matched = 0;
        foreach (array_intersect_key($left, $right) as $key => $row) {
            $other = $right[$key];
            if (!$row['currency']->equals($other['currency']) || !$row['total']->equals($other['total'])) {
                $different[] = $key;
            } else {
                ++$matched;
            }
        }
        return [
            'localOnly' => array_keys(array_diff_key($left, $right)),
            'proposalOnly' => array_keys(array_diff_key($right, $left)),
            'different' => $different,
            'matched' => $matched,
        ];
    }

    /**
     * @param iterable<Entry> $rows
     * @return array<string, Entry>
     */
    private function index(BookCode $book, string $period, iterable $rows): array
    {
        $entries = [];
        foreach ($rows as $row) {
            $key = (string) $row['id'];
            if ($row['book'] !== $book || $row['period'] !== $period || isset($entries[$key])) {
                throw new CpeException('Registro duplicado o de otro libro o período.');
            }
            $entries[$key] = $row;
        }
        return $entries;
    }
}
