<?php

declare(strict_types=1);

namespace Open9\Cpe\Validation;

use Open9\Cpe\Core\Result\IssueSeverity;
use Open9\Cpe\Core\Result\ValidationIssue;
use Open9\Cpe\Core\Result\ValidationReport;
use Open9\Cpe\Core\ValueObject\Decimal;
use Open9\Cpe\Document\Withholding\Perception;

final class PerceptionValidator
{
    public function validate(Perception $perception): ValidationReport
    {
        $issues = [];
        $perceived = Decimal::zero(2);
        $cashed = Decimal::zero(2);
        foreach ($perception->lines() as $index => $line) {
            $perceived = $perceived->add($line->withheldOrPerceived());
            $cashed = $cashed->add($line->netAmount());
            $expectedNet = $line->settlementAmount()->add($line->withheldOrPerceived());
            if (!$expectedNet->equals($line->netAmount())) {
                $issues[] = new ValidationIssue(
                    IssueSeverity::Error,
                    'CPE40-NET',
                    'El neto de la línea debe ser cobro sin percepción más importe percibido.',
                    'lines.' . $index,
                    'SUN-03',
                );
            }
        }

        if (!$perceived->equals($perception->totalPerceived())) {
            $issues[] = new ValidationIssue(
                IssueSeverity::Error,
                'CPE40-TOTAL',
                'El importe total percibido no reconcilia con las líneas.',
                'TotalInvoiceAmount',
                'SUN-03',
            );
        }
        if (!$cashed->equals($perception->totalCashed())) {
            $issues[] = new ValidationIssue(
                IssueSeverity::Error,
                'CPE40-CASHED',
                'El importe total cobrado no reconcilia con los netos de línea.',
                'SUNATTotalCashed',
                'SUN-03',
            );
        }

        return new ValidationReport($issues);
    }
}
