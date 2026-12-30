<?php

declare(strict_types=1);

namespace Open9\Cpe\Validation;

use Open9\Cpe\Core\Result\IssueSeverity;
use Open9\Cpe\Core\Exception\CpeException;
use Open9\Cpe\Core\Result\ValidationIssue;
use Open9\Cpe\Core\Result\ValidationReport;
use Open9\Cpe\Document\Gre\SenderGuide;

final class SenderGuideValidator
{
    /** @var list<string> */
    private const HANDLING_CODES = [
        '01', '02', '03', '04', '05', '06', '07', '08', '09', '13', '14', '17', '18', '19',
    ];

    /** @var list<string> */
    private const TRANSPORT_MODES = ['01', '02'];

    /** @var list<string> */
    private const RELATED_FOR_SENDER = [
        '01', '03', '04', '09', '12', '48', '49', '50', '52', '71',
        '72', '73', '74', '75', '76', '77', '78', '80', '81', '91', '92',
    ];

    public function assertReady(SenderGuide $guide): void
    {
        foreach ($this->validate($guide)->issues() as $issue) {
            if ($issue->severity === IssueSeverity::Error) {
                throw new CpeException($issue->origin . ' ' . $issue->path . ' ' . $issue->message);
            }
        }
    }

    public function validate(SenderGuide $guide): ValidationReport
    {
        $issues = [];
        $shipment = $guide->shipment();

        if ($shipment->handlingCode() === null || !in_array($shipment->handlingCode(), self::HANDLING_CODES, true)) {
            $issues[] = $this->error(
                'G09-022',
                'El motivo de traslado es mandatorio y debe existir en el catálogo 20.',
                'handlingCode'
            );
        }

        if (
            $shipment->transportModeCode() === null
            || !in_array($shipment->transportModeCode(), self::TRANSPORT_MODES, true)
        ) {
            $issues[] = $this->error(
                'G09-032',
                'La modalidad de traslado es mandatoria y debe existir en el catálogo 18.',
                'transportModeCode'
            );
        }

        if ($shipment->departure()->ubigeo() === null) {
            $issues[] = $this->error('G09-060', 'El ubigeo de partida es mandatorio.', 'departure.ubigeo');
        }

        if ($shipment->departure()->line() === null || trim($shipment->departure()->line()) === '') {
            $issues[] = $this->error('G09-061', 'La dirección de partida es mandatoria en GRE 09.', 'departure.line');
        }

        if ($shipment->transportModeCode() === '01') {
            if ($shipment->carrier() === null || $shipment->carrier()->ruc() === null) {
                $issues[] = $this->error('G09-042', 'El transporte público requiere RUC del transportista.', 'carrier');
            }
            if ($shipment->carrierDeliveryDate() === null) {
                $issues[] = $this->error(
                    'G09-034',
                    'El transporte público requiere fecha de entrega al transportista.',
                    'carrierDeliveryDate'
                );
            }
        }

        if ($shipment->transportModeCode() === '02') {
            if ($shipment->mainVehicle() === null) {
                $issues[] = $this->error(
                    'G09-046',
                    'El transporte privado requiere placa del vehículo.',
                    'mainVehicle'
                );
            }
            if ($shipment->principalDriver() === null) {
                $issues[] = $this->error(
                    'G09-052',
                    'El transporte privado requiere conductor principal.',
                    'principalDriver'
                );
            }
            if ($shipment->startDate() === null) {
                $issues[] = $this->error(
                    'G09-033',
                    'El transporte privado requiere fecha de inicio de traslado.',
                    'startDate'
                );
            }
        }

        foreach ($guide->relatedDocuments() as $related) {
            if (!in_array($related->typeCode(), self::RELATED_FOR_SENDER, true)) {
                $issues[] = $this->error(
                    'G09-012',
                    'El tipo de documento relacionado no aplica a GRE remitente.',
                    'relatedDocuments.' . $related->typeCode(),
                );
            }
        }

        return new ValidationReport($issues);
    }

    private function error(string $code, string $message, string $path): ValidationIssue
    {
        return new ValidationIssue(IssueSeverity::Error, $code, $message, $path, 'SUN-10');
    }
}
