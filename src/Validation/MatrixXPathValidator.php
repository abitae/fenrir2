<?php

declare(strict_types=1);

namespace Open9\Cpe\Validation;

use Open9\Cpe\Core\Result\IssueSeverity;
use Open9\Cpe\Core\Result\ValidationIssue;
use Open9\Cpe\Core\Result\ValidationReport;
use Open9\Cpe\Xml\Parser\SafeXml;

final class MatrixXPathValidator
{
    public function __construct(private SafeXml $safeXml)
    {
    }

    public function validate(string $xml, RuleMatrix $matrix, bool $requireSignature): ValidationReport
    {
        $document = $this->safeXml->load($xml);
        $issues = [];

        foreach ($matrix->fields() as $field) {
            $condition = is_string($field['condicion'] ?? null) ? $field['condicion'] : '';
            $xpath = is_string($field['xpath'] ?? null) ? $field['xpath'] : '';
            $n = isset($field['n']) ? (string) $field['n'] : '?';
            $dato = is_string($field['dato'] ?? null) ? $field['dato'] : '';

            if ($xpath === '') {
                if ($requireSignature && str_contains(mb_strtolower($dato), 'firma')) {
                    $signature = $this->safeXml->stringValue(
                        $document,
                        '//ds:Signature'
                    );
                    $cacSignature = $this->safeXml->stringValue($document, '//cac:Signature/cbc:ID');
                    if ($signature === null || $cacSignature === null) {
                        $issues[] = new ValidationIssue(
                            IssueSeverity::Error,
                            'SIGN-MISSING',
                            'Falta la firma digital exigida por el campo ' . $n,
                            'ds:Signature',
                            $matrix->source(),
                        );
                    }
                }
                continue;
            }

            if ($condition !== 'M') {
                continue;
            }

            $query = $this->toXPath($xpath);
            $value = $this->safeXml->stringValue($document, $query);
            if ($value === null) {
                $issues[] = new ValidationIssue(
                    IssueSeverity::Error,
                    'MATRIX-' . $n,
                    'Falta el campo mandatorio ' . $n . ' (' . $dato . ').',
                    $xpath,
                    $matrix->source(),
                );
            }
        }

        return new ValidationReport($issues);
    }

    private function toXPath(string $xpath): string
    {
        $clean = explode('@', $xpath, 2)[0];

        return $clean;
    }
}
