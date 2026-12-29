# ADR-007 — Fuentes fiscales versionadas con hash

- Estado: aceptada
- Fecha: 29/12/2026
- Sprint: 0

## Decisión

Cada fuente oficial se registra en `resources/sources-manifest.json` con URL, fecha, estado real, ruta local y SHA-256 solo si el binario se descargó y verificó. Un hash ausente no se inventa. Una regla no verificada no se declara soportada.

Los binarios oficiales permanecen en `references/sunat/`, fuera de Git.

## Consecuencias

Sprint 2 queda bloqueado para validación XSD/XSL mientras SUN-11 y SUN-12 no estén disponibles localmente.
