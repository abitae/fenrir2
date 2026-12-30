# Open9 CPE · Trabajo pendiente

El avance verificado figura en [STATUS](STATUS.md) y [TRACEABILITY](TRACEABILITY.md). El plan conserva solo el trabajo pendiente. La referencia técnica para los contratos de prueba es [Greenter, revisión 103b314](https://github.com/thegreenter/greenter/tree/103b31453a66213ad556049ebcb4809d6dadcee0/packages/ws/src/Resources/wsdl).

## Validación por perfil

| Fase | Pendiente | Evidencia para cerrar |
|---|---|---|
| 0–4 | Restablecer SUN-03, 04, 05, 10, 11, 12 y 14. Los siete archivos respondieron HTTP 403. | Comprobar hashes al descargar, fechas de aplicación, dependencias locales y casos válidos e inválidos con XSD y XSL. |
| 2–5 | Revisar matrices 09 y 31, campos 27 y 28 de 31, licencias, bienes, autorizaciones, consolidación y escenarios especiales. | [Inventario de 31](../examples/gre31-cobertura.php), contraste de cada condición contra SUN-10 y evidencia de controles remotos. |
| 3–4 | Resolver OPEN-02, OPEN-03 y OPEN-04. | Perfil de firma y confianza, delegación, codificación de hashZip y ambiente documentados y verificados con muestra autorizada. |
| 6 | ISC, ICBPER, anticipos, gratuidad, detracciones y descuentos por perfil. | Calendario y reglas oficiales de cálculo, casos de frontera, documentos históricos y reconciliación con los totales emitidos. |
| 7–8 | Validar WSDL oficiales de emisión y consulta, modalidad de boleta, OSE, vigencias históricas de bajas, campos de RC, bajas y catálogos por vigencia. | Pruebas de contrato, constancias oficiales autorizadas, catálogos 10, 11 y 51 y fechas verificadas. Revisar [cambios 2027](https://cpe.sunat.gob.pe/cambios-para-2027). |
| 8C | XML de retenciones 20 y percepciones 40. | Esquemas, espacios de nombres, reglas, servicio y vigencia específicos. No derivarlos de la factura. |
| 9 | QR, PDF y entrega privada. | Especificación y ejemplos oficiales por perfil, custodia y control de acceso. |
| 10A | Resolver filtros RCE, formatos de archivo, inconsistencias y constancias. Verificar TUS Java, complemento y reemplazo. Contrastar la constancia final después del preliminar. | Conciliación por archivo y pruebas específicas con [manuales de SUNAT](https://cpe.sunat.gob.pe/node/148). Requerir consentimiento para cada mutación. |
| 10B | Probar adaptadores de colas y bloqueo distribuido del ERP. | Recuperar tras caída en múltiples nodos y probar aislamiento de credenciales, archivos y operaciones. |

## Aceptación y entrega

1. **Prueba de canal.** Solo con autorización explícita y ambiente confirmado para el servicio. Registrar versión del código, perfil, escenario, ambiente, fuentes, marcas de tiempo, identificador saneado de intento, huellas de artefactos, estado, resultado fiscal, observaciones y revisión responsable. Mantener XML, ZIP y CDR reales fuera del repositorio. Un simulador o una Beta de otro servicio no acredita el canal.
2. **Piloto y operación.** Acordar por perfil correlativos, custodia y renovación de certificados, entrega y conservación, alertas por pendientes, conciliación manual y restauración de respaldo. Si falla el piloto, detener nuevos envíos, preservar artefactos y resolver los pendientes antes de reanudar. Producción y publicación en Packagist requieren autorizaciones independientes.

Registrar avances en [STATUS](STATUS.md) y [TRACEABILITY](TRACEABILITY.md). Usar `VERIFIED_CHANNEL` únicamente para el perfil, escenario y ambiente respaldados por evidencia. La primera decisión de lanzamiento se toma sobre GRE 31 por separado.
