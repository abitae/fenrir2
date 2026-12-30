# Open9 CPE

Librería PHP original para facturación electrónica y guías de remisión de Perú.

**Paquete provisional:** `open9/cpe`  
**Namespace:** `Open9\Cpe\`  
**Estado:** release candidato local. No está homologada ni lista para producción.

No es un fork de Greenter ni reutiliza su código, plantillas o API.

La especificación de trabajo es `OPEN9-CPE-PROMPT-MAESTRO-CURSOR.md`.

## Requisitos

- PHP 8.3 o superior
- Extensiones: `bcmath`, `dom`, `libxml`, `openssl`, `zip`
- Composer 2

## Instalación para desarrollo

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
- REST GRE, OAuth y CDR con simulación local. La [guía de integración GRE 31](docs/11-GRE31-ENTREGAS-A-B.md) explica cómo recuperar el ticket y los artefactos con PDO SQLite.
- Motor tributario decimal: mixto, precio incluido y descuento global. La tasa se aporta por calendario.
- Factura, boleta, crédito/cuotas, notas, RC/RA y reversión RR.
- Dominio de retención 20 y percepción 40. El XML 20/40 permanece bloqueado sin XSD/namespace oficial.
- Consulta integrada mock, contratos SIRE y adaptador multiempresa.

## Documentación

| Archivo | Propósito |
|---|---|
| [AGENTS.md](AGENTS.md) | Instrucciones permanentes |
| [docs/STATUS.md](docs/STATUS.md) | Fases, requisitos y bloqueos |
| [docs/TRACEABILITY.md](docs/TRACEABILITY.md) | Matriz requisito–fuente–test |
| [resources/sources-manifest.json](resources/sources-manifest.json) | Manifiesto de fuentes y hashes |

Las copias locales de PDF/XLSX oficiales viven en `references/sunat/` y no se versionan.

## Integración

El integrador conserva correlativos, persistencia, entrega y decisiones tributarias. Preparar, firmar y empaquetar puede hacerse sin red. El envío exige autorización, ambiente correcto y conciliación ante timeout. Un ticket o HTTP 200 no acredita aceptación.

El adaptador Laravel es opcional y no introduce Illuminate en el núcleo.

## Licencia

La licencia MIT está propuesta y pendiente de confirmación del propietario. No hay archivo `LICENSE` hasta esa confirmación. No publicar en Packagist sin autorización.

## Seguridad

No incluir Clave SOL, certificados privados, PFX/PEM ni XML de clientes. La emisión contra producción tiene efectos tributarios y requiere aprobación explícita.
