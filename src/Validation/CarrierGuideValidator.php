<?php

declare(strict_types=1);

namespace Open9\Cpe\Validation;

use Open9\Cpe\Core\Result\IssueSeverity;
use Open9\Cpe\Core\Result\ValidationIssue;
use Open9\Cpe\Core\Result\ValidationReport;
use Open9\Cpe\Document\Gre\CarrierGuide;
use Open9\Cpe\Document\Gre\RelatedDocument;

final class CarrierGuideValidator
{
    /** @var list<string> */
    private const RELATED_FOR_CARRIER = [
        '01', '03', '04', '09', '12', '31', '48', '50', '52',
        '65', '66', '67', '68', '69', '80', '82', '93', '94', '95',
    ];

    public function validate(CarrierGuide $guide): ValidationReport
    {
        $issues = [];

        if ($guide->shipment()->departure()->ubigeo() === null) {
            $issues[] = $this->error('G31-029', 'El ubigeo de partida es mandatorio.', 'departure.ubigeo');
        }

        if ($guide->shipment()->mainVehicle() === null) {
            $issues[] = $this->error(
                'G31-035',
                'La placa del vehículo principal es mandatoria.',
                'shipment.mainVehicle'
            );
        }

        if ($guide->shipment()->principalDriver() === null) {
            $issues[] = $this->error('G31-041', 'El conductor principal es mandatorio.', 'shipment.principalDriver');
        }

        if ($guide->shipment()->startDate() === null) {
            $issues[] = $this->error('G31-050', 'La fecha de inicio del traslado es mandatoria.', 'shipment.startDate');
        }

        if (
            $guide->sender()->legalName() === $guide->carrier()->legalName()
            && $guide->sender()->identity()->number() === $guide->carrier()->identity()->number()
        ) {
            $issues[] = new ValidationIssue(
                IssueSeverity::Observation,
                'G31-ROLES',
                'Remitente y transportista coinciden; SUN-10 los ubica en nodos distintos.',
                'sender',
                'SUN-10',
            );
        }

        $related09 = [];
        foreach ($guide->relatedDocuments() as $related) {
            if (!in_array($related->typeCode(), self::RELATED_FOR_CARRIER, true)) {
                $issues[] = $this->error(
                    'G31-013',
                    'El tipo de documento relacionado no aplica a GRE transportista.',
                    'relatedDocuments.' . $related->typeCode(),
                );
            }
            if ($related->typeCode() === '09') {
                $related09[] = $related;
            }
        }

        if (count($related09) > 1) {
            $issues = array_merge($issues, $this->assertCompatibleSenderGuides($related09, $guide));
        }

        if ($guide->items() === [] && $guide->relatedDocuments() === []) {
            $issues[] = $this->error(
                'G31-020',
                'Sin bienes, SUN-10 exige documento relacionado; la lista de ítems no puede omitirse sin referencia.',
                'items',
            );
        }

        return new ValidationReport($issues);
    }

    /**
     * @param list<RelatedDocument> $related09
     * @return list<ValidationIssue>
     */
    private function assertCompatibleSenderGuides(array $related09, CarrierGuide $guide): array
    {
        $issues = [];
        foreach ($related09 as $related) {
            if ($related->issuerRuc() === null) {
                $issues[] = $this->error(
                    'G31-015',
                    'Una GRE 09 relacionada requiere RUC emisor.',
                    'relatedDocuments.' . $related->number(),
                );
            }
        }

        if ($guide->sender()->ruc() === null) {
            $issues[] = $this->error(
                'CAR-007',
                'Varias GRE 09 relacionadas requieren remitente identificado con RUC para comprobar coherencia.',
                'sender',
            );
        }

        $issuers = [];
        foreach ($related09 as $related) {
            if ($related->issuerRuc() !== null) {
                $issuers[$related->issuerRuc()->value()] = true;
            }
        }
        if (count($issuers) > 1) {
            $issues[] = $this->error(
                'CAR-007',
                'Varias GRE 09 relacionadas deben compartir el mismo remitente emisor.',
                'relatedDocuments',
            );
        }

        return $issues;
    }

    private function error(string $code, string $message, string $path): ValidationIssue
    {
        return new ValidationIssue(IssueSeverity::Error, $code, $message, $path, 'SUN-10');
    }
}
