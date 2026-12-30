# GRE 31 transportista · entregas A y B

Estado al 29/12/2026 · Pruebas locales con documentos ficticios. La [referencia de SUNAT para el SEE del contribuyente](https://cpe.sunat.gob.pe/node/116) exige contar con CDR aceptada antes del inicio del traslado. El ejemplo evalúa esa condición dentro de una simulación. Ninguna salida del laboratorio autoriza un traslado real.

## Probar desde un clon con dependencias de desarrollo

```sh
php examples/gre31-reinicio.php
php examples/gre31-cobertura.php
```

El [ejemplo de reinicio](../examples/gre31-reinicio.php) usa un certificado efímero, un cliente PSR-18 simulado y PDO SQLite. Desecha el directorio temporal al terminar. [GreLab](../tests/Support/GreLab.php) muestra cómo conectar los adaptadores y preparar las respuestas. La serie de resultados esperada es la siguiente.

| Etapa | Resultado fiscal | Acción en el ejemplo |
|---|---|---|
| TICKET_RECEIVED | UNKNOWN | Esperar y consultar el ticket |
| PROCESSING | UNKNOWN | Repetir únicamente la consulta, con límite |
| COMPLETED | ACCEPTED_WITH_OBSERVATIONS | Mostrar el aviso y habilitar la simulación |

## A · Integración en un trabajador de cola

- Configurar [CarrierService](../src/Gre/CarrierService.php) por RUC y ambiente con contexto OAuth GRE. El token debe pertenecer a ese contexto. El integrador obtiene o renueva el token fuera de la fachada. Un fallo de autenticación durante la consulta conserva el ticket.
- Usar `prepare`, `sign` y `package` para inspección local. `submit` recibe el modelo y realiza por sí mismo la validación, firma y empaquetado. El ZIP registrado es el que se envió. Volver a comprimir puede producir otros bytes.
- Inyectar [GreJournal](../src/Gre/GreJournal.php) y un bloqueo compartido. El [adaptador de referencia](../src/Gre/SqliteGreJournal.php) requiere una conexión dedicada y una ruta privada fuera del repositorio y del directorio web. La base contiene documentos y datos personales en claro. El integrador gestiona permisos, cifrado de almacenamiento, copias y retención. Para varias máquinas, implementar los contratos con transacciones y exclusión distribuidas. El bloqueo local se prueba entre procesos del mismo equipo.
- La clave primaria serializa ambiente, servicio GRE e identidad completa, incluido RUC. La primera transacción inserta SUBMITTING, XML firmado, ZIP, huellas de integridad y auditoría. Un conflicto, incluso con otros bytes, impide el POST. La llamada HTTP ocurre fuera de la transacción. La segunda escritura registra ticket y fecha de recepción junto con el cambio de estado. Las consultas conservan códigos de respuesta, resultado, ZIP de CDR y transición. Se excluyen las cabeceras, el mensaje remoto libre y las credenciales.
- `status` recupera evidencia local. `recoverCdr` consulta el ticket con `maxQueries` y `delaySeconds`. Un resultado fiscal definitivo se lee localmente. Ante caída después de reservar, timeout, ticket inválido o respuesta sin evidencia, revisar el intento y conciliar por una vía autorizada. No eliminar registros ni regenerar el ZIP para forzar otro envío.
- Una CDR con referencia ajena o respuestas incompatibles queda separada en `gre_history.quarantined_zip` si se recibió un ZIP decodificable dentro del límite. El lector exige el nombre del archivo de la muestra de laboratorio, una respuesta UBL inequívoca y referencias compatibles. Falta contrastar esas variantes y la autenticidad de las CDR con evidencia oficial. El informe de firma local cubre el XML emitido.
- Los contratos previos `SubmissionStore` y `DocumentLock` permanecen disponibles. El almacén JSON conserva estados y tickets con reemplazo mediante temporal. Para recuperar artefactos se necesita el diario. Los adaptadores en memoria se destinan a pruebas.

## B · Validación y límites

[SenderGuideLookup](../src/Validation/SenderGuideLookup.php) resuelve localmente una GRE 09 del ERP. Para una única referencia se verifica el emisor según SUN-10 y, si se proporciona lector, se cotejan los datos. Para varias se exige el lector. Se compara cada 09 con la 31 por emisor, serie y número referenciados, identidad del destinatario y extremos del traslado. La igualdad estricta de dirección, ubigeo y datos opcionales es una política conservadora del integrador. Las diferencias de representación requieren revisión. El constructor permite borradores. La validación de envío informa el número pendiente. Véanse los [casos de consolidación](../tests/Unit/Gre/CarrierConsolidationTest.php) y los [tipos de GRE de SUNAT](https://cpe.sunat.gob.pe/node/114).

El [inventario ejecutable](../examples/gre31-cobertura.php) recorre las 278 condiciones de la [matriz local](../resources/rules/gre31-matrix.json) y conserva campo, ordinal, código, severidad, escenario, fuente y fecha publicada. La vigencia requiere contrastar el original. Hay 21 condiciones con prueba local identificada, 40 de control REST y 217 pendientes de contraste o trazabilidad. Un control de presencia por sí solo no acredita todas las condiciones del campo. Se comprueba el orden de los hijos de la raíz según el constructor local. Queda pendiente el orden completo y las cardinalidades de UBL según XSD.

| Pendiente | Estado y siguiente acción |
|---|---|
| SUN-10, SUN-11 y SUN-12 | BLOCKED. Obtener originales, revisar la ausencia de 27 y 28 y ejecutar XSL y XSD oficiales contra casos positivos y negativos. |
| Autorizaciones, pagador, bienes, habilitación, subcontratación, escenarios sin 09 y mercancía extranjera | Parcial. Los modelos y la serialización cubren parte de estos datos. Cotejar las condiciones pendientes por escenario con la [normativa GRE](https://cpe.sunat.gob.pe/node/115) y la matriz original antes de habilitarlos en un canal real. |
| OPEN-02, OPEN-03 y OPEN-04 | BLOCKED. Confirmar codificación de hashZip, algoritmos XMLDSig y ambiente habilitado. El POST admite únicamente un doble que implemente OfflineGreClient. El perfil TEST_ONLY y la codificación de ejemplo son de laboratorio. |
| Certificado autorizado por tercero | BLOCKED. El flujo actual exige el certificado esperado del emisor. Falta acreditar delegación y confianza del certificado para producción. |
| Piloto | BLOCKED. Requiere las evidencias de la [sección 5 del plan](10-PLAN-MEJORA-OPEN9.md) y autorización expresa. |

### Operaciones externas

- **Evento**. Ante los supuestos de cambio de punto o transbordo previstos por SUNAT, relacionar la GRE previa en SEE-SOL y gestionar el evento antes de reanudar el traslado. Consultar los [supuestos oficiales](https://cpe.sunat.gob.pe/node/114).
- **Baja**. Revisar la causal y las dependencias de la guía antes de tramitarla. Una GRE por evento vinculada restringe la baja de la guía original. Conservar la constancia externa según la [orientación de SUNAT](https://cpe.sunat.gob.pe/node/118).
- **No conformidad**. Gestionar la discrepancia total o parcial en la opción de SEE-SOL prevista por [SUNAT](https://cpe.sunat.gob.pe/node/118). No se implementó una ruta REST para estos trámites.
