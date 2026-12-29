<?php

declare(strict_types=1);

namespace Open9\Cpe\Core\ValueObject;

use Open9\Cpe\Core\Exception\InvalidValue;
use Stringable;

/**
 * Catálogo N.° 01 (SUN-10). GRE 09 y GRE 31 son tipos distintos.
 */
final readonly class DocumentType implements Stringable
{
    /** @var list<string> */
    private const CODES = ['01', '03', '04', '07', '08', '09', '20', '31', '40'];

    private function __construct(private string $code)
    {
    }

    public static function fromCode(string $code): self
    {
        if (!in_array($code, self::CODES, true)) {
            throw InvalidValue::because(
                sprintf(
                    'El tipo de documento "%s" no está en el subconjunto del catálogo 01 habilitado en Sprint 1.',
                    $code
                )
            );
        }

        return new self($code);
    }

    public static function invoice(): self
    {
        return new self('01');
    }

    public static function receipt(): self
    {
        return new self('03');
    }

    public static function senderGuide(): self
    {
        return new self('09');
    }

    public static function carrierGuide(): self
    {
        return new self('31');
    }

    public function code(): string
    {
        return $this->code;
    }

    public function label(): string
    {
        return match ($this->code) {
            '01' => 'Factura',
            '03' => 'Boleta de venta',
            '04' => 'Liquidación de compra',
            '07' => 'Nota de crédito',
            '08' => 'Nota de débito',
            '09' => 'Guía de remisión remitente',
            '20' => 'Comprobante de retención',
            '31' => 'Guía de remisión transportista',
            '40' => 'Comprobante de percepción',
            default => throw InvalidValue::because('Tipo de documento interno inconsistente.'),
        };
    }

    public function isSenderGuide(): bool
    {
        return $this->code === '09';
    }

    public function isCarrierGuide(): bool
    {
        return $this->code === '31';
    }

    public function equals(self $other): bool
    {
        return $this->code === $other->code;
    }

    public function __toString(): string
    {
        return $this->code;
    }
}
