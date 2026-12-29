# 06 — Fuentes, trazabilidad y asuntos abiertos

Fecha de verificación documental: 29/12/2026. Esta lista es un índice de referencias, no una copia certificada. El estado real de descarga, hash y revisión de Sprint 0 está en `resources/sources-manifest.json` y `docs/STATUS.md`. Algunos ZIP oficiales (XSD/XSL GRE y CPE) devolvieron 403 de Cloudflare y deben aportarse en `references/sunat/`. No incluir secretos.

## Fuentes oficiales prioritarias
| ID | Artefacto | Fecha / versión publicada | URL |
|---|---|---|---|
| SUN-01 | Portal guías y manuales CPE | consultar vigencia | https://cpe.sunat.gob.pe/guias-y-manuales |
| SUN-02 | Manual del programador SEE contribuyente (referencia histórica, adjunto original del usuario) | v2.1 mayo 2021 | SUN-01 |
| SUN-03 | Reglas de validación CPE | 17/12/2026 | https://cpe.sunat.gob.pe/sites/default/files/2026-12/AjustesValidacionesCPEv20261217.xlsx |
| SUN-04 | XSL CPE 2.1 | 17/11/2026 | https://cpe.sunat.gob.pe/sites/default/files/2026-11/XSL%20Actualizado%20al%2017112026_2.zip |
| SUN-05 | XSD CPE 2.1 | 28/02/2022 | https://cpe.sunat.gob.pe/sites/default/files/inline-files/Archivos%20XSD%20%281%29.zip |
| SUN-06 | Servicios web disponibles | mayo 2026 | https://cpe.sunat.gob.pe/sites/default/files/2026-05/Descarga%20aqu%C3%AD%20los%20Servicios%20WEB%20Disponibles%20-%20Incluye%20DDJJ%20de%20Boletos%20a%C3%A9reos.pdf |
| SUN-07 | GRE: sistemas de emisión y manuales | portal vigente | https://cpe.sunat.gob.pe/node/116 |
| SUN-08 | RS 123-2022/SUNAT — anexos, Anexo 14 a/b | 2022 | https://www.sunat.gob.pe/legislacion/superin/2022/anexo-123-2022.pdf |
| SUN-09 | RS 108-2026/SUNAT — cambios GRE; Anexo IV | vigente 01/06/2026 según portal SUNAT | https://cpe.sunat.gob.pe/sites/default/files/2026-06/Resoluci%C3%B3n%20de%20Superintendencia%20108-2026.PDF |
| SUN-10 | Reglas GRE | 06/11/2026 | https://cpe.sunat.gob.pe/sites/default/files/2026-11/ValidacionesGREv20261106_publicacion_v1.0.xlsx |
| SUN-11 | XSL GRE 2.0.1 | 01/10/2026 | https://cpe.sunat.gob.pe/sites/default/files/2026-10/Archivos_XSL.10.zip |
| SUN-12 | XSD GRE 2.1 | 13/07/2022 | https://cpe.sunat.gob.pe/sites/default/files/inline-files/Archivo%20XSD.zip |
| SUN-13 | Manual servicios web GRE | 04/10/2022 | https://cpe.sunat.gob.pe/sites/default/files/inline-files/Manual_Servicios_GRE%20(1)_0.pdf |
| SUN-14 | Manual URL GRE (Excel) | 25/10/2022 | https://cpe.sunat.gob.pe/sites/default/files/inline-files/Manual%20URL%20%E2%80%93%20GRE.xlsx |
| SUN-15 | FAQ GRE: series, documentos, modalidad, validación | portal vigente | https://cpe.sunat.gob.pe/node/122 |
| SUN-16 | SIRE ventas RVIE API v32 | 12/10/2026 (publicación portal) | https://cpe.sunat.gob.pe/sites/default/files/2026-10/Manual%20de%20servicios%20Web%20Api%20-%20SIRE_Ventas%20v32.pdf |
| SUN-17 | SIRE compras RCE API v29 | 12/10/2026 (publicación portal) | https://cpe.sunat.gob.pe/sites/default/files/2026-10/Manual%20de%20servicios%20Web%20Api%20-%20SIRE_Compras%20v29.pdf |
| SUN-18 | Portal SIRE instructivos/API | consultar vigencia | https://cpe.sunat.gob.pe/node/148 |
| SUN-19 | Manual consulta integrada CPE v2.0, documento adjunto del usuario | 2018; confirmar actualidad | SUN-01 |
| SUN-20 | Actualización transporte de mercancía extranjera, RS 108-2026 | portal vigente | https://cpe.sunat.gob.pe/node/117 |
| SUN-21 | SEE contribuyente, operación y requisitos | portal vigente | https://cpe.sunat.gob.pe/sistema_emision/see_contribuyente |
| SUN-22 | Portal SIRE y GRE: guías y catálogos | consultar vigente | SUN-01, SUN-07, SUN-18 |

