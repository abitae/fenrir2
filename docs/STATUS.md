# Estado del proyecto Open9 CPE

**Fecha:** 29/12/2026  
**Especificación:** `OPEN9-CPE-PROMPT-MAESTRO-CURSOR.md`  
**Fase actual:** 11 — release candidato local, no producción  
**Versión:** 0.1.0-dev  
**Siguiente acción** · Verificar los esquemas oficiales, las vigencias y el contrato de cada canal según el [plan de pendientes](10-PLAN-MEJORA-OPEN9.md). El dictamen local está en [11-RELEASE-CANDIDATE](11-RELEASE-CANDIDATE.md).

La librería se reanudó desde el código existente. No se declara homologación SUNAT ni soporte de producción. Las especificaciones de arranque ya implementadas se retiraron; el pendiente vigente está en el plan.

## Fases

| Fase | Estado | Evidencia / límite |
|---|---|---|
| 0 | IMPLEMENTED_OFFLINE | Composer, CI, manifiesto. XSD/XSL siguen 403. |
| 1 | IMPLEMENTED_OFFLINE | Identidad, decimal, ProfileId, Currency, workflow/fiscal separados. |
| 2 | IMPLEMENTED_OFFLINE | CarrierGuide, matriz SUN-10, XML y validadores. XSD GRE bloqueado. |
| 3 | IMPLEMENTED_OFFLINE | Firma de laboratorio TEST_ONLY, ZIP seguro. OPEN-03 abierto. |
| 4 | PARCIAL | REST/OAuth simulado, bloqueo entre procesos, diario SQLite, conciliación y CDR correlacionada. Falta evidencia del canal. |
| 5 | IMPLEMENTED_OFFLINE | SenderGuide 09 independiente. Eventos/baja GRE sin canal confirmado. |
| 6 | IMPLEMENTED_OFFLINE | Motor decimal, mixto, precio incluido, descuento global. Tasa por calendario. |
| 7 | PARCIAL | Factura/boleta, crédito, cuotas y tributos. Serialización nativa, WS-Security y binarios probados con WSDL local y referencia Greenter sin conexión. |
| 8A | IMPLEMENTED_OFFLINE | NC/ND con control de emisor, saldo transaccional opcional y vigencia del motivo 13 de ND. |
| 8B | IMPLEMENTED_OFFLINE | Firma, ZIP, ticket y CDR del lote RC/RA simulados. Regla de baja del SEE del contribuyente desde 2027 disponible como control independiente. Faltan reglas históricas y cambios de RC. |
| 8C | PARCIAL | Dominio 20/40 y XML RR. XML 20/40 BLOCKED sin namespace/XSD. |
| 9 | PARCIAL | Consulta integrada con autenticación separada, lectura de identidad y HTML. QR/PDF BLOCKED: SUN-03 no trae perfil QR. |
| 10A | PARCIAL | SIRE RVIE/RCE con propuestas, tickets paginados, reportes por partes, conciliación de filas normalizadas, preliminar y delegación TUS. Faltan operaciones señaladas en el plan. |
| 10B | IMPLEMENTED_OFFLINE | Adaptador multiempresa sin Illuminate. |
| 11 | PARCIAL | Auditoría local, RC documentado, instalación y checklist de piloto. Calidad verde. No hay piloto ni publicación. |

## Requisitos

| ID | Estado | Nota |
|---|---|---|
| CORE-01/02/03 | IMPLEMENTED_OFFLINE | API inmutable, sin framework. |
| XML-01 | IMPLEMENTED_OFFLINE | Builders de perfiles, ProfileID de factura y TaxTotal/TaxSubtotal por categoría. XSD pendiente. |
| XML-02 | BLOCKED | SUN-04/05/11/12 en 403. |
| GRE31-01/02 | PARCIAL | Consolidación 09, versiones, atributos, conductores, vehículos y peso. Faltan condiciones por escenario y validación XSD/XSL. |
| GRE31-03 | BLOCKED | OPEN-02, OPEN-03, OPEN-04. POST solo con transporte simulado. |
| SIGN-01 | BLOCKED | Perfil de algoritmos no enumerado. |
| ZIP-01 | IMPLEMENTED_OFFLINE | Un XML, rutas, ratio, nombre. |
| GRE09-01 | IMPLEMENTED_OFFLINE | Modelo propio. |
| TAX-01 | IMPLEMENTED_OFFLINE | ISC/ICBPER/detracción avanzada siguen sin reglas de cálculo oficiales ingeridas. |
| CPE-01/02/03 | PARCIAL | XML y adaptador SOAP. Pendientes contraste oficial de perfiles, catálogos y pruebas de canal. |
| CPE-04 | PARCIAL | 20/40 dominio; XML bloqueado. RR XML local. |
| QUERY-01 | PARCIAL | OAuth de consulta según SUN-19. Falta verificar WSDL de consulta oficial. |
| REPORT-01 | BLOCKED | QR/PDF sin especificación local. |
| SIRE-01/02 | PARCIAL | Sin cuentas reales ni TUS PHP. |
| LARAVEL-01 | IMPLEMENTED_OFFLINE | Núcleo independiente. |
| QUALITY-01 | IMPLEMENTED_OFFLINE | Suite offline, PHPStan, PHPCS, Composer audit, certificado temporal portable y store persistente probado. |

## Gates abiertos

- XSD/XSL GRE y CPE: colocar ZIP oficiales en `references/sunat/`.
- OPEN-02 hashZip, OPEN-03 XMLDSig, OPEN-04 ambiente GRE.
- Pendientes contrato SOAP oficial y CDR de canal autorizado. Las regresiones GRE locales ya se ejecutan en PHPUnit.
- FileSubmissionStore conserva estados. SqliteGreJournal guarda XML firmado, ZIP, ticket, CDR y auditoría. El integrador aporta almacenamiento privado.
- XML 20/40: namespaces no publicados en SUN-03.
- QR: especificación de representación no disponible.
- Umbral 700 de boleta individual: SUN-03 Boleta2_0 campo 16 es M; el 700 aparece en RC.
- Licencia y Packagist: OPEN-09.
- Sin producción ni Packagist. Publicación y piloto requieren aprobación explícita.

## Calidad de esta ejecución

- `composer validate --strict`: válido, lock sincronizado
- `composer test`: 120 tests, 870 aserciones, PHP 8.5.14
- `composer analyse`: PHPStan nivel 8, sin errores
- `composer lint`: PSR-12, sin hallazgos
- `composer audit`: sin advisories
- Ejemplos: `20100000001-31-V001-1 | tipo 31 | XML sin firmar` y `20100000001-01-F001-1 | credito 118.00 | XML sin firmar`

La [simulación GRE 31](../examples/gre31-reinicio.php) recupera ticket y paquete desde otra conexión. El [inventario GRE 31](../examples/gre31-cobertura.php) identifica 21 condiciones con prueba trazada, 40 remotas y 217 pendientes de evidencia. El inventario GRE 09 identifica 11 trazadas, 65 remotas y 451 pendientes. El archivo maestro indicado en la cabecera no estaba disponible en el directorio padre durante estas entregas. Se aplicaron AGENTS.md y el [plan local](10-PLAN-MEJORA-OPEN9.md).

## Qué debe aportar el usuario

1. ZIP oficiales XSL/XSD GRE y CPE.
2. Confirmación de `hashZip` y perfil XMLDSig.
3. Autorización explícita antes de BETA o producción.
4. Confirmación de licencia y nombre Packagist.
5. Autorización independiente para publicar en Packagist.
