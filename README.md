# Open9 CPE

Librería PHP original para facturación electrónica y guías de remisión de Perú.

**Paquete provisional:** `open9/cpe`  
**Namespace:** `Open9\Cpe\`  
**Estado:** release candidato local. No está homologada ni lista para producción.

No es un fork de Greenter ni reutiliza su código, plantillas o API.

La especificación de trabajo es `OPEN9-CPE-PROMPT-MAESTRO-CURSOR.md`.

## Requisitos

- PHP 8.3 o superior
- Extensiones: `bcmath`, `dom`, `libxml`, `openssl`, `zip`, `mbstring`
- `soap` para el adaptador SOAP y `pdo_sqlite` para los diarios y pruebas de recuperación
- Composer 2

## Instalación

El paquete no está en Packagist. Guía completa: [docs/INSTALACION.md](docs/INSTALACION.md).

```bash
composer validate --strict
composer install
composer test
composer analyse
composer lint
composer audit
```

Ejemplos con datos ficticios:

```bash
php examples/version.php
php examples/core-identity.php
php examples/gre31-unsigned.php
php examples/gre31-reinicio.php
php examples/gre31-cobertura.php
php examples/gre31-cobertura.php 09
php examples/invoice-credit.php
```

## Calidad

| Comando | Herramienta |
|---|---|
| `composer test` | PHPUnit (offline) |
| `composer analyse` | PHPStan nivel 8 |
| `composer lint` | PHP_CodeSniffer PSR-12 |
| `composer audit` | Advisories de Composer |

Los tests no invocan SUNAT. Cualquier prueba de red exige un flag explícito y no forma parte de `composer test`.

## Capacidades actuales

- GRE transportista 31 y GRE remitente 09: modelo, XML sin firmar y validación local.
- Firma XMLDSig de laboratorio y verificación; el perfil SUNAT de algoritmos sigue abierto.
- ZIP canónico, inspección segura y SHA-256 del ZIP.
- REST GRE, OAuth y CDR con simulación local. El [ejemplo de recuperación](examples/gre31-reinicio.php) usa PDO SQLite.
- Motor tributario decimal: mixto, precio incluido y descuento global. La tasa se aporta por calendario.
- Factura, boleta, crédito/cuotas, notas, RC/RA y reversión RR.
- Dominio de retención 20 y percepción 40. El XML 20/40 permanece bloqueado sin XSD/namespace oficial.
- Consulta integrada mock, contratos SIRE y adaptador multiempresa.

## Documentación

Consultar el [trabajo pendiente](docs/10-PLAN-MEJORA-OPEN9.md) y el [release candidate local](docs/11-RELEASE-CANDIDATE.md) antes del piloto.

| Archivo | Propósito |
|---|---|
| [AGENTS.md](AGENTS.md) | Instrucciones permanentes |
| [docs/STATUS.md](docs/STATUS.md) | Fases, requisitos y bloqueos |
| [docs/TRACEABILITY.md](docs/TRACEABILITY.md) | Matriz requisito–fuente–test |
| [docs/INSTALACION.md](docs/INSTALACION.md) | Instalación local y consumo como path/vcs |
| [docs/11-RELEASE-CANDIDATE.md](docs/11-RELEASE-CANDIDATE.md) | Auditoría Sprint 11 y checklist de piloto |
| [resources/sources-manifest.json](resources/sources-manifest.json) | Manifiesto de fuentes y hashes |

Las copias locales de PDF/XLSX oficiales viven en `references/sunat/` y no se versionan.

## Integración

El integrador conserva correlativos, persistencia, entrega y decisiones tributarias. Preparar, firmar y empaquetar puede hacerse sin red. El envío exige autorización, ambiente correcto y conciliación ante timeout. Un ticket o HTTP 200 no acredita aceptación.

Para GRE, usar `CarrierService::submitSender` para 09 y `submit` para 31. Consultar el intento local mediante `status` y recuperar una CDR pendiente con `recoverCdr`. El almacén privado conserva XML firmado, ZIP y CDR en claro. Evitar el reenvío tras un fallo incierto. El integrador aporta permisos, cifrado en reposo, retención y copias.

Para CPE y lotes, [SqliteSoapWorkflow](src/Cpe/SqliteSoapWorkflow.php) usa un transporte sin red. El [ejemplo de prueba](tests/Unit/Cpe/SoapWorkflowTest.php) cubre la recuperación de RC, RA y RR. La consulta de validez y la recuperación de CDR son operaciones distintas.

El adaptador Laravel es opcional y no introduce Illuminate en el núcleo.

## Licencia

La licencia MIT está propuesta y pendiente de confirmación del propietario. No hay archivo `LICENSE` hasta esa confirmación. No publicar en Packagist sin autorización.

## Seguridad

No incluir Clave SOL, certificados privados, PFX/PEM ni XML de clientes. La emisión contra producción tiene efectos tributarios y requiere aprobación explícita.
