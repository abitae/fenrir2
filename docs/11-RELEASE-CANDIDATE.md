# Release candidate local — Sprint 11

**Fecha:** 29/12/2026  
**Versión:** `0.1.0-dev`  
**Paquete provisional:** `open9/cpe`  
**Estado:** candidato local. No hay homologación SUNAT, piloto ni publicación.

Este documento registra la auditoría de Sprint 11. La evidencia de calidad está en [STATUS](STATUS.md). El trabajo pendiente sigue en el [plan](10-PLAN-MEJORA-OPEN9.md). La instalación está en [INSTALACION](INSTALACION.md).

## Dictamen

La librería puede usarse como candidato local para preparar, validar y empaquetar documentos con datos ficticios y transporte simulado.

Queda fuera de este dictamen:

- emisión contra BETA o producción;
- declaración de cumplimiento SUNAT;
- publicación en Packagist;
- uso de XML, CDR, certificados o Clave SOL reales en el repositorio.

`VERIFIED_CHANNEL` no aplica a ningún perfil: no hubo emisión oficial autorizada.

## Calidad ejecutada

| Comando | Resultado |
|---|---|
| `composer validate --strict` | `./composer.json is valid` |
| `composer test` | 120 tests, 870 aserciones, PHP 8.5.14 |
| `composer analyse` | PHPStan nivel 8, sin errores |
| `composer lint` | PSR-12, sin hallazgos, tras corregir `tests/Unit/Gre/SenderGuideXmlTest.php` |
| `composer audit` | sin advisories |
| `composer licenses` | runtime MIT o BSD-3-Clause; el paquete declara MIT provisional |

Ejemplos con datos ficticios:

- `php examples/version.php` → `open9/cpe 0.1.0-dev`
- `php examples/gre31-unsigned.php` → `20100000001-31-V001-1 | tipo 31 | XML sin firmar`
- `php examples/invoice-credit.php` → `20100000001-01-F001-1 | credito 118.00 | XML sin firmar`
- `php examples/gre31-reinicio.php` → ticket, procesamiento y CDR simulada con observaciones
- Inventario GRE 31: 21 `TESTED_OFFLINE`, 40 `REMOTE`, 217 `BLOCKED`
- Inventario GRE 09: 11 `TESTED_OFFLINE`, 65 `REMOTE`, 451 `BLOCKED`

## Auditoría

### Arquitectura

