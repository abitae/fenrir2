# 00 — Especificación de producto

## Visión
Open9 CPE es una librería Composer *headless* que facilita la construcción, validación, firma y comunicación de documentos tributarios peruanos. Debe tener una API coherente para sistemas PHP, incluido My Company, sin acoplamiento al ERP ni al almacenamiento del cliente.

No buscamos clonar Greenter. Las funciones comunes son una consecuencia de los estándares tributarios. Los modelos, contratos, estructura de carpetas, implementación, pruebas y documentación serán propios.

## Personas e integraciones
- Desarrollador PHP: compone documentos y recibe resultados tipados.
- Responsable de sistemas: administra credenciales, certificados y ambiente fuera del núcleo.
- Equipo contable/logístico: consume estados y sus motivos a través de un ERP.
- Integrador de alto volumen: aporta colas, correlativos, persistencia, control de concurrencia y auditoría mediante puertos.

## Requisitos identificados
| ID | Requisito | Prioridad | Release objetivo |
|---|---|---:|---|
| CORE-01 | Composer PSR-4, API independiente del framework | P0 | 0.1 |
| CORE-02 | Identidad documento, partes, datos decimales y reloj inyectable | P0 | 0.1 |
| CORE-03 | Resultado tipado, errores por etapa y estados independientes | P0 | 0.1 |
| XML-01 | Generación UBL sin firmar, UTF-8 y namespaces correctos | P0 | 0.1 |
| XML-02 | Validación XSD local y reglas SUNAT versionadas | P0 | 0.1 |
| SIGN-01 | Firma XMLDSig y verificación del XML firmado | P0 | 0.1 |
| ZIP-01 | Empaquetamiento y hash del ZIP, defensa ante archivos maliciosos | P0 | 0.1 |
| GRE31-01 | Modelo específico GRE Transportista tipo 31 | P0 | 0.1 |
| GRE31-02 | XML, reglas, documentos vinculados, vehículos, conductores y subcontratación | P0 | 0.1 |
| GRE31-03 | Envío REST, OAuth, ticket, CDR y tratamiento de incertidumbre | P0 | 0.1 |
| GRE09-01 | GRE Remitente tipo 09 con modelo y constructor independientes | P1 | 0.2 |
| CPE-01 | Factura 01, boleta 03 y notas 07/08 UBL 2.1 | P1 | 0.3 |
| CPE-02 | SOAP directo DTC y contrato para proveedor OSE aplicable | P1 | 0.3 |
| CPE-03 | Resumen diario RC y baja RA según reglas vigentes | P1 | 0.4 |
| TAX-01 | Motor decimal e impuestos configurables según fecha | P1 | 0.3 |
| CPE-04 | Retención 20, percepción 40 y reversión cuando corresponda | P2 | 0.5 |
| QUERY-01 | Consulta integrada de validez y recuperación CDR aplicable | P2 | 0.5 |
| REPORT-01 | Representación HTML/PDF y QR según tipo de documento | P2 | 0.6 |
| SIRE-01 | RVIE y RCE: periodos, propuesta, ticket, descarga y conciliación | P2 | 0.7 |
| SIRE-02 | Importación TUS mediante adaptador externo autorizado | P2 | 0.8 |
| LARAVEL-01 | Service provider, configuración, colas y ejemplos | P2 | 0.8 |
| QUALITY-01 | CI, tests, documentación, control de seguridad y changelog | P0 | Todos |

P0 es imprescindible para el corte vertical inicial, P1 después de GRE31 y P2 para ampliación. No prometer fechas sin estimar después de Sprint 0.

## Límites
- No ofrece por sí misma calidad de emisor electrónico, autorización PSE/OSE ni asesoramiento tributario.
- No obliga a un ERP a usar un modelo de base de datos particular.
- No genera facturas/guías reales en pruebas ni comunica bajas automáticamente.
- No ofrece GRE por evento en REST hasta documentar el canal autorizado; SUNAT SOL puede ser el canal pertinente. Diseñar un aviso o flujo externo si no existe un endpoint autorizado.
- No implementa SIRE como parte de la operación de emisión; los registros tienen estados y finalidades diferentes.
- Los límites de vigencia, series y obligatoriedad requieren validación normativa específica por tipo/caso/modalidad.

## Definition of done
Requisito completo = fuentes verificadas + contrato implementado + pruebas positivas/negativas + análisis estático + documentación + revisión de seguridad. Para «listo producción» adicionalmente requieren validación de SUNAT en el mecanismo permitido, comparación con documentos aceptados anonimizados y piloto autorizado. El entorno de pruebas puede no existir para determinados servicios: no sustituirlo por producción.
