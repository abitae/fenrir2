<?php

declare(strict_types=1);

namespace Open9\Cpe\Validation;

use Open9\Cpe\Core\Result\IssueSeverity;
use Open9\Cpe\Core\Result\ValidationIssue;
use Open9\Cpe\Core\Result\ValidationReport;
use Open9\Cpe\Xml\Parser\SafeXml;
use Open9\Cpe\Xml\UnsignedXml;
use Open9\Cpe\Xml\SignedXml;

/**
 * Validación XSD. Si el esquema oficial no está en disco, el requisito queda BLOQUEADO.
 */
final class XmlSchemaValidator
{
    public function __construct(
        private SafeXml $safeXml,
        private string $schemaDirectory,
    ) {
    }

    public function validate(UnsignedXml|SignedXml $xml, string $schemaFileName): ValidationReport
    {
        $schemaPath = rtrim($this->schemaDirectory, '/') . '/' . $schemaFileName;
        $issues = [];

        try {
            $this->safeXml->load($xml->bytes());
        } catch (\Throwable $exception) {
            $issues[] = new ValidationIssue(
                IssueSeverity::Error,
                'XML-WELLFORMED',
                $exception->getMessage(),
                '/',
                'SafeXml',
            );

            return new ValidationReport($issues);
        }

        if (!is_file($schemaPath)) {
            $issues[] = new ValidationIssue(
                IssueSeverity::Error,
                'XML-02',
                'Validación XSD bloqueada: no hay esquema oficial local (' . $schemaFileName . ').',
                $schemaPath,
                'SUN-12/SUN-05',
            );

            return new ValidationReport($issues);
        }

        $document = $this->safeXml->load($xml->bytes());
        $previous = libxml_use_internal_errors(true);
        $valid = $document->schemaValidate($schemaPath);
        $errors = libxml_get_errors();
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        if ($valid !== true) {
            foreach ($errors as $error) {
                $issues[] = new ValidationIssue(
                    IssueSeverity::Error,
                    'XSD',
                    trim($error->message),
                    'line ' . $error->line,
                    'XSD',
                );
            }
        }

        return new ValidationReport($issues);
    }
}