- Núcleo `Open9\Cpe\`, PSR-4, `strict_types`. El dominio no importa HTTP, SOAP ni Laravel.
- `SoapClient` vive en adaptadores (`SunatSoapGateway`, `SoapDocumentQuery`).
- El adaptador Laravel comprueba `Illuminate\Support\ServiceProvider` y no introduce Illuminate en `require`.
- Importes con `Decimal`/bcmath. No hay `float` en el dominio de importes.
- Ticket, HTTP 200 y CDR se modelan por separado.

### Fuentes y trazabilidad

- Manifiesto `resources/sources-manifest.json` con hashes de los binarios descargados el 29/12/2026.
- SUN-04, SUN-05, SUN-11 y SUN-12 siguen `DOWNLOAD_BLOCKED` (HTTP 403). Sin XSD/XSL locales no hay validación de esquema.
- SUN-03 está descargado; la lectura fila a fila de todos los perfiles no está cerrada.
- OPEN-01 a OPEN-09 permanecen abiertos o parciales según [06-FUENTES-Y-TRAZABILIDAD](06-FUENTES-Y-TRAZABILIDAD.md).
- El archivo maestro `OPEN9-CPE-PROMPT-MAESTRO-CURSOR.md` no estaba en el directorio padre.

### Composer, licencias y dependencias

- `composer.json` válido, lock presente, PHP `^8.3`.
- Runtime: `psr/http-*`, `psr/log`, `robrichards/xmlseclibs`.
- `"license": "MIT"` es provisional (ADR-011, OPEN-09). No existe archivo `LICENSE`.
- Faltan `authors`, `homepage` y `keywords`; no bloquean el uso local.
- Packagist no está autorizado.

### Seguridad XML, ZIP y secretos

- `SafeXml` rechaza DTD, entidades, XML vacío y más de 2 MiB; carga con `LIBXML_NONET`.
- `ZipInspector` limita tamaño, entradas, ratio y rutas; CDR y paquete exigen el nombre XML esperado.
- GRE: `GreGateway::assertSubmissionEnabled()` solo admite `OfflineGreClient` mientras OPEN-02 y OPEN-03 sigan abiertos.
- SOAP real: `SunatSoapGateway` rechaza paquetes firmados con perfil `TEST_ONLY`.
- `SqliteSoapWorkflow` exige `OfflineSoapGateway` y perfil de laboratorio.
- SIRE: aceptar propuesta, preliminar y TUS piden `MutationConsent`.
- `SecretRedactor` oculta password, token, secret, PFX y PEM en logs.
- No se encontraron PFX, PEM privados ni `.env` en el árbol de trabajo.
- `SqliteGreJournal` y `SqliteSoapWorkflow` guardan XML, ZIP y CDR en claro. El integrador aporta directorio privado, permisos, cifrado y retención.
- `SignatureVerifier` exige certificado esperado cuando el llamador lo aporta. Sin esa identidad, verifica contra el certificado embebido.
- `SunatSoapGateway`, `SireGateway` e `IntegratedQueryClient` pueden construir clientes hacia URL SUNAT si el integrador los instancia. Esta auditoría no invocó esos servicios.

### Estados, duplicidad y reenvío

- GRE: lock por documento, reserva previa en diario, rechazo de intento previo, conciliación ante incertidumbre.
- SOAP local: `INSERT ... ON CONFLICT DO NOTHING`; un segundo envío pide conciliar.
- Timeout o error de red GRE: `SubmissionException` con reconciliación; no hay reenvío automático.
- CDR de otro documento o resultado incompatible: cuarentena y `ReconciliationRequired`.
- Un ticket recibido no habilita el traslado; la CDR aceptada sí, según el ejemplo de recuperación.

### Hallazgos de esta pasada

1. `composer lint` fallaba en `SenderGuideXmlTest` por un `foreach` multilínea. Se reescribió el arreglo y el lint quedó verde.
2. `docs/STATUS.md` citaba 105 tests y 707 aserciones; la suite actual tiene 120 tests y 870 aserciones.
3. El inventario GRE 09 no estaba registrado en STATUS.

No se añadieron reglas fiscales, XPath, catálogos ni endpoints.

## Requisitos

### Completos en offline (`IMPLEMENTED_OFFLINE`)

CORE-01/02/03, XML-01 (sin XSD), ZIP-01, GRE09-01 (modelo y XML local), TAX-01 (con tasa aportada; ISC/ICBPER/detracción avanzada sin reglas oficiales ingeridas), LARAVEL-01, QUALITY-01.

En trazabilidad también figuran en offline: identidad, GRE31 XML local, ZIP, firma de laboratorio, motor decimal, factura a crédito, NC/ND, RC umbral 700, dominio 20/40, RR XML local, persistencia de estados, reserva GRE y lectura de identidad.

### Parciales

| ID | Límite |
|---|---|
| GRE31-01/02 | Faltan condiciones por escenario y XSD/XSL. Inventario: 21/278 con prueba trazada. |
| CPE-01/02/03 | XML y SOAP local; falta contraste oficial de perfiles, catálogos y canal. |
| CPE-04 | Dominio 20/40; XML bloqueado. RR local. |
| QUERY-01 | OAuth y mock; WSDL oficial de consulta sin verificar. |
| SIRE-01/02 | Contratos y mock; sin cuentas reales ni cliente TUS PHP. |
| Fase 4 | REST/OAuth simulado; canal real bloqueado. |
| Fase 8B | Baja SEE 2027 como control independiente; faltan reglas históricas y cambios de RC. |
| Fase 11 | RC local documentado; piloto y Packagist pendientes de aprobación. |

### Bloqueados

| ID | Causa | Siguiente acción |
|---|---|---|
| XML-02 | SUN-04/05/11/12 en 403 | Colocar ZIP oficiales en `references/sunat/` y hashear. |
| GRE31-03 | OPEN-02, OPEN-03, OPEN-04 | Confirmar hashZip, perfil de firma y ambiente; prueba autorizada. |
| SIGN-01 | OPEN-03 | Enumerar algoritmos vigentes; no inferirlos. |
| REPORT-01 | Sin perfil QR/PDF local | Obtener especificación oficial por perfil. |
| XML 20/40 | Namespace/XSD no publicados en SUN-03 | Esperar esquema oficial; no derivarlo de la factura. |
| hashZip | Ejemplo SUN-14 no coincide con hex ni Base64 | Confirmar codificación con muestra autorizada. |
| OPEN-09 | Licencia y nombre Packagist sin confirmar | Decisión explícita del propietario. |

## Checklist de piloto autorizado

Usar solo con aprobación explícita, ambiente confirmado y RUC del piloto. Un simulador no acredita el canal.

### Antes

- [ ] ZIP oficiales XSD/XSL GRE y CPE en `references/sunat/`, con hash en el manifiesto.
- [ ] OPEN-02, OPEN-03 y OPEN-04 cerrados con evidencia.
- [ ] Licencia confirmada si el piloto sale del entorno privado (OPEN-09).
- [ ] Certificado de prueba o del piloto, custodia y renovación acordadas.
- [ ] Correlativos, series y ambiente (BETA u otro autorizado) por perfil.
- [ ] Almacén privado para XML, ZIP, ticket y CDR; copias y retención definidas.
- [ ] Reloj, logs saneados y alertas de pendientes.
- [ ] Autorización escrita del propietario del RUC. Esta checklist no autoriza producción.

### Durante

- [ ] Un perfil y un escenario por vez. La primera decisión de lanzamiento es GRE 31 por separado.
- [ ] Registrar versión del código, perfil, escenario, ambiente, fuentes, marcas de tiempo, id saneado de intento, huellas de artefactos, estado, resultado fiscal, observaciones y revisor.
- [ ] Conservar XML, ZIP y CDR reales fuera del repositorio.
- [ ] Ante timeout: consultar el mismo ticket o conciliar. No reenviar a ciegas.
- [ ] Tratar ticket y HTTP 200 como acuse de transporte, no como aceptación fiscal.
- [ ] Mutaciones SIRE solo con consentimiento y motivo.

### Si falla

- [ ] Detener nuevos envíos del perfil afectado.
- [ ] Preservar artefactos y diario.
- [ ] Conciliar CDR y estado local antes de reanudar.
- [ ] No promover el perfil a `VERIFIED_CHANNEL` sin esa evidencia.

### Después, fuera de este sprint

- [ ] Publicación en Packagist solo con autorización independiente.
- [ ] Producción solo con autorización independiente y gate de [05-PRUEBAS-CALIDAD-Y-SEGURIDAD](05-PRUEBAS-CALIDAD-Y-SEGURIDAD.md).

## Aprobaciones pendientes

1. ZIP oficiales XSL/XSD.
2. hashZip, perfil XMLDSig y ambiente GRE.
3. Licencia y nombre Packagist.
4. Piloto autorizado.
5. Publicación y producción, cada una por separado.
