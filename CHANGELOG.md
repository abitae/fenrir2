# Changelog

Todos los cambios relevantes de Open9 CPE se documentan en este archivo.

El formato sigue [Keep a Changelog](https://keepachangelog.com/) y el versionado previsto es SemVer. La librería aún no está publicada.

## [Unreleased]

### Added

- Sprint 0: base Composer `open9/cpe`, autoload PSR-4 `Open9\Cpe\`, PHPUnit, PHPStan, PSR-12 y CI offline.
- Clase mínima `Open9\Cpe\Version` y smoke tests de plataforma y manifiesto de fuentes.
- Manifiesto `resources/sources-manifest.json` con el estado real de las fuentes oficiales consultadas el 29/12/2026.
- Sprint 1: objetos de valor de identidad, RUC, series, correlativo, decimal, ubigeo, parte, dirección y reloj; contratos, errores y resultados tipados.
- Sprint 2: `CarrierGuide`, matriz `resources/rules/gre31-matrix.json`, XML UBL 2.1 sin firmar y validadores locales. XSD/XSL oficiales siguen bloqueados.
- Sprint 3: firma XMLDSig con `robrichards/xmlseclibs`, verificación, ZIP seguro y SHA-256. El perfil de algoritmos de laboratorio no declara conformidad SUNAT.
- Sprint 4: OAuth clientessol, gateway REST GRE, ticket, CDR y reconciliación ante timeout, todo contra mocks.
- Sprint 5: `SenderGuide` tipo 09 independiente, con motivo y modalidad de traslado.
- Sprint 6: motor tributario decimal; la tasa IGV se aporta por calendario, no se hardcodea.
- Sprint 7: factura/boleta UBL y SOAP mock con UsernameToken.
- Sprint 8: notas 07/08, resumen diario RC y comunicación de baja RA.
- Sprint 9: consulta integrada mock y HTML informativo. QR/PDF bloqueados.
- Sprint 10: contratos SIRE, TUS como integración externa y adaptador multiempresa sin dependencia Laravel en el núcleo.
- Reanudación según prompt maestro: ProfileId, Currency, redacción de secretos, precio con impuesto, descuento global, FormaPago/cuotas, saldo de notas, RC 700, dominio 20/40, XML RR, códigos SIRE 140000/080000 y WSDL otros CPE de SUN-06.

### Fixed

- RA usa `sac:DocumentSerialID`, `sac:DocumentNumberID` y `sac:VoidReasonDescription` según SUN-03.
- RC usa `sac:TotalAmount` y `cac:Status/cbc:ConditionCode`.

### Notes

- No hay release candidate de producción. Faltan XSD/XSL, OPEN-02, OPEN-03, OPEN-04 y piloto autorizado.
