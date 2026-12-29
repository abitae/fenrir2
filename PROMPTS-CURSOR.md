# Prompts para ejecutar Open9 CPE en Cursor

Pega un prompt por turno en el agente de Cursor. El repositorio debe ser nuevo y estar abierto en la raíz con los archivos de este paquete. No pidas ejecutar los doce sprints de golpe. El usuario revisa y aprueba el siguiente sprint según evidencias.

## Prompt inicial — Sprint 0 (copiar completo)

```text
Actúa como arquitecto de software senior especializado en PHP, Composer, UBL 2.1, XMLDSig y facturación electrónica peruana SUNAT.

Vas a crear desde cero una librería Composer original llamada provisionalmente open9/cpe, namespace Open9\Cpe, sin copiar, modificar ni depender del código de Greenter. El producto será modular e independiente de Laravel. Nuestro primer objetivo comercial y técnico será soportar íntegramente la GRE Transportista (tipo 31) conforme a normativa vigente.

Lee primero README.md, AGENTS.md, .cursor/rules/open9-cpe.mdc y TODOS los documentos de docs/. Identifica conflictos, fuentes pendientes y decisiones iniciales. La norma vigente prevalece; no inventes nodos XML, catálogos, errores, algoritmos ni condiciones tributarias. Evalúa las dependencias disponibles y registra ADR.

Ejecuta únicamente Sprint 0 de docs/07-ROADMAP-Y-ACEPTACION.md:
1. Inspecciona el directorio y propone plan breve con los archivos a crear.
2. Completa la base Composer: composer.json válido, autoload PSR-4, baseline PHP 8.3+, estructura mínima funcional, PHPUnit, PHPStan, PSR-12 y CI offline. Evalúa compatibilidad de dependencias; usa docs/09-PLANTILLA-COMPOSER.md como punto de partida, no como mandato congelado.
3. Agrega un smoke test real de autoload y API mínima; no crees implementaciones vacías de toda la librería.
4. Prepara el manifiesto de fuentes y su estado verdadero. Descarga y comprueba los documentos GRE oficiales que falten si existe acceso; si no, indica qué debe aportar el usuario. No inventes hashes.
5. Crea docs/STATUS.md y docs/decisions/ para registrar progreso, requisitos y decisiones.
6. Ejecuta composer validate --strict, composer install, composer test, composer analyse, composer lint y composer audit si están disponibles. Corrige fallos antes de declarar completado.
7. Entrega el informe de cierre del sprint con archivos, decisiones, resultados de comandos, pendientes y cambios de alcance. Detente antes de Sprint 1.

No uses credenciales reales; no envíes a SUNAT producción; no publiques en Packagist; no hagas commits o acciones remotas sin autorización. No declares que la librería ya emite GRE ni que cumple SUNAT por el smoke test.

Empieza.
```

## Prompt para Sprint 1 — Núcleo

```text
Lee AGENTS.md y docs/01-ARQUITECTURA.md, revisa docs/STATUS.md y el cierre del Sprint 0. Implementa solamente Sprint 1: objetos de valor para identidad, RUC, series, decimal, parte, dirección y reloj; contratos de documento, errores y resultados; pruebas de invariantes. Evita float, acoplamiento al framework y clases vacías. No programes XML todavía. Ejecuta calidad, actualiza trazabilidad y detente al cerrar.
```

## Prompt para Sprint 2 — GRE Transportista

```text
Implementa exclusivamente Sprint 2. Lee docs/02-GRE-TRANSPORTISTA.md y las fuentes SUN-08, SUN-09, SUN-10, SUN-11 y SUN-12 íntegras. Confirma la norma y modificaciones aplicables. Construye y registra matriz GRE31 campo por campo con XPath, namespaces, cardinalidad, condiciones, catálogo, códigos, vigencia y casos de prueba. Si faltan Excel/ZIP o anexos, bloquea la parte dependiente; no extrapoles desde GRE Remitente.

Diseña CarrierGuide desde cero con emisor transportista, remitente, destinatario, documentos relacionados, transporte, vehículos y conductores, subcontratación, bienes y campos condicionales. Genera XML UBL 2.1 CustomizationID 2.0 para código 31 y serie V, sin firmar, en el orden y atributos normativos. Crea validador del modelo + XSD + reglas versionadas. Añade fixtures sintéticos convencionales, condicionales y negativos, verificando XPath. No copies Twig de Greenter. No implementes envío ni simules que una guía es aceptada. Ejecuta pruebas y reporta evidencia, casos bloqueados y fuentes.
```

## Prompt para Sprint 3 — Firma y ZIP

```text
Con Sprint 2 cerrado o indicando partes bloqueadas, ejecuta únicamente Sprint 3 según docs/03-PROTOCOLOS-SUNAT.md y docs/05-PRUEBAS-CALIDAD-Y-SEGURIDAD.md. Revisa el perfil XMLDSig vigente y selecciona implementación de firma auditada; registra ADR y pruebas. Implementa firma y verificación independientes, empaquetamiento ZIP inmutable, hash SHA-256 y validación segura de entrada. Prueba certificado de test, XML alterado, nombre/identidad, ZIP malicioso y consistencia. No almacenes material privado ni descargues código no autorizado. No envíes a SUNAT.
```

## Prompt para Sprint 4 — API REST GRE31

