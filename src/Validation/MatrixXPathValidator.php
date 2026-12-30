<?php

declare(strict_types=1);

namespace Open9\Cpe\Validation;

use Open9\Cpe\Core\Result\IssueSeverity;
use Open9\Cpe\Core\Result\ValidationIssue;
use Open9\Cpe\Core\Result\ValidationReport;
use Open9\Cpe\Xml\NamespaceRegistry;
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
        $carrier = $matrix->document() === 'gre31';
        $sender = $matrix->document() === 'gre09';
        $dom = $this->safeXml->xpath($document);
        if (($sender || $carrier) && $document->documentElement?->namespaceURI !== NamespaceRegistry::DESPATCH_ADVICE) {
            return new ValidationReport([new ValidationIssue(
                IssueSeverity::Error,
                'G31-NS',
                'Namespace incorrecto.',
                'DespatchAdvice',
                $matrix->source(),
            )]);
        }

        if ($carrier && !$this->matchesCarrierLayout($dom)) {
            $issues[] = new ValidationIssue(
                IssueSeverity::Error,
                'G31-LAYOUT',
                'Orden o estructura incompatibles con el constructor GRE 31 local.',
                'DespatchAdvice',
                'CarrierGuideXmlBuilder',
            );
        }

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

            if ($carrier) {
                if (in_array((int) $n, [36, 37, 39, 40], true)) {
                    array_push($issues, ...$this->vehicleIssues($dom, $xpath, (int) $n));
                    continue;
                }
                if (!$this->checkCarrierField($dom, $xpath, (int) $n, $condition === 'M')) {
                    $issues[] = new ValidationIssue(
                        IssueSeverity::Error,
                        'MATRIX-' . $n,
                        'Valor, atributo o cardinalidad incorrectos en ' . $dato . '.',
                        $xpath,
                        $matrix->source(),
                    );
                }
                continue;
            }
            if ($sender && in_array((int) $n, [33, 34], true)) {
                $mode = $dom->evaluate('string(/*/cac:Shipment/cac:ShipmentStage/cbc:TransportModeCode)');
                if (($mode === '01' && $n === '34') || ($mode === '02' && $n === '33')) {
                    $condition = 'M';
                }
            }
            if ($condition !== 'M') {
                continue;
            }

            $query = $this->toXPath($xpath);
            $value = $this->safeXml->stringValue($document, $query);
            $valid = $value !== null;
            if ($sender) {
                $path = '/doc:' . ltrim($query, '/');
                $scheme = $dom->evaluate("string($path/@schemeID)");
                $valid = $valid && $dom->evaluate("count($path)") === 1.0 && match ((int) $n) {
                    1 => $value === '2.1',
                    2 => $value === '2.0',
                    6 => $value === '09',
                    8 => $scheme === '6',
                    15 => $scheme !== '',
                    21 => $value === 'SUNAT_Envio',
                    32 => in_array($value, ['01', '02'], true),
                    default => true,
                };
            }
            if (!$valid) {
                $issues[] = new ValidationIssue(
                    IssueSeverity::Error,
                    'MATRIX-' . $n,
                    'Campo ausente o inválido ' . $n . ' (' . $dato . ').',
                    $xpath,
                    $matrix->source(),
                );
            }
        }

        return new ValidationReport($issues);
    }

    /** Perfil de salida local. La conformidad UBL completa requiere el XSD oficial. */
    private function matchesCarrierLayout(\DOMXPath $dom): bool
    {
        $order = [
            'UBLExtensions', 'UBLVersionID', 'CustomizationID', 'ID', 'IssueDate', 'IssueTime',
            'DespatchAdviceTypeCode', 'Note', 'AdditionalDocumentReference', 'Signature',
            'DespatchSupplierParty', 'DeliveryCustomerParty', 'OriginatorCustomerParty', 'Shipment', 'DespatchLine',
        ];
        $children = $dom->query('/doc:DespatchAdvice/*');
        if (!$children) {
            return false;
        }
        $last = -1;
        foreach ($children as $child) {
            if (!$child instanceof \DOMElement) {
                return false;
            }
            $pos = array_search($child->localName, $order, true);
            if ($pos === false || $pos < $last || ($pos === $last && !in_array($pos, [8, 14], true))) {
                return false;
            }
            $expected = match (true) {
                $pos === 0 => NamespaceRegistry::EXT,
                $pos <= 7 => NamespaceRegistry::CBC,
                default => NamespaceRegistry::CAC,
            };
            if ($child->namespaceURI !== $expected) {
                return false;
            }
            $last = $pos;
        }

        $refs = '/*/cac:AdditionalDocumentReference';
        $lines = '/*/cac:DespatchLine';
        return $dom->evaluate("count($refs" . '[count(cbc:ID)!=1 or count(cbc:DocumentTypeCode)!=1])') === 0.0
            && $dom->evaluate("count($lines" . '[count(cbc:DeliveredQuantity)!=1 or count(cac:Item)!=1])') === 0.0;
    }

    /** @return list<ValidationIssue> */
    private function vehicleIssues(\DOMXPath $dom, string $path, int $n): array
    {
        $card = $n === 36 || $n === 39;
        $separator = $card ? '/cac:ApplicableTransportMeans' : '/cac:ShipmentDocumentReference';
        [$parent, $suffix] = explode($separator, $path, 2);
        $vehicles = $dom->query('/doc:' . ltrim($parent, '/'));
        $issues = [];
        if ($vehicles === false) {
            return $issues;
        }
        foreach ($vehicles as $vehicle) {
            if (!$vehicle instanceof \DOMElement) {
                continue;
            }
            $nodes = $dom->query('.' . $separator . $suffix, $vehicle);
            if ($nodes === false) {
                continue;
            }
            if ($card && $nodes->length === 0) {
                $issues[] = new ValidationIssue(
                    IssueSeverity::Observation,
                    '4399',
                    'Falta constancia o TUC.',
                    $path,
                    'SUN-10',
                );
            }
            if (!$card && $nodes->length > 1) {
                $issues[] = new ValidationIssue(
                    IssueSeverity::Error,
                    '3356',
                    'Autorización duplicada.',
                    $path,
                    'SUN-10',
                );
            }
            foreach ($nodes as $node) {
                if (!$node instanceof \DOMElement) {
                    continue;
                }
                $value = $node->textContent;
                if ($card && preg_match('/^(?!0+$)[A-Z0-9]{10,15}$/D', $value) !== 1) {
                    $issues[] = new ValidationIssue(
                        IssueSeverity::Error,
                        '3355',
                        'Formato de TUC incorrecto.',
                        $path,
                        'SUN-10',
                    );
                }
                if (!$card) {
                    if (trim($node->getAttribute('schemeID')) === '') {
                        $issues[] = new ValidationIssue(
                            IssueSeverity::Observation,
                            '4403',
                            'Falta entidad autorizadora.',
                            $path,
                            'SUN-10',
                        );
                    }
                    if (preg_match('/^[^\r\n\t]{3,50}$/uD', $value) !== 1 || trim($value) === '') {
                        $issues[] = new ValidationIssue(
                            IssueSeverity::Observation,
                            '4406',
                            'Revisar número de autorización.',
                            $path,
                            'SUN-10',
                        );
                    }
                }
            }
        }
        return $issues;
    }

    private function checkCarrierField(\DOMXPath $dom, string $path, int $n, bool $required): bool
    {
        if (!$required && !in_array($n, [13, 15, 22, 38], true)) {
            return true;
        }
        $parts = explode('@', $path, 2);
        $element = $parts[0];
        $attr = $parts[1] ?? null;
        $query = '/doc:' . ltrim($element, '/');
        $nodes = $dom->query($query);
        if ($nodes === false || ($required && $nodes->length === 0)) {
            return false;
        }
        if ($required && !in_array($n, [41, 42, 43, 44], true) && $nodes->length !== 1) {
            return false;
        }
        if ($n >= 41 && $n <= 44) {
            $driverPath = explode('/cac:DriverPerson', $query)[0] . '/cac:DriverPerson';
            $child = explode('/cac:DriverPerson/', $query)[1];
            if ($dom->evaluate("count($driverPath" . "[count($child)!=1])") > 0) {
                return false;
            }
        }
        if ($n === 41 && $dom->evaluate("count($query" . "[.='Principal'])") !== 1.0) {
            return false;
        }
        $licenses = [];
        foreach ($nodes as $node) {
            if (!$node instanceof \DOMElement || $node->childElementCount !== 0) {
                return false;
            }
            $value = trim($node->textContent);
            $scheme = $node->getAttribute('schemeID');
            if ($value === '' || ($attr !== null && trim($node->getAttribute($attr)) === '')) {
                return false;
            }
            if ($n === 44 && $dom->evaluate('string(../../cbc:JobTitle)', $node) === 'Secundario') {
                if (isset($licenses[$value])) {
                    return false;
                }
                $licenses[$value] = true;
            }
            $valid = match ($n) {
                1 => $value === '2.1',
                2 => $value === '2.0',
                6 => $value === '31',
                8, 15 => $scheme === '6',
                13 => $dom->evaluate('count(../cbc:DocumentTypeCode)', $node) === 1.0
                    && $dom->evaluate('normalize-space(../cbc:ID)', $node) !== '',
                35, 38 => preg_match('/^(?!0+$)[A-Z0-9]{6,8}$/D', $node->textContent) === 1,
                41 => in_array($value, ['Principal', 'Secundario'], true),
                42 => $scheme !== '6' && ($scheme !== '1' || preg_match('/^[0-9]{8}$/D', $value) === 1),
                44 => preg_match('/^(?!0+$)[A-Z0-9]{9,10}$/D', $node->textContent) === 1,
                49 => $value === 'SUNAT_Envio',
                52 => in_array($node->getAttribute('unitCode'), ['KGM', 'TNE'], true)
                    && preg_match('/^[0-9]{1,12}(?:\.[0-9]{1,3})?$/D', $value) === 1
                    && is_numeric($value) && bccomp($value, '0', 3) > 0,
                default => true,
            };
            if (!$valid) {
                return false;
            }
        }
        return true;
    }

    private function toXPath(string $xpath): string
    {
        $clean = explode('@', $xpath, 2)[0];

        return $clean;
    }
}
