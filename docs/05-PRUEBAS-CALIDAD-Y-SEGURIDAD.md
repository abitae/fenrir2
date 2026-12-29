# 05 — Pruebas, calidad y seguridad

## Pirámide de pruebas (offline por defecto)
- Unit: objetos de valor, impuestos, builders, validadores, catálogos, parser, estados, retry policy, expiración tokens.
- Integration (local): XSD/XSL locales, firma y verificación con certificado de test, ZIP real, HTTP mock, SOAP stub, almacén/lock fake, tiempo simulado.
- Contract: payloads, métodos, rutas, headers, body y respuestas de cada servicio; fixtures JSON/XML anonimizados con procedencia.
- Regression: un set de documentos positivos y negativos por cada regla; comparar XPath y valores semánticos, no formato de indentación. Guardar golden files sintéticos.
- E2E autorizado: pruebas con servicio BETA o validador oficial cuando exista una modalidad permitida; no existe autorización implícita para producción. Los tests de red se ejecutan por separado y requieren flags explícitos, se excluyen de `composer test`.

## Matriz inicial obligatoria
| ID | Prueba | Resultado esperado |
|---|---|---|
| QA-01 | Composer install en entorno limpio | Autoload válido y dependencias resolubles |
| QA-02 | DocumentId serie incompatible, correlativo cero | Rechazo local |
| QA-03 | RUC inválido, strings con leading zeros | Validación correcta, preservación canónica |
| QA-04 | Caracteres especiales / UTF-8 | XML escapado; XSD correcto |
| QA-05 | DTD, entidades externas, XML grande | Rechazar de forma segura |
| QA-06 | Certificado vencido/no autorizado | Fallo explícito; no envío |
| QA-07 | XML firmado alterado | Verificación falla |
| QA-08 | ZIP traversal, zip bomb, múltiples XML, nombre mismatch | Rechazo sin extracción insegura |
| QA-09 | 200/ticket, 98, 0/CDR, 99 con y sin CDR | Estado correcto y sin deducir aceptación del HTTP |
| QA-10 | 401/expiración concurrente | Renovación acotada y lock |
| QA-11 | Token de otra empresa/scope | Aislamiento y rechazo |
| QA-12 | Timeout tras submit | Reconciliation required; no reenvío automático |
| QA-13 | CDR de otro documento | No asociar ni marcar aceptado |
| QA-14 | Mismo documento en 2 workers | Una operación activa por clave |
| QA-15 | Cálculo decimal con descuentos/monedas | Totales reproducibles, diferencias explicitadas |
| QA-16 | Datos condicionales GRE de diferentes escenarios | Reglas positivas/negativas según matriz |
| QA-17 | XSD/XSL/versión de reglas no disponible | Requisito bloqueado y diagnóstico |
| QA-18 | Error en fuente de datos/JSON/SOAP | Resultado tipado, causa sin secretos |
| QA-19 | Inspección de logs | Ningún token, SOL, clave, PFX, XML sensible |
| QA-20 | Composer audit y análisis estático | Resultado registrado; bloquear fallas críticas |

## CI
- workflow local/CI con composer validate --strict, instalación reproducible, lint, PHPUnit, PHPStan y composer audit.
- Matriz PHP según baseline y versiones comprobadas; validar extensiones.
- Un error de BETA SUNAT no bloquea suite offline; test de red se reporta por separado y no se simula como aceptado.
- No acciones de CI que invoquen producción, roten credenciales o publiquen paquetes sin aprobación.
- Cobertura útil por requisito, no imponer un porcentaje vacío. Objetivo inicial sugerido: >=80% de ramas en motor de estados/decimal/validación, con casos obligatorios por regla crítica; aumentar con evidencia.
- Publicación bajo SemVer y release notes, registrar breaking changes; no publicar en Packagist sin autorización del dueño y verificación de nombre disponible.

## Modelo de amenazas
| Amenaza | Mitigación |
|---|---|
| Robo de Clave SOL/certificado | gestor de secretos, cifrado fuera de la librería, permisos, rotación |
| Cruce entre RUC | aislamiento de credenciales, storage, cache y locks por identidad de emisor |
| SSRF desde XML/WSDL/URL | red restringida y endpoints allowlist configurados de confianza, sin resolución externa XML |
| XXE/carga insegura XSL | parser seguro y recursos locales verificados; no ejecutar XSL de origen no confiable |
| ZIP malicioso | límites por bytes/ratio/entradas, rutas y nombres validados |
| Alteración de documento | firma verificada, hash de artefactos, inmutabilidad |
| Duplicidad / race | identity key, persistencia, lock y reconciliación |
| Exposición de datos en logs | redacción por defecto, artefactos privados, retention configurada |
| Dependencia comprometida | Composer audit, revisión de licencia/vulnerabilidades, versión compatible |
| Norma desactualizada | manifiesto con vigencia, revisión, hash y regresiones por versión |

## Definition of Done por sprint
- [ ] Requisitos y fuentes verificados o identificados como bloqueados.
- [ ] Implementación ejecutable; sin métodos simulados en API pública etiquetados como completos.
- [ ] Pruebas unitarias/contract/integración offline exitosas.
- [ ] PHPStan y estilo comprobados.
- [ ] Errores/estado incierto y seguridad incluidos.
- [ ] Ejemplo ejecutado con datos ficticios.
- [ ] Trazabilidad por ID y resultados anotados.
- [ ] No credenciales, no envío real, no publicación incidental.

## Gate de producción
Requiere validación oficial disponible, confirmación de esquema/catálogos/reglas vigentes, firma y certificado autorizados, contrato de red confirmado, piloto controlado aprobado por propietario del RUC, procedimiento de recuperación CDR y monitoreo. Registrar evidencias y limitaciones. Si cualquier fuente no se ha podido descargar, no etiquetar la funcionalidad correspondiente como completa/producción.
