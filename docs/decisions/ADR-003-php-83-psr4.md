# ADR-003 — PHP 8.3+, PSR-4 y calidad

- Estado: aceptada
- Fecha: 29/12/2026
- Sprint: 0

## Contexto

La plantilla proponía PHPUnit ^11 y PHPCS ^3. El 29/12/2026, PHPUnit 13.5 exige PHP >= 8.4.1, incompatible con el baseline 8.3. PHPUnit 12.5.52 declara PHP >= 8.3. PHP_CodeSniffer 4.0.4 es la línea estable actual.

## Decisión

- Runtime: `php: ^8.3`
- Autoload: PSR-4 `Open9\Cpe\` → `src/`
- Dev: `phpunit/phpunit: ^12.0`, `phpstan/phpstan: ^2.0`, `squizlabs/php_codesniffer: ^4.0`
- Estilo: PSR-12
- CI: PHP 8.3, 8.4 y 8.5, suite offline
- `config.platform.php`: 8.3.0 para resolver dependencias contra el baseline

## Consecuencias

No se usa PHPUnit 13 mientras el mínimo sea 8.3. OPEN-08 queda resuelto para esta base; se revisará si cambia el baseline.
