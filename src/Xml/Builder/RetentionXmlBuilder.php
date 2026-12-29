<?php

declare(strict_types=1);

namespace Open9\Cpe\Xml\Builder;

use Open9\Cpe\Core\Exception\CpeException;
use Open9\Cpe\Document\Withholding\Retention;
use Open9\Cpe\Xml\UnsignedXml;

/**
 * El XSD/XSL CPE sigue bloqueado (SUN-04/SUN-05). SUN-03 no publica el URI de namespace
 * de Retention; no se serializa XML 20 hasta verificar el esquema oficial.
 */
final class RetentionXmlBuilder
{
    public function build(Retention $retention): UnsignedXml
    {
        unset($retention);
        throw new CpeException(
            'XML de retención 20 bloqueado: falta XSD/XSL oficial para confirmar namespaces y orden.'
        );
    }
}
