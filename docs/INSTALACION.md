# Instalación de Open9 CPE

Candidato local `0.1.0-dev`. El paquete **no está publicado** en Packagist. `composer require open9/cpe` no resuelve este código hasta una publicación autorizada.

## Requisitos

- PHP 8.3 o superior
- Composer 2
- Extensiones: `bcmath`, `dom`, `libxml`, `mbstring`, `openssl`, `zip`
- `ext-soap` para `SunatSoapGateway`
- `ext-pdo_sqlite` para `SqliteGreJournal`, `SqliteSoapWorkflow` y `SqliteAdjustmentLedger`

## Desde este repositorio

```bash
composer validate --strict
composer install
composer test
composer analyse
composer lint
composer audit
```

Comprobar la identidad del paquete:

```bash
php examples/version.php
```

Salida esperada: `open9/cpe 0.1.0-dev`.

## Como dependencia local de otra aplicación

Mientras no exista publicación, declarar un repositorio `path` o `vcs` en el `composer.json` del consumidor.

Ruta local:

```json
{
    "repositories": [
        {
            "type": "path",
            "url": "../fenrir2"
        }
    ],
    "require": {
        "open9/cpe": "0.1.0-dev"
    }
}
```

Repositorio Git, cuando exista remoto accesible:

```json
{
    "repositories": [
        {
            "type": "vcs",
            "url": "https://github.com/TU_ORGANIZACION/fenrir2"
        }
    ],
    "require": {
        "open9/cpe": "dev-master"
    }
}
```

Luego:

```bash
composer update open9/cpe
```

El nombre `open9/cpe` es provisional (OPEN-09).

## Qué puede hacer el integrador en este candidato

- Construir GRE 09/31, factura, boleta, notas, RC, RA y RR en local.
- Validar reglas locales disponibles.
- Firmar y verificar con el perfil de laboratorio `SignatureProfile::testOnlySha256()`.
- Empaquetar ZIP y calcular SHA-256.
- Ejercitar GRE, SOAP, consulta y SIRE contra dobles de prueba.

El envío GRE real permanece bloqueado mientras OPEN-02 y OPEN-03 sigan abiertos. Un ticket o HTTP 200 no acredita aceptación fiscal.

## Qué no incluye la instalación

- Certificados, Clave SOL ni XML de clientes.
- Esquemas XSD/XSL oficiales: colocarlos en `references/sunat/` cuando el propietario los aporte.
- Homologación SUNAT ni habilitación de producción.
- Publicación Composer.

Ver [release candidate](11-RELEASE-CANDIDATE.md) y [trabajo pendiente](10-PLAN-MEJORA-OPEN9.md).
