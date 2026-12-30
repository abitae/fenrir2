<?php

declare(strict_types=1);

namespace Open9\Cpe\Validation;

use Open9\Cpe\Core\Exception\CpeException;
use Open9\Cpe\Core\Result\IssueSeverity;
use Open9\Cpe\Core\Result\ValidationIssue;
use Open9\Cpe\Core\Result\ValidationReport;
use Open9\Cpe\Document\Gre\CarrierGuide;
use Open9\Cpe\Document\Gre\RelatedDocument;
use Open9\Cpe\Document\Gre\TransportLocation;

final class CarrierGuideValidator
{
    /** @var list<string> */
    private const RELATED_FOR_CARRIER = [
        '01', '03', '04', '09', '12', '31', '48', '50', '52',
        '65', '66', '67', '68', '69', '80', '82', '93', '94', '95',
    ];

    public function __construct(private ?SenderGuideLookup $lookup = null)
    {
    }

    public function assertReady(CarrierGuide $guide): void
    {
        foreach ($this->validate($guide)->issues() as $issue) {
            if ($issue->severity === IssueSeverity::Error) {
                throw new CpeException($issue->origin . ' ' . $issue->path . ' ' . $issue->message);
            }
        }
    }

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
            $type = $related->typeCode();
            if (
                in_array($type, ['01', '03', '04', '12', '48', '09', '31'], true)
                && $related->issuerRuc() === null
            ) {
                $issues[] = $this->error('G31-015', 'Falta RUC emisor.', 'relatedDocuments.' . $related->number());
            }
            if (
                in_array($type, ['09', '31'], true) && !ctype_digit($related->number()[0])
                && $related->issuerRuc()?->value() !== ($type === '09' ? $guide->sender() : $guide->carrier())
                    ->ruc()?->value()
            ) {
                $issues[] = $this->error('G31-015', 'Emisor incompatible.', 'relatedDocuments.' . $related->number());
            }
            if ($type === '09') {
                $related09[] = $related;
            }
        }

        if (count($related09) > 1 || $this->lookup !== null) {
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
        $seen = [];
        foreach ($related09 as $related) {
            $number = $related->number();
            $source = $this->lookup?->find($related);
            $problems = [];
            if (isset($seen[$number])) {
                $problems[] = 'referencia duplicada';
            }
            $seen[$number] = true;
            if ($source === null) {
                $problems[] = 'datos pendientes en el ERP';
            } else {
                if (
                    $source->id()->seriesAndNumber() !== $number
                    || $source->id()->issuerRuc()->value() !== $related->issuerRuc()?->value()
                    || $source->sender()->ruc()?->value() !== $guide->sender()->ruc()?->value()
                    || $guide->sender()->ruc() === null
                ) {
                    $problems[] = 'identidad o remitente';
                }
                $recipient = $source->recipient()->identity();
                if (
                    $recipient->type() !== $guide->recipient()->identity()->type()
                    || $recipient->number() !== $guide->recipient()->identity()->number()
                ) {
                    $problems[] = 'destinatario';
                }
                if (!$this->sameLocation($source->shipment()->departure(), $guide->shipment()->departure())) {
                    $problems[] = 'partida';
                }
                if (!$this->sameLocation($source->shipment()->arrival(), $guide->shipment()->arrival())) {
                    $problems[] = 'llegada';
                }
            }
            foreach ($problems as $problem) {
                $issues[] = new ValidationIssue(
                    IssueSeverity::Error,
                    'CAR-007',
                    'No se puede comprobar la GRE 09 por ' . $problem . '.',
                    'relatedDocuments.' . $number,
                    'https://cpe.sunat.gob.pe/node/114',
                );
            }
        }
        return $issues;
    }

    private function sameLocation(TransportLocation $a, TransportLocation $b): bool
    {
        return $a->ubigeo() !== null && $a->ubigeo()->value() === $b->ubigeo()?->value()
            && trim($a->line() ?? '') !== '' && $a->line() === $b->line()
            && $a->establishmentCode() === $b->establishmentCode()
            && $a->associatedRuc()?->value() === $b->associatedRuc()?->value()
            && $a->geoPoint()?->latitude()->value() === $b->geoPoint()?->latitude()->value()
            && $a->geoPoint()?->longitude()->value() === $b->geoPoint()?->longitude()->value();
    }

    private function error(string $code, string $message, string $path): ValidationIssue
    {
        return new ValidationIssue(IssueSeverity::Error, $code, $message, $path, 'SUN-10');
    }
}
