# 08 — Consulta integrada, SIRE y otras capacidades posteriores

## Consulta integrada
Usar token separado (clientesextranet), con grant_type client_credentials según manual de consulta integrada de 2018; confirmar acceso y alcance en portal vigente.

```http
POST https://api.sunat.gob.pe/v1/contribuyente/contribuyentes/{rucConsultante}/validarcomprobante
Authorization: Bearer <token>
Content-Type: application/json
```
Datos referenciales: numRuc del emisor, codComp, numeroSerie, numero, fechaEmision dd/mm/yyyy, monto total para comprobante electrónico según especificación. Respuesta success/message/data.estadoCp/estadoRuc/condDomiRuc/observaciones/errorCode. No confundir RUC consultante de URL con RUC del emisor del comprobante. Verificar tipos, mayúsculas exactas y catálogo vigente. Una consulta de validez no es recuperación de CDR.

## SIRE
- RVIE Ventas y RCE Compras son módulos separados, aunque compartan OAuth, periodos y tickets.
- Usar manuales actuales v32 ventas/v29 compras (12/10/2026 según publicación); no basarse en v22 adjunto.
- RVIE: código de libro 140000 según manual vigente; RCE requiere confirmar código, fases y endpoints exactos en su manual.
- En v32 de ventas se indica alcance Desktop para las credenciales de API; llamadas desde backend, no navegador. Verificar en ambos manuales/menú SOL.
- Contrato acceso token con clientessol, grant_type=password, scope https://api-sire.sunat.gob.pe, client_id/secret y credenciales SOL; cache separado del resto.

### Casos de uso
1. Consultar periodos disponibles.
2. Solicitar descarga de propuesta, conservar ticket, consultar terminado, descargar archivos y partes.
3. Importar y parsear sin modificar propuesta remota; conciliar con sistema local (base imponible, impuesto, moneda, tipo cambio, fecha, identificación, CAR si aplica).
4. Mostrar inconsistencias y decisiones; aceptar, complementar o reemplazar sólo mediante acción aprobada, según fase, estructura archivo y validaciones.
5. Registrar preliminar según contrato, confirmar estado. No tratar preliminar como registro final; confirmar proceso y canal oficial permitido.
6. Descarga de constancia, archivos posteriores, ajustes e inconsistencias; operaciones irreversible con confirmación explícita.

### TUS
Los manuales SIRE describen importación con protocolo resumable TUS y el manual de ventas vigente instruye cliente Java. Definir `SireUploadGateway` y un adaptador a servicio externo (Java) en módulo futuro, sin afirmar que un cliente PHP genérico es equivalente. SIRE no debe ser dependencia de la emisión GRE/CPE. Considerar upload resume, chunks, metadata exacta, 401/403/422 y reconciliación. Validar cliente, versión y estructura de archivos oficiales antes de subir.

### Límites
No aceptar/reemplazar/eliminar/generar registros ni realizar consultas a cuentas reales sin autorización y control de identificación. Los tests usan fixtures. SIRE no reemplaza motor tributario ni evidencia de CDR.

## Representación / QR y eventos
PDF/HTML para consumo humano con campos mínimos, leyendas y QR conforme al perfil específico; confirmar especificaciones y método QR vigentes, no extrapolar de facturas a GRE. Una GRE por evento y baja se deben tratar de acuerdo con el canal oficial permitido; si REST no está habilitado, proporcionar integración de workflow y aviso al operador, sin inventar endpoint ni automatizar portal.
