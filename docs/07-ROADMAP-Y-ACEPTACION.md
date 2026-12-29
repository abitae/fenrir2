# 07 — Roadmap de 12 sprints y criterios de aceptación

Los sprints son etapas técnicas, no estimaciones de días. Cerrar sólo con evidencia; si una fuente crítica falta, registrar bloqueo y avanzar únicamente en trabajo independiente.

| Sprint | Objetivo | Entregables verificables | Dependencias |
|---|---|---|---|
| 0 | Fundaciones | composer.json, PSR-4, CI, ADR, manifiesto y pruebas mínimas | Ninguna |
| 1 | Núcleo de documentos | DocumentId, Party, Address, Decimal, Clock, resultados, contratos | 0 |
| 2 | UBL y GRE Transportista | Modelo CarrierGuide, matriz 31 completa, XML builder independiente, validadores XSD/reglas | 1, SUN08–12 |
| 3 | Firma y ZIP | XMLDSig, verificación, nombre, seguridad ZIP, SHA-256, fixtures | 2, firma y contratos verificados |
| 4 | REST GRE31 | OAuth, envío, ticket, CDR, estados, reintentos seguros, mocks y demo | 2–3, SUN13/14 |
| 5 | GRE Remitente | 09, reglas específicas, regresión 31, perfiles especiales verificados | 2–4 |
| 6 | Motor decimal y tributario | Operaciones, cálculos verificables, totales y redondeos por regla | 1, SUN03–05 |
| 7 | Factura y boleta | 01/03 UBL, SOAP, CDR, notas de compatibilidad de modalidad | 3,6 |
| 8 | Notas y documentos auxiliares | 07/08, RC/RA, 20/40/RR según requisitos verificados | 7 |
| 9 | Consultas y reportes | Consulta integrada, recuperación aplicable, PDF/HTML/QR correctos | 4,7,8 |
| 10 | SIRE y adaptador Laravel | RVIE/RCE, TUS como contrato externo, integración multiempresa, ejemplos | 9, SUN16/17 |
| 11 | Hardening y publicación | Security review, docs, suite de regresión, release candidata y piloto aprobado | Todos |

## Gates clave

### Sprint 0 (CORE-01, QUALITY-01)
- [ ] `composer validate --strict` exitoso.
- [ ] `composer install` obtiene dependencias decididas, no Greenter.
- [ ] Namespace Open9\\Cpe\\ funciona.
- [ ] README actualizado: cómo ejecutar test/analyse/lint.
- [ ] CI offline, PHP baseline, dependencias/licencias, fuentes con estado real.
- [ ] No código fiscal inventado, no credenciales reales.

### Sprints 1–2 (CORE-02/03, XML-01/02, GRE31-01/02)
- [ ] Código 31/serie V, partes y datos separados.
- [ ] Matriz normativa de GRE31 completa con cambios de 2026.
- [ ] XML original, bien formado, namespaces correctos, XSD y reglas locales.
- [ ] Fixtures de transporte estándar, vehículos auxiliares, condicionales y subcontratación.
- [ ] Regla no comprobada bloqueada; XPath comprobados y pruebas negativas.
- [ ] XML sin firmar disponible como operación independiente.

### Sprints 3–4 (SIGN-01, ZIP-01, GRE31-03)
- [ ] Perfil de firma confirmado, certificado de prueba, XML firmado verificable.
- [ ] ZIP de un XML, identidad y hash correctos, límites y protección ZIP.
- [ ] OAuth conforme a contrato, cache por empresa/scope, renovación probado con mocks.
- [ ] Gateway REST con tests 98, 0, 99, CDR inconsistente, 401/422/500/timeout.
- [ ] Persistencia opcional y lock como contratos; ejemplo de orquestación crash-safe.
- [ ] XML/CDR y QR/representación solo si especificación verificada; sin bloqueo indefinido del caller.
- [ ] Validación oficial disponible y evidencia saneada antes de release que declare «GRE31 operativo». Piloto de producción separado y autorizado.

### Sprints 5–8
- [ ] GRE09 no modifica semántica de GRE31.
- [ ] Casos tributarios reproducibles sin float; entradas y totales validados.
- [ ] Factura/boleta/notas/RC/RA y retención/percepción según perfiles confirmados.
- [ ] SOAP y recuperación CDR por modalidad; errores y límites normativos versionados.
- [ ] Pruebas regresión nuevas y antiguas pasan.

### Sprints 9–11
- [ ] Consulta integrada interpreta estado de documento separado de éxito HTTP.
- [ ] PDF/QR no sustituye XML/CDR; verificar especificaciones.
- [ ] SIRE distingue propuesta/preliminar/registro, operaciones mutantes con consentimiento.
- [ ] Laravel multiempresa y colas sin acoplar core.
- [ ] Security review, auditoría dependencias, docs, licencias, release notes.
- [ ] Publicación Composer por aprobación explícita, no automática.

## Formato de reporte de fin de sprint
```text
Sprint:
Requisitos incluidos:
Cambios y decisiones ADR:
Fuentes verificadas (ID, hash, vigencia):
Pruebas ejecutadas y resultado:
Criterios de aceptación satisfechos:
Criterios bloqueados (causa y acción):
Riesgos / limitaciones:
Siguiente sprint sugerido:
```

No confundir nombre de clase creado con requisito implementado. Registrar avances reales en `docs/STATUS.md` (crear en Sprint 0).
