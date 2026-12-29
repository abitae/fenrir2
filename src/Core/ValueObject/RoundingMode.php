<?php

declare(strict_types=1);

namespace Open9\Cpe\Core\ValueObject;

/**
 * Modos de redondeo explícitos. Las reglas tributarias por campo
 * se definirán en Sprint 6; aquí no se aplica redondeo implícito.
 */
enum RoundingMode
{
    case HalfUp;
    case Down;
    case Up;
}
