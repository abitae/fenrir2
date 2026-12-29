# 03 — Protocolos, autenticación, firma y estados

## 1. Separación de servicios
| Servicio | Protocolo | Credenciales / alcance |
|---|---|---|
| CPE directo SEE contribuyente | SOAP / WS-Security | RUC + usuario SOL, password SOL; certificado para firma separadamente |
| GRE 09/31 | REST | OAuth flujo password, clientessol, scope API CPE |
| Consulta integrada | REST | OAuth client_credentials, clientesextranet, scope de consulta |
| SIRE | REST | OAuth password, clientessol, scope API SIRE |
| OSE (si aplicable a CPE) | Adaptador | contrato/URL autorizado por OSE |

No compartir tokens entre servicios, ambientes, cuentas, RUC o scopes. GRE no se envía a OSE por defecto. Los mecanismos de autenticación históricos deben contrastarse con manuales oficiales actuales antes de activarlos.

## 2. OAuth GRE
Endpoint referencial confirmado por manual de servicios GRE:
```http
POST https://api-seguridad.sunat.gob.pe/v1/clientessol/{client_id}/oauth2/token/
```
Cuerpo como formulario según manual: grant_type=password; scope=https://api-cpe.sunat.gob.pe; client_id; client_secret; username=RUC concatenado con usuario SOL; password=clave SOL. Hay divergencia entre el encabezado JSON y cuerpo formulario en manual histórico: utilizar contrato HTTP verificado y documentar discrepancia; candidato razonable x-www-form-urlencoded, sin declararlo probado. Respuesta access_token/token_type/expires_in.

- No asumir expiración fija de una hora: utilizar expires_in, margen configurable y reloj inyectado.
- Cache con clave namespace/servicio/ambiente/RUC/identidad cliente/scope (sin secreto).
- Lock al renovar para evitar estampida. Token/secret no se loguean.
- Un 401 de consulta permite refresco y reintento acotado. Para envío, analizar si se rechazó antes de procesarse; nunca reenviar automáticamente si hay incertidumbre.

## 3. GRE REST
Contrato contrastado con manual de URL GRE (descargar Excel vigente para confirmar) y referencia pública OpenAPI de Greenter sólo como corroboración secundaria de API, no como código.

```http
POST https://api-cpe.sunat.gob.pe/v1/contribuyente/gem/comprobantes/{ruc}-{tipo}-{serie}-{numero}
Authorization: Bearer <token>
Content-Type: application/json
Accept: application/json
```

```json
{
  "archivo": {
    "nomArchivo": "RUC-31-V001-125.zip",
    "arcGreZip": "<base64 del ZIP exacto>",
    "hashZip": "<SHA-256 del ZIP exacto, codificación a confirmar>"
  }
}
```

La palabra RUC es un placeholder de 11 dígitos, no un valor real. Nombre y URL deben corresponder al DocumentId. Calcular el hash sobre bytes ZIP originales, no sobre XML ni sobre string Base64. No cambiar la codificación exacta del hash sin comprobar contrato oficial y fixture aceptado (probar con mock y, si autorizado, en mecanismo de validación permitido). Respuesta 200: almacenar numTicket y fecRecepcion; ticket no es CDR.

```http
GET https://api-cpe.sunat.gob.pe/v1/contribuyente/gem/comprobantes/envios/{numTicket}
Authorization: Bearer <token>
```

| codRespuesta | CDR | Acción |
|---|---|---|
| 98 | Todavía no disponible | Programar siguiente consulta, persistir trabajo |
| 0 | Esperar arcCdr si indCdrGenerado lo indica | Decodificar, verificar identidad, interpretar CDR |
| 99 | Puede haber CDR | Si hay CDR analizarla; si no, conservar error oficial y clasificar |
| otro / cuerpo inválido | Indeterminado | No afirmar aceptación; preservar evidencia y escalar |

No codificar como «rechazado definitivo» todo 99 sin analizar si existe CDR. Tratar respuestas incompletas o contradictorias como estado desconocido.

## 4. Respuestas normalizadas
Estado de workflow local: DRAFT / PREPARED / VALIDATED / SIGNED / PACKAGED / SUBMITTING / TICKET_RECEIVED / PROCESSING / RECONCILIATION_REQUIRED / COMPLETED.

Resultado fiscal separado: UNKNOWN / ACCEPTED / ACCEPTED_WITH_OBSERVATIONS / REJECTED / CANCELLED_CONFIRMED. No equiparar workflow COMPLETED a ACCEPTED. CDR contiene respuesta del receptor; conservar código, descripción y observaciones. Si no hay CDR, disponer de error de canal pero no inventar resultado fiscal. Para OSE, reglas y CDR según autorización aplicable.

