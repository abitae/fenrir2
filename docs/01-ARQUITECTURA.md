# 01 — Arquitectura y contrato público

## 1. Decisiones (ADR provisional)
- ADR-001: código original, sin dependencia ni fork de Greenter.
- ADR-002: paquete único modular al inicio. Dividir en paquetes Composer después de estabilizar contratos y demanda demostrada.
- ADR-003: PHP 8.3+ y PSR-4. Usar librerías maduras para firma XML y HTTP; evaluar licencia, versiones y seguridad. No reinventar criptografía.
- ADR-004: puertos y adaptadores; no dependencia de Laravel en el núcleo.
- ADR-005: separar emisión de almacenamiento/persistencia y correlativos. El SDK admite contratos, no esquema SQL obligatorio.
- ADR-006: flujo GRE con ticket asincrónico; una llamada de transporte exitosa no equivale a aceptación.
- ADR-007: fuentes fiscales con vigencia y hash. Una regla no verificada debe impedir que se declare soporte normativo de ese caso.

## 2. Árbol objetivo

```text
open9-cpe/
├── composer.json
├── README.md
├── AGENTS.md
├── LICENSE                   # solo después de confirmar licencia
├── CHANGELOG.md
├── phpunit.xml.dist
├── phpstan.neon
├── src/
│   ├── Core/
│   │   ├── Contracts/         # Clock, Logger, CredentialProvider, DocumentRepository...
│   │   ├── ValueObject/       # Ruc, DocumentId, Series, Decimal, Ubigeo
│   │   ├── Result/            # Success, Failure, Submission, Ticket, CdrResult
│   │   └── Exception/
│   ├── Document/
│   │   ├── Common/            # Party, Address, RelatedDocument, CertificateRef
│   │   ├── Gre/               # CarrierGuide, SenderGuide, Shipment, Vehicle, Driver
│   │   ├── Sale/              # Invoice, CreditNote, DebitNote, Payment
│   │   └── Summary/
│   ├── Xml/
│   │   ├── Builder/
│   │   ├── NamespaceRegistry.php
│   │   └── Parser/
│   ├── Validation/
│   │   ├── Schema/
│   │   ├── Business/
│   │   └── Catalog/
│   ├── Signature/
│   ├── Archive/
│   ├── Gre/
│   ├── Cpe/
│   ├── Transport/
│   │   ├── Http/
│   │   ├── Soap/
│   │   └── OAuth/
│   ├── Tax/
│   ├── Query/
│   ├── Sire/
│   └── Report/
├── resources/
│   ├── schemas/
│   ├── rules/
│   ├── catalogs/
│   └── sources-manifest.json
├── tests/
│   ├── Unit/
│   ├── Integration/
│   ├── Contract/
│   ├── Fixtures/
│   └── Regression/
├── examples/
└── docs/
```

No crear directorios/módulos vacíos solo para simular avance. La estructura es el objetivo; crear únicamente lo que el sprint implementa.

## 3. Capas y flujo
Aplicación integradora → API pública tipada → dominio → builder → validación → firma → validación final → ZIP → transporte → parser CDR → resultados. Las clases de dominio no importan HTTP, SOAP, DOM o Laravel. Builders y parsers sí encapsulan DOM/XMLWriter.

### Contratos propuestos (nombres sujetos a Sprint 0)
- `ElectronicDocument`: id(), issueAt(), issuer(). Sin referencias a transporte.
- `XmlBuilder<TDocument>`: build(document): UnsignedXml.
- `DocumentValidator`: validate(document, RuleSet): ValidationReport (issues con severidad, path, origen).
- `XmlSchemaValidator`: validate(xml, SchemaVersion): ValidationReport.
- `XmlSigner`: sign(unsignedXml, SigningIdentity): SignedXml.
- `SignatureVerifier`: verify(SignedXml): SignatureReport.
- `ArchiveBuilder`: pack(DocumentId, SignedXml): DocumentArchive.
- `GreGateway`: submit(Archive, AuthContext): GreSubmission; query(Ticket, AuthContext): GreTicketStatus.
- `CpeGateway`: submitBill(Archive, Context): TransportResult; submitSummary(...): Ticket; queryTicket(...): Status; recoverCdr(...): CdrResult cuando el servicio lo soporte.
- `CdrParser`: parse(bytes, ExpectedIdentity): CdrResult.
- `TokenProvider`: get(ServiceScope, CredentialRef): AccessToken; invalidate(...).
- `Clock`: now(): DateTimeImmutable (convertir a America/Lima donde corresponda).
- `SubmissionStore`: find(id), registerAttempt(), saveTicket(), saveResponse(), compareAndSetState(); opcionalmente implementar desde el ERP.
- `DocumentLock`: evitar envío concurrente del mismo documento; lock de integración persistente en sistemas distribuidos.
- `RuleSetProvider`: versionFor(type, date, modality): RuleSet.

