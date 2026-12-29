# 04 — Motor tributario y CPE

## Objetivo
La librería debe encargarse de la generación y validación, y permitir cálculo tributario determinista. No convertir cada setter en lógica fiscal implícita difícil de auditar. Mantener responsabilidad del integrador sobre la clasificación de la operación y reglas legales aplicables.

## Documentos
| Tipo | Serie orientativa SEE contribuyente | Estándar/perfil | Flujo inicial |
|---|---|---|---|
| 01 Factura | Fxxx | UBL 2.1 | SOAP, CDR |
| 03 Boleta | Bxxx | UBL 2.1 | Modalidad aplicable: resumen/individual según fuente |
| 07 Nota crédito | Serie según comprobante/modo | UBL 2.1 | Referencia, motivo y modalidad |
| 08 Nota débito | Serie según comprobante/modo | UBL 2.1 | Referencia, motivo y modalidad |
| RC Resumen diario | RC-fecha-secuencial | Perfil oficial vigente | Ticket |
| RA Baja | RA-fecha-secuencial | Perfil oficial vigente | Ticket |
| 20/40 y RR | Revisar perfil y series | Verificar XSD/catálogos correspondientes | Según contrato |

Nunca inferir que todas las UBL 2.1 tienen misma personalización ni mismas reglas. Para RC se publica guía 2.0; confirmar XSD y estructura real de cada artefacto.

## Motor decimal
- Objetos de valor para moneda, cantidad, precio unitario, base, tasa, impuesto, monto.
- Determinar escala de entrada, precisión durante cálculo y redondeo por campo/regla. Los límites se extraen de guías oficiales y validaciones, no de una sola decisión global.
- Motor de cálculo puro recibe TaxContext (fecha, operación, clasificaciones, moneda, configuración normativa) y devuelve breakdown auditable: base por ítem, descuentos, cargos, impuestos, totales, redondeo y referencias.
- Separar precio con impuesto y valor sin impuesto; prohibir mezcla silenciosa.
- Validar conciliación entre detalle y cabecera; reportar diferencias exactas y tolerancia autorizada por regla.
- No sumar operaciones gratuitas a importes por cobrar. Mantener bases informativas conforme norma.
- No hardcodear tasa fiscal universal para todas las empresas y fechas.
- Datos de cuenta bancaria, detracción, anticipos y pago a crédito requieren reglas y nodos específicos.
- Cada impuesto/calificación y código de afectación con fuente, versión y fechas de vigencia.

## Casos funcionales y de regresión
1. Operación interna gravada con valores de detalle coherentes.
2. Exonerada, inafecta, gratuita y exportación (cada una con reglas distintas).
3. Descuentos por ítem y globales con distribución coherente según normativa.
4. IGV según tasa/configuración aplicable; otros tributos ISC, ICBPER, IVAP donde proceda.
5. Montos anticipados, detracciones, percepciones y retenciones; cada mecanismo con contexto y validación separada.
6. Moneda extranjera y decimales.
7. Forma de pago contado/crédito; cuotas y conciliación de saldo.
8. Nota de crédito/debito con referencia al documento, motivo válido, valor y tipo de documento modificado.
9. Rechazos y duplicidades: no reutilizar número rechazado sin analizar el procedimiento normativo por tipo.
10. Resúmenes y baja: alcance por modalidad, fecha, número de líneas/vigencia y tipo de operación confirmados, no asumir límites históricos.

## API orientativa
```php
$calculation = $taxEngine->calculate($saleInput, $taxContext);
$invoice = $invoiceFactory->fromCalculation($identity, $saleInput, $calculation);
$report = $validators->validate($invoice, $rules);
```
No aceptar subtotales del integrador como válidos sin comprobación. Permitir importar datos calculados externamente solo con política explícita y validación.

## Entrega
- XML sin firmar y XML firmado individualmente.
- CDR y respuesta interpretada.
- Representación PDF/HTML posteriormente; PDF no reemplaza XML/CDR.
- QR según la norma del documento exacto. No reutilizar QR de factura en GRE.
- API de consulta por tipo; no asumir que `getStatusCdr` admite todas las boletas y guías.