Modelo de intentos: intentoId, documentId, hash, servicio, ambiente, timestamp, id de correlación, estado HTTP/SOAP, ticket si hay, clasificación de falla, referencia a artefactos, siguiente consulta, no secretos.

### Política de errores
| Señal | Interpretación | Política |
|---|---|---|
| Error validación local | Datos inválidos | Sin red, mostrar path y regla |
| HTTP 400/422 | Petición o validación del receptor | Capturar mensaje; corregir antes de decidir reenvío |
| 401/403 | Credencial/permiso o expiración | Renovar cuando procede; 403 escalar; no reenviar a ciegas |
| 429 | Límite de solicitudes | Respetar Retry-After si disponible |
| 500/503 | Falla remota | Consultas seguras: backoff; envío: estado incierto si alcanzó receptor |
| Timeout/rotura conexión | Recepción desconocida | Conciliar primero; bloquear duplicidad |
| CDR rechazo | Resultado tributario | Registrar, corregir según tipo/norma; no sobreescribir documento firmado |
| CDR con observaciones | Documento aceptado con observaciones | Alertar y conservar |
| CDR de otro RUC/número | Inconsistencia | Rechazar asociación, escalar y mantener desconocido |

Política de polling configurable, con jitter, backoff y máximo de intentos/tiempo por trabajo. No inventar SLA SUNAT. La aplicación decide próxima ejecución y bloquea traslado si no recibe aceptación exigida.

## 5. Firma y validación
1. Validar DTO y reglas de negocio.
2. Generar XML original UTF-8 en orden UBL. Validar XSD conforme al perfil; plantilla puede requerir espacio de firma según contrato.
3. Firmar XML con biblioteca madura y estándar XMLDSig. Seleccionar métodos de digest, canonicalización, transform y perfil de certificado mediante fuente vigente; no inferir por el ejemplo histórico.
4. Validar XML firmado contra esquema/reglas y verificar firma e integridad.
5. Generar ZIP y hash, preservar bytes inmutables.
6. Guardar artefactos en el integrador antes de enviar, con permisos privados.
7. Verificar CDR contra documento y, cuando proceda, firma/cadena de confianza. No alterar bytes.

PFX/PEM/clave privada son secretos. Inyectar SigningIdentity desde almacenamiento seguro; pasar contenido en memoria cuando posible y eliminar temporales de forma segura. Certificado vencido o incoherente con emisor/autorización debe bloquear.

## 6. SOAP CPE
```text
BETA https://e-beta.sunat.gob.pe/ol-ti-itcpfegem-beta/billService?wsdl
PROD https://e-factura.sunat.gob.pe/ol-ti-itcpfegem/billService?wsdl
Consulta https://e-factura.sunat.gob.pe/ol-it-wsconscpegem/billConsultService?wsdl
```

Verificar WSDL y servicio de retención/percepción a su fecha, modalidad y credencial. No usar SOAP de guías del manual 2021.

| Método | Uso |
|---|---|
| sendBill | Comprobante individual, CDR ZIP si se procesa |
| sendSummary | Resúmenes y comunicaciones autorizadas, ticket |
| getStatus | Resultado de ticket de operaciones asincrónicas |
| getStatusCdr | Recuperación para tipos admitidos (contrato WSDL vigente) |
| sendPack | Verificar soporte actual por modalidad y tipo antes de ofrecer |

Separar `getStatus` SOAP de consulta del ticket GRE REST. Serializar WS-Security UsernameToken conforme a WSDL/manual vigente, sin imprimir headers. Prohibir deshabilitar validación de TLS, incluso para BETA salvo infraestructura explícitamente controlada de mocks.

## 7. CDR y archivos
- Validar Base64 estrictamente; ZIP con tamaño máximo, entradas limitadas, rutas seguras, sin sobrescritura, sin extracción arbitraria.
- Preservar ZIP original y XML de CDR de respuesta; verificar patrón de nombre y referencia del documento, no solamente nombre del archivo.
- Parser consciente de namespaces UBL ApplicationResponse y variantes efectivamente documentadas.
- Estados de la respuesta verificables por code, notes, document reference; no depender de texto localizado.
- Correlación por identidad y, cuando exista, hash de envío. Proteger contra CDR duplicadas.
- Logs estructurados, redacción de datos y auditoría. Guardar únicamente metadatos necesarios en logs; XML y CDR en storage privado.
