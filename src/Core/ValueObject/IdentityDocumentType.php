<?php

declare(strict_types=1);

namespace Open9\Cpe\Core\ValueObject;

use Open9\Cpe\Core\Exception\InvalidValue;

/**
 * Catálogo N.° 06 (SUN-10).
 */
enum IdentityDocumentType: string
{
    case NoDomiciledWithoutRuc = '0';
    case Dni = '1';
    case ForeignerCard = '4';
    case Ruc = '6';
    case Passport = '7';
    case DiplomaticId = 'A';
    case ResidenceCountryId = 'B';
    case TinNaturalPerson = 'C';
    case InLegalPerson = 'D';
    case AndeanMigrationCard = 'E';
    case TemporaryStayPermit = 'F';
    case SafeConduct = 'G';
    case TemporaryStayCard = 'H';

    public static function fromCode(string $code): self
    {
        $type = self::tryFrom($code);
        if ($type === null) {
            throw InvalidValue::because(
                sprintf('El tipo de documento de identidad "%s" no pertenece al catálogo 06 verificado.', $code)
            );
        }

        return $type;
    }
}
