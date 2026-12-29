# Trazabilidad Open9 CPE

Estados: NOT_STARTED, BLOCKED, IN_PROGRESS, IMPLEMENTED_OFFLINE, VERIFIED_CHANNEL.

| Requisito | Fase | Perfil | Fuente | Clase / test | Estado |
|---|---|---|---|---|---|
| CORE identidad | 1 | todos | catálogo 01/06 | DocumentId, ProfileId, MasterCoreTest | IMPLEMENTED_OFFLINE |
| GRE31 XML | 2 | 31 | SUN-10 | CarrierGuideXmlBuilder, CarrierGuideXmlTest | IMPLEMENTED_OFFLINE |
| GRE31 XSD | 2 | 31 | SUN-12 | XmlSchemaValidator | BLOCKED |
| GRE31 REST | 4 | 31 | SUN-13/14 | GreGatewayTest | IMPLEMENTED_OFFLINE |
| GRE31 canal real | 4 | 31 | OPEN-04 | — | BLOCKED |
| Firma XMLDSig | 3 | compartido | SUN-03 Firma | XmlSigner, SignatureAndZipTest | IMPLEMENTED_OFFLINE |
| Perfil firma SUNAT | 3 | compartido | OPEN-03 | SignatureProfile | BLOCKED |
| ZIP seguro | 3 | compartido | SUN-03 General | ZipInspector | IMPLEMENTED_OFFLINE |
| GRE09 | 5 | 09 | SUN-10 | SenderGuideXmlTest | IMPLEMENTED_OFFLINE |
| Motor decimal | 6 | 01/03 | SUN-03 cat. 05/07 | TaxEngineTest | IMPLEMENTED_OFFLINE |
| Factura crédito | 7 | 01 | SUN-03 FormaPago | InvoiceAndNotesTest | IMPLEMENTED_OFFLINE |
| Boleta identidad | 7 | 03 | SUN-03 Boleta campo 16 M | InvoiceValidator | IMPLEMENTED_OFFLINE |
| Boleta umbral 700 individual | 7 | 03 | no está en Boleta2_0 | — | BLOCKED |
| RC umbral 700 | 8B | RC | SUN-03 Resumen Diario campo 10 | DailySummaryValidator | IMPLEMENTED_OFFLINE |
| NC/ND | 8A | 07/08 | SUN-03 cat. 09/10 | CreditNote, AdjustmentLedger | IMPLEMENTED_OFFLINE |
| RA XPath | 8B | RA | SUN-03 Comunicación de Baja | VoidedDocumentsXmlBuilder | IMPLEMENTED_OFFLINE |
| Retención dominio | 8C | 20 | SUN-03 Retenciones1_0, cat. 23 | RetentionValidator | IMPLEMENTED_OFFLINE |
| Retención XML | 8C | 20 | SUN-05 | RetentionXmlBuilder | BLOCKED |
| Percepción dominio | 8C | 40 | SUN-03 Percepciones1_0, cat. 22 | PerceptionValidator | IMPLEMENTED_OFFLINE |
| Percepción XML | 8C | 40 | SUN-05 | PerceptionXmlBuilder | BLOCKED |
| RR | 8C | RR | SUN-03 Resumen de reversiones | ReversionDocumentsXmlBuilder | IMPLEMENTED_OFFLINE |
| Consulta integrada | 9 | QUERY | SUN-19 2018 | IntegratedQueryClient | IMPLEMENTED_OFFLINE |
| QR/PDF | 9 | REPORT | perfil no descargado | HtmlRepresentation | BLOCKED |
| SIRE RVIE/RCE | 10A | SIRE | SUN-16/17 | BookCode, SireGateway | IMPLEMENTED_OFFLINE |
| SIRE TUS | 10A | SIRE | SUN-16 Java | ExternalTusUploadGateway | BLOCKED |
| Laravel | 10B | adaptador | prompt maestro | Open9CpeAdapter | IMPLEMENTED_OFFLINE |
| Plazos RS 048 | 8B | CPE | SUN-23 | STATUS | BLOCKED |
| hashZip | 4 | GRE | OPEN-02 | HashEncoding | BLOCKED |

Ninguna fila VERIFIED_CHANNEL: no hubo emisión oficial autorizada.
