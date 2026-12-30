<?php

declare(strict_types=1);

namespace Open9\Cpe\Validation;

use Open9\Cpe\Core\Result\IssueSeverity;
use Open9\Cpe\Core\Result\ValidationIssue;
use Open9\Cpe\Core\Result\ValidationReport;
use Open9\Cpe\Core\ValueObject\Decimal;
use Open9\Cpe\Document\Summary\DailySummary;

final class DailySummaryValidator
{
    /** SUN-03 Resumen Diario1_1 campo 10: adquirente obligatorio si importe total > 700. */
    private const CUSTOMER_THRESHOLD = '700';

    public function validate(DailySummary $summary): ValidationReport
    {
        $issues = [];
        $seen = [];
        $threshold = Decimal::fromString(self::CUSTOMER_THRESHOLD, 0);

        foreach ($summary->lines() as $index => $line) {
            $type = $line['type'];
            if (!in_array($type, ['03', '07', '08'], true)) {
                $issues[] = $this->error(
                    'RC-TYPE',
                    'El resumen diario solo admite tipos 03, 07 y 08.',
                    'lines.' . $index,
                );
            }

            $condition = $line['conditionCode'] ?? '1';
            if (!in_array($condition, ['1', '2', '3'], true)) {
                $issues[] = $this->error(
                    'RC-COND',
                    'El código de operación del ítem debe ser 1, 2 o 3 del catálogo 19.',
                    'lines.' . $index . '.conditionCode',
                );
            }

            $key = $type . '|' . $line['id'] . '|' . $condition;
            if (isset($seen[$key])) {
                $issues[] = $this->error('RC-DUP', 'La línea del resumen está duplicada.', 'lines.' . $index);
            }
            $seen[$key] = true;

            $total = Decimal::fromString($line['total'], 2);
            if ($total->isNegative()) {
                $issues[] = $this->error('RC-AMOUNT', 'El importe no puede ser negativo.', 'lines.' . $index);
            }
            if ($total->compare($threshold) > 0 && trim($line['customerDoc']) === '') {
                $issues[] = $this->error(
                    'RC-700',
                    'Si el importe total de la venta es mayor a 700, SUN-03 exige el adquirente.',
                    'lines.' . $index . '.customerDoc',
                );
            }
        }

        return new ValidationReport($issues);
    }

    private function error(string $code, string $message, string $path): ValidationIssue
    {
        return new ValidationIssue(IssueSeverity::Error, $code, $message, $path, 'SUN-03');
    }
}
