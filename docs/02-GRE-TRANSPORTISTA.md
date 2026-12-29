# 02 — Especificación funcional y técnica GRE Transportista (31)

**Objetivo del primer corte vertical:** dar soporte original a la GRE Transportista emitida desde el SEE del contribuyente. No convertir una GRE Remitente (09) cambiando el código. El remitente, transportista y destinatario tienen roles semánticos distintos.

## 1. Fuente normativa
Base: RS 123-2022/SUNAT, anexos, Anexo 14 b (estándar UBL 2.1 transportista). Aplicar modificaciones posteriores, en especial RS 108-2026/SUNAT (vigente desde 01/06/2026 según portal SUNAT), y validaciones GRE publicadas 06/11/2026. Revisar fuente íntegra y vigencia antes de transformar una fila en regla ejecutable. Ver docs/06-FUENTES-Y-TRAZABILIDAD.md.

## 2. Identidad, modelo y roles
- Tipo de documento XML: `31`.
- Raíz: `DespatchAdvice`, namespace UBL DespatchAdvice-2.
- Versión UBL: 2.1; CustomizationID: 2.0 conforme al Anexo 14 b.
- Serie SEE del contribuyente: V seguida de tres caracteres alfanuméricos; verificar validación de mayúsculas conforme a catálogo vigente. Correlativo de 1 a 8 dígitos, positivo.
- Emisor: transportista; remitente: responsable de la remisión, no reutilizar el campo «tercero» de otro documento.
- Destinatario: receptor de bienes conforme a reglas.
- El modelo puede aceptar datos condicionales, pero el validador decide si se permiten, requieren o prohíben según el escenario normativo.
- La representación impresa/QR y los procedimientos de baja/eventos se rigen por su propia normativa; no llamar RA o emitir un supuesto GRE por evento por REST sin verificar canal.

### Modelo propuesto
```text
CarrierGuide
 ├─ DocumentId: issuerRuc, code=31, series, number
 ├─ issueAt: fecha y hora local
 ├─ carrier: Party (RUC, razón social, autorización MTC u otra si aplica)
 ├─ sender: Party (documento, nombre)
 ├─ recipient: Party (documento, nombre)
 ├─ notes?: string
 ├─ relatedDocuments: RelatedDocument[] (tipo catálogo, número, emisor, descripción)
 ├─ shipment: Shipment
 │   ├─ departure / arrival: TransportAddress (ubigeo, dirección, establecimiento/geo según norma)
 │   ├─ transportDates: TransferDate/DeliveryDate según escenario
 │   ├─ weight?: Weight (decimal, unidad)
 │   ├─ packageCount?: int
 │   ├─ mainVehicle: Vehicle (placa, habilitación/TUC y datos autorizadores condicionales)
 │   ├─ secondaryVehicles: Vehicle[] (hasta 2 según Anexo 14 b; confirmar reglas vigentes)
 │   ├─ drivers: Driver[] (identificación, nombres, apellidos, licencia, rol)
 │   ├─ subcontractor?: Party
 │   └─ otherData: Datos especiales tipados sólo tras confirmar norma
 └─ items: ShipmentItem[] (cantidad decimal, unidad, descripción y códigos cuando proceden)
```
No usar `otherData` como bolsa arbitraria de XPath: cada caso nuevo tiene objeto tipado y fuente. Los nombres son parte del diseño, no campos literales de SUNAT.

## 3. Matriz inicial de trazabilidad XML
Los XPath siguientes se expresan de forma relativa a `/DespatchAdvice`. Los prefijos CBC/CAC/EXT tienen los namespaces UBL 2.1 correspondientes. M=mandatorio en la fuente citada, C=condicional; revisar cambios vigentes, no asumir que un campo C aparece siempre. RUTAS parciales requieren completar atributos, orden y cardinalidad desde fuente. Esta matriz semilla NO sustituye el anexo completo.