```text
Completa el corte vertical GRE31 implementando Sprint 4. Verifica contrato SUN-13/14, pendiente OPEN-02 y ambiente de pruebas OPEN-04. OAuth clientessol, cache por servicio/RUC/ambiente/scope, PSR HTTP inyectable, request de ZIP, ticket, polling separado y parser de CDR. Diseña estados locales vs resultado tributario, on timeout conciliar antes de reenviar, idempotencia local, bloqueo y almacenamiento por contratos. Escribe tests offline 98, 0, 99 con/sin CDR, 401, 422, 500, timeout, CDR ajena, concurrencia y expiración. Ejemplo end-to-end sólo contra mock; valida con mecanismo oficial permitido cuando sea posible y registra evidencia. No invoques producción sin confirmación explícita. Cierra reportando si es candidato o si faltan gates.
```

## Sprint 5 — GRE Remitente

```text
Implementa Sprint 5: GRE 09 con modelo y constructor independientes, basado en Anexo 14 a y reglas GRE vigentes. Reutiliza sólo servicios y objetos genéricos propios de Open9 CPE. Implementa condiciones específicas del remitente, modos de transporte, referencias y validaciones. No mezcles código/serie/roles de GRE31. Realiza pruebas de regresión de transportista. Registra limitaciones de casos especiales y canales de eventos/baja; no inventes endpoint. Detente al cierre.
```

## Sprint 6 — Motor tributario

```text
Ejecuta Sprint 6 de docs/04-MOTOR-TRIBUTARIO-Y-CPE.md. Confirma reglas y catálogos vigentes CPE. Construye motor decimal puro, tipos de impuestos, afectaciones, descuentos, cargos, totales y redondeo por campo y vigencia. Usa pruebas deterministas para gravado, no gravado, gratuito, exportación, anticipos y demás casuísticas definidas. No codifiques tasas ni escalas sin fuente. No generes XML de venta en este sprint. Reporta casos comprobados y bloqueados.
```

## Sprint 7 — Factura y boleta

```text
Implementa Sprint 7: modelos 01 y 03 UBL 2.1, cálculo/validación de datos, builders propios, firma/ZIP reutilizados, SOAP WS-Security y CDR. Confirma modalidad de boletas, servicios disponibles y perfiles fiscales SUNAT vigentes. Configuración por ambiente, pruebas SOAP offline, manejo de timeout con reconciliación. No utilices SOAP de guías ni credenciales reales.
```

## Sprint 8 — Notas, resúmenes y otros documentos

```text
Implementa Sprint 8 de forma incremental por documento: notas 07/08, RC, RA, después 20, 40 y RR cuando se confirmen perfiles y reglas. Valida documentos relacionados, motivos, series, límites y estados. No reutilices numeración de documentos rechazados sin verificar regla específica. Pruebas positivas y negativas para cada perfil, tickets asíncronos donde corresponde.
```

## Sprint 9 — Consulta y representación

```text
Ejecuta Sprint 9. Consulta integrada CPE con token separado, recuperación CDR por método aplicable, parser robusto y estados de comprobante. Implementa HTML/PDF/QR solo con perfiles normativos confirmados. Pruebas offline y ejemplos sin datos personales; PDF no sustituye XML/CDR. No declares soporte de recuperación para tipos no admitidos.
```

## Sprint 10 — SIRE y Laravel

```text
Ejecuta Sprint 10, lee manuales SIRE ventas v32 y compras v29 o posteriores. Usa contratos de periodos, propuesta, conciliación, tickets y descargas; separa operaciones mutantes con aprobación explícita. Para TUS usa contrato externo conforme a instrucción Java del manual vigente; no inventes endpoints o metadatos. Diseña adaptador Laravel para credenciales, storage, colas y aislamiento multiempresa sin dependencia en el core. Tests offline, sin alterar registros reales.
```

## Sprint 11 — Auditoría y liberación

```text
Realiza auditoría integral de Open9 CPE: arquitectura, fuentes, trazabilidad, compatibilidad Composer, licencias, dependencias, seguridad XML/ZIP/secretos, estados, duplicidad, regresiones y documentación. Ejecuta comandos de calidad. Lista requisitos completos, parciales y bloqueados. Prepara release candidate y checklist de piloto autorizado, genera changelog y documentación de instalación. No publiques ni ejecutes producción; espera aprobación explícita. No afirmes cumplimiento homologado si no existe evidencia.
```

## Prompt reutilizable — revisión después de cualquier sprint

```text
Audita los cambios del sprint sin añadir nuevas funcionalidades. Contrasta requisitos y fuentes vigentes, revisa código y tests, intenta encontrar errores en condiciones límite, firmas, estados y seguridad. Ejecuta la suite offline, identifica defectos con archivo/línea, corrige los que pertenezcan al sprint y verifica de nuevo. Reporta riesgos o bloqueos de forma honesta. No declare completado un requisito sin prueba y trazabilidad.
```

## Prompt reutilizable — cambio normativo

```text
Revisa la nueva resolución o regla SUNAT aportada. Confirma fecha de publicación y vigencia. Identifica campos/catálogos/condiciones/endpoints afectados y genera un diff de la matriz de trazabilidad. Diseña una nueva versión de regla sin romper documentos históricos, implementa los cambios acotados, crea casos positivos/negativos y ejecuta regresiones. No actualices recursos sin guardar manifiesto y hash verificado. No emitir contra producción.
```
