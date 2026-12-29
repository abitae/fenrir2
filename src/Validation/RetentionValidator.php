<?php

declare(strict_types=1);

namespace Open9\Cpe\Validation;

use Open9\Cpe\Core\Result\IssueSeverity;
use Open9\Cpe\Core\Result\ValidationIssue;
use Open9\Cpe\Core\Result\ValidationReport;
use Open9\Cpe\Core\ValueObject\Decimal;
use Open9\Cpe\Document\Withholding\Retention;

final class RetentionValidator
{
    public function validate(Retention $retention): ValidationReport
    {
        $issues = [];
        $retained = Decimal::zero(2);
        $paid = Decimal::zero(2);
        foreach ($retention->lines() as $index => $line) {
            $retained = $retained->add($line->withheldOrPerceived());
            $paid = $paid->add($line->netAmount());
            $expectedNet = $line->settlementAmount()->subtract($line->withheldOrPerceived());
            if (!$expectedNet->equals($line->netAmount())) {
                $issues[] = new ValidationIssue(
                    IssueSeverity::Error,
                    'CRE-NET',
                    'El neto de la línea debe ser pago sin retención menos importe retenido.',
                    'lines.' . $index,
                    'SUN-03',
                );
            }
        }

        if (!$retained->equals($retention->totalRetained())) {
            $issues[] = new ValidationIssue(
                IssueSeverity::Error,
                'CRE-TOTAL',
                'El importe total retenido no reconcilia con las líneas.',
                'TotalInvoiceAmount',
                'SUN-03',
            );
        }
        if (!$paid->equals($retention->totalPaid())) {
            $issues[] = new ValidationIssue(
                IssueSeverity::Error,
                'CRE-PAID',
                'El importe total pagado no reconcilia con los netos de línea.',
                'SUNATTotalPaid',
                'SUN-03',
            );
        }

        return new ValidationReport($issues);
    }
}