## Referencias secundarias (no autoridad fiscal, no copiar implementación)
- Greenter #227 (limitación reportada): https://github.com/thegreenter/greenter/issues/227
- Conversación comunitaria: https://community.greenter.dev/d/223-guia-de-remision-transportista
- Contrato OpenAPI de GRE para corroborar rutas: https://github.com/thegreenter/gre-api/blob/main/openapi.yaml . Contrastar con SUN-13/14, no importar su código.
- OASIS UBL 2.1: https://docs.oasis-open.org/ubl/os-UBL-2.1/ (consultar licencia y usar esquemas SUNAT cuando corresponda).

## Archivos que debe aportar o descargar el agente de Cursor
Crear `references/sunat/` local ignorado por Git si contiene material no redistribuible. Descargar desde URL oficial, si falla acceder por portal SUNAT; no reemplazar por archivos de terceros. Comprobar nombre, tipo file, tamaño, integridad, fecha, revisión de hojas/páginas y hashes SHA-256. No incorporar contenidos ejecutables de archivos no confiables. Si la redistribución de esquemas está autorizada, copiar únicamente recursos necesarios a resources/ con atribución/licencia.

| Archivo | Estado inicial |
|---|---|
| Anexo RS123 y modificaciones RS108 | Referencia localizada; revisar integralmente filas GRE31 |
| GRE reglas 2026-11-06 XLSX | Localizado, contenido interno no inspeccionado |
| GRE XSL 2026-10-01 ZIP | Localizado, contenido interno no inspeccionado |
| GRE XSD ZIP | Localizado, contenido interno no inspeccionado |
| Manual URL GRE XLSX | Localizado, contenido interno no inspeccionado |
| CPE reglas 2026-12-17 XLSX | Localizado, contenido interno no inspeccionado |
| CPE XSL/XSD ZIP | Localizado, contenido interno no inspeccionado |
| SIRE v32/v29 PDF | Referencias localizadas; revisar secciones completas antes de programar |
| Manual programador 2021, consulta 2018, SSPP Excel, SIRE v22 | Documentación histórica analizada: no asumir vigente ni copiar errores |

El manual Excel SSPP es para comprobantes de servicios públicos, no API universal CPE. El manual programador de 2021 incluye referencias obsoletas de GRE y los códigos 09/31 invertidos; prevalece norma actual.

## Manifiesto y versionado
Cada fuente revisada requiere registro en `resources/sources-manifest.json`:
```json
{
  "id": "SUN-10",
  "sourceUrl": "https://cpe.sunat.gob.pe/sites/default/files/2026-11/ValidacionesGREv20261106_publicacion_v1.0.xlsx",
  "publishedDate": "2026-11-06",
  "effectiveFrom": null,
  "retrievedAt": null,
  "sha256": null,
  "localPath": null,
  "status": "LOCATED_NOT_INSPECTED",
  "appliesTo": ["GRE09", "GRE31"],
  "notes": "Completar después de descarga y lectura íntegra; fechas de aplicación pueden variar por regla."
}
```
No inventar hashes, fecha de vigencia, versión o prueba. Guardar cada versión, evitar reemplazo silencioso. Rastrear condición de validez por modalidad, documento, fecha, catálogo y regla.

## Backlog de incertidumbres (gates)
| ID | Cuestión | Acción requerida |
|---|---|---|
| OPEN-01 | Matriz completa GRE31 después RS108 | Leer anexos y XLSX, reconciliar cada XPath/campo/atributo |
| OPEN-02 | Codificación del hash ZIP y formato exacto de request | Confirmar Manual URL GRE y pruebas autorizadas |
| OPEN-03 | Perfil de firma/digest/canonicalización | Revisar especificación vigente y fixtures oficiales |
| OPEN-04 | Ambiente de prueba GRE | Verificar disponibilidad oficial y procedimiento; no improvisar producción |
| OPEN-05 | Cardinalidad, fechas, transporte especial y eventos | Resolver mediante reglas oficiales; desacoplar opciones no habilitadas |
| OPEN-06 | Tasa y escalas tributarias CPE por fecha/tipo | Ingerir reglas 2026 y catálogos actuales |
| OPEN-07 | Flujo SIRE TUS y generación final | Leer v32/v29; confirmar alcance Desktop y cliente Java, estado final/portal |
| OPEN-08 | Versión PHP y dependencias elegidas | Composer resolve, licencia, audit, pruebas |
| OPEN-09 | Disponibilidad del paquete open9/cpe y licencia | Confirmar propietario/publicación; no registrar nombre automáticamente |

## Registro de decisiones
Implementar `docs/decisions/ADR-*.md` según surjan decisiones, indicando contexto, alternativas, fuente, estado y consecuencias; actualizar la trazabilidad. Cada cambio normativo exige diff de reglas y pruebas de regresión.