| ID | Dato | Ruta XPath relativa | Condición / comentario | Fuente |
|---|---|---|---|---|
| G31-001 | Versión UBL | cbc:UBLVersionID | M: 2.1 | RS123 Anexo14b #1 |
| G31-002 | Personalización | cbc:CustomizationID | M: 2.0 | #2 |
| G31-003 | Numeración | cbc:ID | M: V###-NNNNNNNN hasta 8 dígitos | #3 |
| G31-004 | Fecha emisión | cbc:IssueDate | M: YYYY-MM-DD | #4 |
| G31-005 | Hora emisión | cbc:IssueTime | M: hh:mm:ss | #5 |
| G31-006 | Tipo | cbc:DespatchAdviceTypeCode | M: 31 y atributos catálogo 01 | #6 |
| G31-007 | Observaciones | cbc:Note | C; longitud según fuente | #7 |
| G31-008 | RUC emisor | cac:DespatchSupplierParty/cac:Party/cac:PartyIdentification/cbc:ID | M; @schemeID 6 y atributos catálogo 06 | #8 |
| G31-009 | Razón social emisor | cac:DespatchSupplierParty/... | Completar ruta y condiciones con anexo | #9 y cambios |
| G31-010 | Autorización transportista, cuando proceda | cac:Shipment/cac:ShipmentStage/cac:CarrierParty/cac:AgentParty/cac:PartyLegalEntity/cbc:CompanyID | C; entidad autorizadora en atributos | #11 |
| G31-011 | Documento relacionado | cac:AdditionalDocumentReference/cbc:ID | C según operación; cardinalidad condicional | #12–15 |
| G31-012 | Tipo doc. relacionado | cac:AdditionalDocumentReference/cbc:DocumentTypeCode | C; catálogo 61 | #13 |
| G31-013 | Emisor doc. relacionado | cac:AdditionalDocumentReference/cac:IssuerParty/cac:PartyIdentification/cbc:ID | C; identificación catálogo 06 | #15 |
| G31-014 | Identidad remitente | cac:Shipment/cac:Delivery/cac:Despatch/cac:DespatchParty/cac:PartyIdentification/cbc:ID | M; revisar atributos catálogo 06 | RS108 Anexo IV #16 |
| G31-015 | Nombre remitente | cac:Shipment/cac:Delivery/cac:Despatch/cac:DespatchParty/cac:PartyLegalEntity/cbc:RegistrationName | M | RS108 #17 |
| G31-016 | Identidad destinatario | cac:DeliveryCustomerParty/cac:Party/cac:PartyIdentification/cbc:ID | M en anexo original; comprobar excepciones | RS123 #18 |
| G31-017 | Bienes | cac:DespatchLine | Orden y subnodos por anexo/escenario | RS123 #20–28 |
| G31-018 | Ubigeo partida | cac:Shipment/cac:Delivery/cac:Despatch/cac:DespatchAddress/cbc:ID | M; catálogo 13 | RS123 #29 |
| G31-019 | Dirección partida | cac:Shipment/cac:Delivery/cac:Despatch/cac:DespatchAddress/cac:AddressLine/cbc:Line | C | RS123 #30 |
| G31-020 | Ubigeo llegada | cac:Shipment/cac:Delivery/cac:DeliveryAddress/cbc:ID | C según caso | RS123 #32 |
| G31-021 | Dirección llegada | cac:Shipment/cac:Delivery/cac:DeliveryAddress/cac:AddressLine/cbc:Line | C | RS123 #33 |
| G31-022 | Placa principal | cac:Shipment/cac:TransportHandlingUnit/cac:TransportEquipment/cbc:ID | M en anexo original; validar excepciones | RS123 #35 |
| G31-023 | TUC/habilitación principal | cac:Shipment/cac:TransportHandlingUnit/cac:TransportEquipment/cac:ApplicableTransportMeans/cbc:RegistrationNationalityID | C | RS108 #36 |
| G31-024 | TUC/habilitación secundaria | cac:Shipment/cac:TransportHandlingUnit/cac:TransportEquipment/cac:AttachedTransportEquipment/cac:ApplicableTransportMeans/cbc:RegistrationNationalityID | C; vehículos secundarios | RS108 #39 |
| G31-025 | Subcontratación: RUC | cac:Shipment/cac:Consignment/cac:LogisticsOperatorParty/cac:PartyIdentification/cbc:ID | C; RS108 cambia ruta respecto del anexo original; ID de Consignment según fuente | RS108 #60 |
| G31-026 | Conductores | cac:Shipment/cac:ShipmentStage/cac:DriverPerson | Completar subnodos y atributos desde fuente vigente | RS123 Anexo14b |
| G31-027 | Peso, unidad, fecha y datos especiales | cac:Shipment/... | Completar por escenario con fuente y XSL actual | RS123/RS108 y GRE20261106 |

