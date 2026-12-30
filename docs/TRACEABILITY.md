# Trazabilidad Open9 CPE

Estados: NOT_STARTED, BLOCKED, IN_PROGRESS, IMPLEMENTED_OFFLINE, VERIFIED_CHANNEL.

| Requisito | Fase | Perfil | Fuente | Clase / test | Estado |
|---|---|---|---|---|---|
| CORE identidad | 1 | todos | catálogo 01/06 | DocumentId, ProfileId, MasterCoreTest | IMPLEMENTED_OFFLINE |
| GRE31 XML | 2 | 31 | SUN-10 | CarrierGuideXmlBuilder, CarrierGuideXmlTest | IMPLEMENTED_OFFLINE |
| GRE31 XSD | 2 | 31 | SUN-12 | XmlSchemaValidator | BLOCKED |
| GRE31 REST | 4 | 31 | SUN-13/14 | GreGatewayTest | IMPLEMENTED_OFFLINE |
| GRE31 canal real | 4 | 31 | OPEN-04 | — | BLOCKED |
| GRE31 error incierto | 4 | 31 | Manual GRE / contrato vigente pendiente de evidencia viva | GreGateway, GreOrchestrator, GreGatewayTest | IMPLEMENTED_OFFLINE |
| Firma XMLDSig | 3 | compartido | SUN-03 Firma | XmlSigner, SignatureAndZipTest | IMPLEMENTED_OFFLINE |
| Perfil firma SUNAT | 3 | compartido | OPEN-03 | SignatureProfile | BLOCKED |
| ZIP seguro | 3 | compartido | SUN-03 General | ZipInspector | IMPLEMENTED_OFFLINE |
| GRE09 | 5 | 09 | SUN-10 | SenderGuideXmlTest, GreRecoveryTest | IMPLEMENTED_OFFLINE |
| Motor decimal | 6 | 01/03 | SUN-03 cat. 05/07 | TaxEngineTest | IMPLEMENTED_OFFLINE |
| Factura crédito | 7 | 01 | SUN-03 FormaPago | InvoiceAndNotesTest | IMPLEMENTED_OFFLINE |
| TaxTotal mixto CPE | 7 | 01/03/07/08 | SUN-03 CPE vigente; XSD local pendiente | TaxXmlSupport, InvoiceAndNotesTest | IMPLEMENTED_OFFLINE |
| Boleta identidad | 7 | 03 | SUN-03 Boleta campo 16 M | InvoiceValidator | IMPLEMENTED_OFFLINE |
| Boleta umbral 700 individual | 7 | 03 | no está en Boleta2_0 | — | BLOCKED |
| RC umbral 700 | 8B | RC | SUN-03 Resumen Diario campo 10 | DailySummaryValidator | IMPLEMENTED_OFFLINE |
| NC/ND | 8A | 07/08 | SUN-03 cat. 09/10 | CreditNote, DebitNote, SqliteAdjustmentLedger, InvoiceAndNotesTest | IMPLEMENTED_OFFLINE |
| RA XPath | 8B | RA | SUN-03 Comunicación de Baja | VoidedDocumentsXmlBuilder | IMPLEMENTED_OFFLINE |
| Retención dominio | 8C | 20 | SUN-03 Retenciones1_0, cat. 23 | RetentionValidator | IMPLEMENTED_OFFLINE |
| Retención XML | 8C | 20 | SUN-05 | RetentionXmlBuilder | BLOCKED |
| Percepción dominio | 8C | 40 | SUN-03 Percepciones1_0, cat. 22 | PerceptionValidator | IMPLEMENTED_OFFLINE |
| Percepción XML | 8C | 40 | SUN-05 | PerceptionXmlBuilder | BLOCKED |
| RR | 8C | RR | SUN-03 Resumen de reversiones | ReversionDocumentsXmlBuilder | IMPLEMENTED_OFFLINE |
| Consulta integrada | 9 | QUERY | SUN-19 2018 | IntegratedQueryClient, OAuthTokenProvider, QuerySireAndReportTest | IMPLEMENTED_OFFLINE |
| QR/PDF | 9 | REPORT | perfil no descargado | HtmlRepresentation | BLOCKED |
| SIRE RVIE/RCE | 10A | SIRE | SUN-16/17 | BookCode, SireGateway | IMPLEMENTED_OFFLINE |
| SIRE TUS | 10A | SIRE | SUN-16 Java | ExternalTusUploadGateway, cliente Java pendiente | IN_PROGRESS |
| Laravel | 10B | adaptador | prompt maestro | Open9CpeAdapter | IMPLEMENTED_OFFLINE |
| Bajas en SEE del contribuyente desde 2027 | 8B | CPE | [RS 048, art. 14 modificado](https://www.sunat.gob.pe/legislacion/superin/2026/000048-2026.pdf), [RS 143](https://www.sunat.gob.pe/legislacion/superin/2026/000143-2026.pdf) | VoidingWindow, InvoiceAndNotesTest, régimen histórico pendiente | IN_PROGRESS |
| hashZip | 4 | GRE | OPEN-02 | HashEncoding | BLOCKED |
| SOAP billService | 7 | CPE | SUN-06, WSDL oficial pendiente | SunatSoapGatewayTest, WSDL local de referencia probado sin red | IN_PROGRESS |
| Validación de valores y atributos | 2 | 31 | SUN-10 | MatrixXPathValidator, CarrierConsolidationTest, [inventario de 278 condiciones](../examples/gre31-cobertura.php) | IN_PROGRESS |
| Consolidación de guías | 2 | 31/09 | [SUNAT, tipos de GRE](https://cpe.sunat.gob.pe/node/114) | SenderGuideLookup, CarrierGuideValidator, CarrierConsolidationTest | IMPLEMENTED_OFFLINE |
| Reenvíos y CDR contradictoria | 4 | 31 | ADR-005/006 | GreOrchestrator, CdrParser, GreGatewayTest, GreRecoveryTest | IMPLEMENTED_OFFLINE |
| Firma y paquete de resúmenes | 8B/8C | RC/RA/RR | SUN-03, esquemas pendientes | SummaryXml, XmlSigner, ArchiveBuilder, SoapWorkflowTest | IMPLEMENTED_OFFLINE |
| Persistencia de estados | 4/11 | todos | ADR-005 / contrato SubmissionStore | FileSubmissionStore, FileSubmissionStoreTest | IMPLEMENTED_OFFLINE |
| A · Reserva y evidencia | 1/4 | GRE | ADR-005 | GreJournal, SqliteGreJournal, FileDocumentLock, GreRecoveryTest | IMPLEMENTED_OFFLINE |
| A · Recuperación local y consulta limitada | 4 | 31 | ADR-005/006 | CarrierService, GreAttempt, [ejemplo](../examples/gre31-reinicio.php) | IMPLEMENTED_OFFLINE |
| B · Firma vinculada al certificado y perfil | 3 | TEST_ONLY | OPEN-03 | SignatureVerifier, SignatureAndZipTest | IMPLEMENTED_OFFLINE |
| B · Traslado y avisos | 4 | 31 | [SEE del contribuyente](https://cpe.sunat.gob.pe/node/116) | GreTicketStatus, GreRecoveryTest, GreGatewayTest | IMPLEMENTED_OFFLINE |
| B · Vigencia y condiciones completas | 2 | 31 | SUN-10/11/12 originales pendientes | [Pendientes](10-PLAN-MEJORA-OPEN9.md) | BLOCKED |
| Catálogo 10, motivo 13 | 8A | 08 | [Anexo IX](https://www.sunat.gob.pe/legislacion/superin/2026/anexo-000048-2026.pdf), [vigencia](https://www.sunat.gob.pe/legislacion/superin/2026/000143-2026.pdf) | DebitNote, InvoiceAndNotesTest | IMPLEMENTED_OFFLINE |
| Consulta SOAP de estado y CDR | 9 | CPE | WSDL de referencia billConsultService | SoapDocumentQuery, SoapWorkflowTest, falta contraste oficial | IN_PROGRESS |
| Lectura de identidad | 9 | GRE/CPE | Constructores locales, UBL | IncomingDocumentReader, HtmlRepresentation | IMPLEMENTED_OFFLINE |
| Archivos y propuestas | 10A | RVIE/RCE | SUN-16/17 | SireGateway, ProposalReconciler, QuerySireAndReportTest | IN_PROGRESS |
| Release candidate local | 11 | todos | Sprint 11, OPEN-09 | [11-RELEASE-CANDIDATE](11-RELEASE-CANDIDATE.md), [INSTALACION](INSTALACION.md) | IMPLEMENTED_OFFLINE |

Ninguna fila VERIFIED_CHANNEL: no hubo emisión oficial autorizada.
