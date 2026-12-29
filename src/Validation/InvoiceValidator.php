<?php

declare(strict_types=1);

namespace Open9\Cpe\Validation;

use Open9\Cpe\Core\Result\IssueSeverity;
use Open9\Cpe\Core\Result\ValidationIssue;
use Open9\Cpe\Core\Result\ValidationReport;
use Open9\Cpe\Core\ValueObject\IdentityDocumentType;
use Open9\Cpe\Document\Sale\Invoice;
use Open9\Cpe\Tax\TaxCalculation;

final class InvoiceValidator
{
    public function validate(Invoice $invoice, TaxCalculation $expected): ValidationReport
    {
        $issues = [];
        if (!$invoice->calculation()->payableAmount()->equals($expected->payableAmount())) {
            $issues[] = new ValidationIssue(
                IssueSeverity::Error,
                'TAX-RECONCILE',
                'El payableAmount del documento no coincide con el cálculo tributario.',
                'LegalMonetaryTotal/PayableAmount',
                'SUN-03',
            );
        }

        if ($invoice->calculation()->lines() === []) {
            $issues[] = new ValidationIssue(
                IssueSeverity::Error,
                'CPE-LINES',
                'La factura o boleta requiere al menos una línea.',
                'InvoiceLine',
                'SUN-03',
            );
        }

        $type = $invoice->id()->type()->code();
        if ($type === '01' && $invoice->customer()->identity()->type() !== IdentityDocumentType::Ruc) {
            $issues[] = new ValidationIssue(
                IssueSeverity::Error,
                '01-CUSTOMER',
                'La factura del SEE contribuyente exige adquirente con RUC.',
                'AccountingCustomerParty',
                'SUN-03',
            );
        }

        if ($type === '03' && trim($invoice->customer()->identity()->number()) === '') {
            $issues[] = new ValidationIssue(
                IssueSeverity::Error,
                '03-CUSTOMER',
                'SUN-03 Boleta2_0 campo 16 exige tipo y número de documento del adquirente.',
                'AccountingCustomerParty',
                'SUN-03',
            );
        }

        $plan = $invoice->paymentPlan();
        if ($plan !== null && $plan->isCredit() && $plan->pendingAmount() !== null) {
            if ($plan->pendingAmount()->compare($invoice->calculation()->payableAmount()) > 0) {
                $issues[] = new ValidationIssue(
                    IssueSeverity::Error,
                    'PAY-PENDING',
                    'El pendiente de crédito supera el importe total de la venta.',
                    'PaymentTerms/Amount',
                    'SUN-03',
                );
            }
        }

        return new ValidationReport($issues);
    }
}