### Tarea obligatoria antes de implementar GRE31-02
Crear `resources/rules/gre31-matrix.csv` o JSON equivalente. Para **cada fila oficial** vigente registrar: identificador propio; número de campo; XPath completo; namespaces; orden; tipo; longitud; formato; cardinalidad; condición; catálogo; fecha de vigencia; código/error oficial si existe; fixture positivo y negativo. Incorporar todos los campos de las secciones posteriores del Anexo 14 b, aplicando las modificaciones. No extrapolar valores de remitente. Los elementos parciales de esta matriz deben quedar BLOQUEADOS hasta ser comprobados.

## 4. Casuísticas a cubrir
1. Transporte convencional con documento relacionado permitido; titular emisor transportista y remitente diferenciado.
2. Vehículo principal más unidad(es) secundaria(s) dentro del límite aplicable.
3. Conductor principal y secundarios conforme a reglas y nombres del catálogo.
4. Autorización MTC/TUC u otra habilitación cuando la operación lo exija.
5. Subcontratación: Party y nodo actualizado por RS108.
6. GRE remitente asociada (09); varias GRE 09 cuando se verifique que comparten remitente, destinatario, origen y llegada, y las demás condiciones aplicables. No agrupar referencias incompatibles.
7. Documentos aduaneros y traslados de comercio exterior (solo tras incorporar modificaciones 2026).
8. Escenarios sin detalle de bienes únicamente cuando norma permite omitirlo mediante documento relacionado. Distinguir lista ausente de vacía.
9. Casos de contingencia y baja: identificar canal/procedimiento autorizado; no automatizar por RA ni reusar factura.
10. Eventos/transbordos: consultar norma, separar GRE original de evento y no prometer emisión REST si no hay contrato habilitado.

## 5. Reglas mínimas de validación
- Validación sintáctica: RUC, doc identidad según catálogo, serie V, número, fecha/hora, formato decimal/ubigeo y caracteres permitidos.
- Coherencia: emisor RUC = identidad del documento, no confundir con remitente; documentos referenciados y sus partes compatibles.
- Condicionales: vehículo, TUC, conductor, autorizaciones, subcontratación, datos aduaneros, bienes, peso y ubicaciones únicamente según fuente vigente.
- Firma: extensión XMLDSig en lugar exigido por UBL/SUNAT, integridad posterior a firma y correspondencia del certificado autorizado. No decidir algoritmo arbitrariamente.
- ZIP: nombre canónico tipo `RUC-31-V001-125.zip`, mismo base name del XML, un XML; comprobar extensión y reglas exactas.
- Antes de iniciar traslado: no interpretar ticket como aceptación; CDR aceptada o tratamiento que proceda según norma. Las observaciones no son iguales a rechazo; procesar CDR y reglas actuales.

## 6. Pruebas del primer release
- Generar fixture mínimo convencional, CAR-001; XML válido XSD y reglas; XPath verificados.
- CAR-002: cambiar tipo a 09 debe ser imposible/validado explícitamente.
- CAR-003: serie T y código 31 => fallo antes de envío.
- CAR-004: identidad emisor/remitente en nodos separados, no intercambiados.
- CAR-005: vehículo secundario y TUC en nodo correcto.
- CAR-006: subcontratación con el XPath actualizado.
- CAR-007: referencias GRE múltiple coherentes; referencia incoherente falla.
- CAR-008: ausencia condicional permitida de bienes vs ausencia no permitida, con fuente.
- CAR-009: XML con tildes y ampersand, firma íntegra, validación negativa si alterado.
- CAR-010: mock REST 200/ticket, 98, 0/CDR, 99/CDR, 99/sin CDR, 401, 422, 500, timeout.
- CAR-011: descarga de CDR con identidad incorrecta debe fallar sin marcar aceptado.
- CAR-012: documento mutado tras firma o ZIP manipulado debe detectarse.
- CAR-013: probar con herramienta de validación SUNAT autorizada y guardar evidencia saneada. El resultado no exime validaciones de servidor.

No utilizar XML de clientes reales sin autorización. Fixtures sintéticos; certificados exclusivos de pruebas; excluir datos reales.
