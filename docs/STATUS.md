# Estado del proyecto Open9 CPE

**Fecha:** 29/12/2026  
**Especificación:** `OPEN9-CPE-PROMPT-MAESTRO-CURSOR.md`  
**Fase actual:** 11 — release candidato local, no producción  
**Versión:** 0.1.0-dev  
**Siguiente acción:** el propietario debe aportar ZIP XSD/XSL oficiales, confirmar OPEN-02/OPEN-03/OPEN-04 y autorizar cualquier piloto.

La librería se reanudó desde el código existente. No se declara homologación SUNAT ni soporte de producción.

## Fases

| Fase | Estado | Evidencia / límite |
|---|---|---|
| 0 | IMPLEMENTED_OFFLINE | Composer, CI, manifiesto. XSD/XSL siguen 403. |
| 1 | IMPLEMENTED_OFFLINE | Identidad, decimal, ProfileId, Currency, workflow/fiscal separados. |
| 2 | IMPLEMENTED_OFFLINE | CarrierGuide, matriz SUN-10, XML y validadores. XSD GRE bloqueado. |
| 3 | IMPLEMENTED_OFFLINE | Firma de laboratorio TEST_ONLY, ZIP seguro. OPEN-03 abierto. |
| 4 | IMPLEMENTED_OFFLINE | REST/OAuth mock, 98/0/99, timeout, CDR ajeno, lock y reanudación. |
| 5 | IMPLEMENTED_OFFLINE | SenderGuide 09 independiente. Eventos/baja GRE sin canal confirmado. |
| 6 | IMPLEMENTED_OFFLINE | Motor decimal, mixto, precio incluido, descuento global. Tasa por calendario. |
| 7 | IMPLEMENTED_OFFLINE | Factura/boleta, FormaPago/crédito/cuotas, SOAP mock. |
| 8A | IMPLEMENTED_OFFLINE | NC/ND y saldo acumulado local. |
| 8B | IMPLEMENTED_OFFLINE | RC/RA con XPath SUN-03; umbral 700 en RC. Plazos RS 048 no activados como constantes. |
| 8C | PARCIAL | Dominio 20/40 y XML RR. XML 20/40 BLOCKED sin namespace/XSD. |
| 9 | PARCIAL | Consulta integrada mock. QR/PDF BLOCKED: SUN-03 no trae perfil QR. |
| 10A | PARCIAL | SIRE RVIE/RCE códigos 140000/080000, TUS externo, mutación con consentimiento. |
| 10B | IMPLEMENTED_OFFLINE | Adaptador multiempresa sin Illuminate. |
| 11 | PARCIAL | Calidad local verde. No hay piloto ni publicación. |

## Requisitos

| ID | Estado | Nota |
|---|---|---|
| CORE-01/02/03 | IMPLEMENTED_OFFLINE | API inmutable, sin framework. |
| XML-01 | IMPLEMENTED_OFFLINE | Builders de perfiles con fuente. |
| XML-02 | BLOCKED | SUN-04/05/11/12 en 403. |
| GRE31-01/02 | IMPLEMENTED_OFFLINE | Matriz local; XSD ausente. |
| GRE31-03 | BLOCKED | OPEN-02, OPEN-04. |
| SIGN-01 | BLOCKED | Perfil de algoritmos no enumerado. |
| ZIP-01 | IMPLEMENTED_OFFLINE | Un XML, rutas, ratio, nombre. |
| GRE09-01 | IMPLEMENTED_OFFLINE | Modelo propio. |
| TAX-01 | IMPLEMENTED_OFFLINE | ISC/ICBPER/detracción avanzada siguen sin reglas de cálculo oficiales ingeridas. |
| CPE-01/02/03 | IMPLEMENTED_OFFLINE | XML y mocks. Canal real no verificado. |
| CPE-04 | PARCIAL | 20/40 dominio; XML bloqueado. RR XML local. |
| QUERY-01 | PARCIAL | Contrato 2018 por reconfirmar. |
| REPORT-01 | BLOCKED | QR/PDF sin especificación local. |
| SIRE-01/02 | PARCIAL | Sin cuentas reales ni TUS PHP. |
| LARAVEL-01 | IMPLEMENTED_OFFLINE | Núcleo independiente. |
| QUALITY-01 | IMPLEMENTED_OFFLINE | Suite offline. |

## Gates abiertos

- XSD/XSL GRE y CPE: colocar ZIP oficiales en `references/sunat/`.
- OPEN-02 hashZip, OPEN-03 XMLDSig, OPEN-04 ambiente GRE.
- XML 20/40: namespaces no publicados en SUN-03.
- QR: especificación de representación no disponible.
- Umbral 700 de boleta individual: SUN-03 Boleta2_0 campo 16 es M; el 700 aparece en RC.
- Licencia y Packagist: OPEN-09.
- Sin commits, producción ni Packagist.

## Calidad de esta ejecución

- `composer validate --strict`: válido
- `composer test`: 86 tests, 522 aserciones, PHP 8.3.38 / 8.4.29 / 8.5.14
- `composer analyse`: PHPStan nivel 8, sin errores
- `composer lint`: PSR-12, sin hallazgos
- `composer audit`: sin advisories
- Ejemplos: `20100000001-31-V001-1 | tipo 31 | XML sin firmar` y `20100000001-01-F001-1 | credito 118.00 | XML sin firmar`

## Qué debe aportar el usuario

1. ZIP oficiales XSL/XSD GRE y CPE.
2. Confirmación de `hashZip` y perfil XMLDSig.
3. Autorización explícita antes de BETA o producción.
4. Confirmación de licencia y nombre Packagist.
