<?php

declare(strict_types=1);

namespace Open9\Cpe\Xml\Builder;

use Open9\Cpe\Core\Exception\CpeException;
use Open9\Cpe\Document\Withholding\Perception;
use Open9\Cpe\Xml\UnsignedXml;

/**
 * El XSD/XSL CPE sigue bloqueado (SUN-04/SUN-05). SUN-03 no publica el URI de namespace
 * de Perception; no se serializa XML 40 hasta verificar el esquema oficial.
 */
final class PerceptionXmlBuilder
{
    public function build(Perception $perception): UnsignedXml
    {
        unset($perception);
        throw new CpeException(
            'XML de percepción 40 bloqueado: falta XSD/XSL oficial para confirmar namespaces y orden.'
        );
    }
}