No acoples interfaces a estructuras de respuestas SUNAT sin normalización. Conserva respuesta cruda con mecanismo seguro y devuelve datos interpretados. No uses tipos de retorno ambiguos, arrays sin contrato o códigos numéricos mágicos.

## 4. API de ejemplo deseada, no implementada todavía
El agente puede ajustar nombres durante Sprint 0 y registrar un ADR antes de exponerlos; mantener coherencia semántica.

```php
use Open9\Cpe\Core\ValueObject\DocumentId;
use Open9\Cpe\Document\Gre\CarrierGuide;

// Factories tipadas de objetos de valor; datos ficticios autorizados para fixtures.
$id = DocumentId::fromParts($issuerRuc, '31', 'V001', 1);
$guide = CarrierGuide::create(
    id: $id,
    issueAt: $issueAt,
    carrier: $carrier,
    sender: $sender,
    recipient: $recipient,
    shipment: $shipment,
    relatedDocuments: $references,
    items: $items,
);

$validation = $engine->validate($guide);
if (!$validation->isValid()) {
    // El integrador presenta issues detallados.
    return;
}
$xml = $engine->buildUnsignedXml($guide);
$signed = $engine->sign($xml, $signingIdentity);
$archive = $engine->archive($guide->id(), $signed);
$submission = $gre->submit($archive, $credentials);
$status = $gre->query($submission->ticket(), $credentials);
```

El último ejemplo ilustra responsabilidades, no un pipeline de producción sin persistencia. El sistema integrador debe guardar artefactos y tentativas antes/después del envío, y consultar tickets mediante su scheduler (no bloquear sin límite).

## 5. Tipos y serialización
- RUC, DNI, UBIGEO, códigos y series como strings; no perder ceros a la izquierda.
- Correlativo entero positivo o string canónico validado, máximo según documento.
- Fecha local del documento y timestamps técnicos en UTC; no inferir fecha fiscal del reloj del servidor.
- Decimal string: escala explícita, conversión validada y preservación de precisión. No usar float en API pública para importes.
- XmlBytes, ZipBytes y CdrBytes como objetos inmutables; evitar serializar base64 en logs.
- DocumentId y hash del artefacto como clave de idempotencia local; no asumir header idempotency soportado por SUNAT.
- Credenciales y certificados fuera de los objetos del documento; solo referencias opacas.

## 6. Librerías externas candidatas
- PSR-18 cliente HTTP, PSR-17 fábricas, PSR-7 mensajes, PSR-3 logging.
- DOM/libxml, OpenSSL, ZIP, SOAP de PHP según módulo.
- Aritmética decimal con extensión bcmath o biblioteca mantenida (seleccionar en Sprint 0; revisar licencia y semántica).
- XMLDSig con implementación auditada que soporte perfiles exigidos por SUNAT (seleccionar y validar con fixtures). Nada de algoritmo propio.
- PHPUnit, PHPStan, herramienta de estilo PSR-12, Composer audit.
- No fijar versiones de dependencias sin comprobar disponibilidad y compatibilidad. `composer.lock` puede usarse en el propio repositorio para CI reproducible; consumidores resuelven constraints.

## 7. Integración Laravel posterior
Adaptador separado: `ServiceProvider`, configuración por empresa, interfaz de credenciales, almacenamiento, colas y control de concurrencia. El núcleo sigue funcionando en PHP CLI. Laravel no debe modificar reglas ni generar XML por su cuenta.

## 8. Evolución API
SemVer, changelog por cambio, deprecación explícita. Reglas fiscales versionadas independientemente de la versión del SDK. No llamar «compatible con Greenter» si no existe adaptador explícito y suite de compatibilidad.
