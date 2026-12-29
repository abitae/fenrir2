# ADR-008 — PHPUnit 12 por compatibilidad con PHP 8.3

- Estado: aceptada
- Fecha: 29/12/2026
- Sprint: 0

## Contexto

Packagist, 29/12/2026: PHPUnit 13.5.7 requiere `php >= 8.4.1`. El baseline del producto es PHP 8.3.

## Decisión

Usar `phpunit/phpunit: ^12.0`. CI ejecuta 8.3, 8.4 y 8.5.

## Alternativas descartadas

- PHPUnit 13: rompería el baseline 8.3
- PHPUnit 11: sigue mantenido, pero 12 es la línea compatible más reciente con 8.3
