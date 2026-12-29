# 09 — Plantilla Composer inicial (referencia de Sprint 0)

La librería aún no existe. Generar y validar `composer.json` en Sprint 0. No declarar funcionalidades o dependencias no comprobadas. El nombre `open9/cpe` y licencia MIT son propuestas a confirmar antes de publicar. Ajustar las constraints tras Composer resolve y verificación de dependencias mantenidas.

```json
{
  "name": "open9/cpe",
  "description": "Librería PHP original de facturación electrónica y guías de remisión para Perú",
  "type": "library",
  "license": "MIT",
  "require": {
    "php": "^8.3",
    "ext-dom": "*",
    "ext-libxml": "*",
    "ext-openssl": "*",
    "ext-zip": "*",
    "psr/http-client": "^1.0",
    "psr/http-factory": "^1.0",
    "psr/http-message": "^1.1 || ^2.0",
    "psr/log": "^3.0"
  },
  "autoload": {
    "psr-4": {
      "Open9\\Cpe\\": "src/"
    }
  },
  "autoload-dev": {
    "psr-4": {
      "Open9\\Cpe\\Tests\\": "tests/"
    }
  },
  "suggest": {
    "ext-soap": "Necesaria cuando se utilice el adaptador SOAP de CPE",
    "ext-bcmath": "Alternativa para aritmética decimal según ADR"
  },
  "require-dev": {
    "phpunit/phpunit": "^11.0",
    "phpstan/phpstan": "^2.0",
    "squizlabs/php_codesniffer": "^3.0"
  },
  "scripts": {
    "test": "phpunit",
    "analyse": "phpstan analyse",
    "lint": "phpcs --standard=PSR12 src tests"
  }
}
```

Este JSON es un baseline propuesto, no se ha resuelto con Composer. Verificar compatibilidad, advisories y soporte de PHP de todas las dependencias. Si las últimas ramas estables o requisitos cambiaron, actualizar las constraints mediante ADR; no forzar instalaciones ignorando plataforma. Añadir dependencias para firma o decimal solo después de evaluarlas. Definir estrategia de test PSR HTTP sin imponer cliente HTTP específico al consumidor.

## Configuración inicial
- crear `src/`, `tests/`, `examples/`, configuración PHPUnit, PHPStan, phpcs y CI mínima.
- crear una clase mínima `Version` o smoke test real de autoload, no un namespace vacío.
- `composer validate --strict`, `composer install`, `composer dump-autoload`, `composer test`, `composer analyse`, `composer lint`, `composer audit`.
- revisar `git status` y documentar resultados. No publicar ni registrar en Packagist.

## .gitignore mínimo sugerido
```text
/vendor/
/coverage/
/.phpunit.cache/
/.phpstan.cache/
.env
.env.*
!.env.example
/secrets/
/storage/
/references/sunat/
*.pfx
*.p12
*.key
*.pem
```
Si se necesita certificado público o fixture PEM generado para tests, ubicarlo en fixture explícito y aprobar excepción controlada; nunca datos privados reales. Configurar secret scanning y no guardar archivos fiscales reales en el repositorio.
