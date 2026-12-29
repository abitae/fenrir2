# AGENTS.md — Open9 CPE

La especificación maestra única es `OPEN9-CPE-PROMPT-MAESTRO-CURSOR.md` (workspace padre). Este archivo resume las restricciones permanentes.

## Trabajo
- Conservar código y API existentes. No reiniciar módulos ya implementados.
- Seguir las fases 0–11 del prompt maestro. Completar lo desbloqueado, probar y continuar.
- No inventar reglas, XPath, catálogos, tasas, plazos, endpoints, algoritmos ni hashes.
- Lo no verificado queda BLOCKED, con fuente faltante y siguiente acción.
- GRE 09 es remitente y GRE 31 es transportista.

## Arquitectura
- PHP 8.3+, `Open9\Cpe\`, PSR-4, PSR-12, `strict_types`.
- Núcleo sin Laravel, HTTP ni SOAP en el dominio.
- Decimal/bcmath; prohibido float en importes.
- Ticket y HTTP 200 no equivalen a aceptación fiscal.
- Firma con biblioteca madura; el perfil SUNAT de algoritmos sigue OPEN-03.

## Seguridad
- Sin secretos, PFX ni XML reales en el repositorio.
- Tests offline. Sin producción, Packagist ni mutaciones SUNAT sin aprobación explícita.
- No reenviar a ciegas tras timeout.

## Calidad
Ejecutar `composer validate --strict`, `composer test`, `composer analyse`, `composer lint` y `composer audit`. Actualizar `docs/STATUS.md` y `docs/TRACEABILITY.md`.
