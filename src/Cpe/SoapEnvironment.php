<?php

declare(strict_types=1);

namespace Open9\Cpe\Cpe;

enum SoapEnvironment: string
{
    case Beta = 'beta';
    case Production = 'production';

    public function billServiceWsdl(): string
    {
        return match ($this) {
            self::Beta => 'https://e-beta.sunat.gob.pe/ol-ti-itcpfegem-beta/billService?wsdl',
            self::Production => 'https://e-factura.sunat.gob.pe/ol-ti-itcpfegem/billService?wsdl',
        };
    }

    /**
     * SUN-06 mayo 2026. El canal de retención/percepción no se invoca en tests.
     */
    public function otherCpeWsdl(): string
    {
        return match ($this) {
            self::Beta => 'https://e-beta.sunat.gob.pe/ol-ti-itemision-otroscpe-gem-beta/billService?wsdl',
            self::Production => 'https://e-factura.sunat.gob.pe/ol-ti-itemision-otroscpe-gem/billService?wsdl',
        };
    }
}
