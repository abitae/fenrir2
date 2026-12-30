<?php

declare(strict_types=1);

namespace Open9\Cpe\Gre;

use Open9\Cpe\Archive\ArchiveBuilder;
use Open9\Cpe\Archive\DocumentArchive;
use Open9\Cpe\Core\Contracts\DocumentLock;
use Open9\Cpe\Core\Contracts\SubmissionStore;
use Open9\Cpe\Core\Exception\CpeException;
use Open9\Cpe\Core\Exception\SubmissionException;
use Open9\Cpe\Core\Result\FiscalOutcome;
use Open9\Cpe\Core\Result\WorkflowState;
use Open9\Cpe\Core\ValueObject\DocumentId;
use Open9\Cpe\Document\Gre\CarrierGuide;
use Open9\Cpe\Document\Gre\SenderGuide;
use Open9\Cpe\Validation\SenderGuideValidator;
use Open9\Cpe\Xml\Builder\SenderGuideXmlBuilder;
use Open9\Cpe\Signature\SignatureProfile;
use Open9\Cpe\Signature\SigningIdentity;
use Open9\Cpe\Signature\XmlSigner;
use Open9\Cpe\Transport\OAuth\AccessToken;
use Open9\Cpe\Validation\CarrierGuideValidator;
use Open9\Cpe\Validation\MatrixXPathValidator;
use Open9\Cpe\Validation\RuleMatrix;
use Open9\Cpe\Xml\Builder\CarrierGuideXmlBuilder;
use Open9\Cpe\Xml\Parser\SafeXml;
use Open9\Cpe\Xml\UnsignedXml;

final class GreOrchestrator
{
    public function __construct(
        private XmlSigner $signer,
        private ArchiveBuilder $archiveBuilder,
        private GreGateway $gateway,
        private SubmissionStore|GreJournal $store,
        private DocumentLock $lock,
        private CarrierGuideValidator $validator = new CarrierGuideValidator(),
    ) {
    }

    public function submit(
        UnsignedXml $xml,
        SigningIdentity $identity,
        SignatureProfile $profile,
        AccessToken $token,
        CarrierGuide|SenderGuide|null $guide = null,
    ): GreTicket {
        $id = $xml->documentId();
        if (!$this->lock->acquire($id)) {
            throw new CpeException('El documento ya tiene un envío activo.');
        }

        try {
            if ($this->store instanceof GreJournal) {
                if ($this->store->find($id) !== null) {
                    throw new CpeException('Intento GRE previo. Consultar evidencia antes de continuar.');
                }
            } elseif (
                $this->store->findTicket($id) !== null
                || !in_array($this->store->findFiscalOutcome($id), [null, FiscalOutcome::Unknown], true)
                || !in_array($this->store->findWorkflow($id), [
                    null,
                    WorkflowState::Draft,
                    WorkflowState::Prepared,
                    WorkflowState::Validated,
                    WorkflowState::Signed,
                ], true)
            ) {
                throw new CpeException('Hay que conciliar el envío previo antes de reenviar.');
            }

            $this->gateway->assertSubmissionEnabled();
            if ($id->type()->code() === '09' && $guide instanceof SenderGuide) {
                (new SenderGuideValidator())->assertReady($guide);
                $built = (new SenderGuideXmlBuilder())->build($guide);
                if ($built->bytes() !== $xml->bytes() || !$id->equals($guide->id())) {
                    throw new CpeException('El XML difiere de la GRE 09 validada.');
                }
                $this->validateMatrix($xml, 'gre09');
            } elseif ($id->type()->code() === '31' && !$guide instanceof SenderGuide) {
                $this->validateCarrier($xml, $guide);
            } else {
                throw new CpeException('Se requiere una GRE 31 o el modelo de la GRE 09.');
            }
            $signed = $this->signer->sign($xml, $identity, $profile);
            $archive = $this->archiveBuilder->pack($id, $signed);
            if ($this->store instanceof GreJournal) {
                $this->store->reserve($signed, $archive);
            } else {
                $this->store->saveWorkflow($id, WorkflowState::Submitting);
            }

            try {
                $ticket = $this->gateway->submit($archive, $token);
            } catch (CpeException $exception) {
                $state = $exception instanceof SubmissionException && !$exception->requiresReconciliation()
                    ? WorkflowState::TransportError : WorkflowState::ReconciliationRequired;
                $this->record($id, $state);
                throw $exception;
            }
            $this->record($id, WorkflowState::TicketReceived, $ticket);
            return $ticket;
        } finally {
            $this->lock->release($id);
        }
    }

    public function query(DocumentId $id, DocumentArchive $archive, AccessToken $token): GreTicketStatus
    {
        if ((string) $id !== (string) $archive->documentId() || !$this->lock->acquire($id)) {
            throw new CpeException('Archivo ajeno o documento en uso.');
        }
        try {
            if ($this->store instanceof GreJournal) {
                $attempt = $this->store->find($id);
                if (
                    $attempt === null || $attempt->archive->zipBytes() !== $archive->zipBytes()
                    || $attempt->archive->xmlSha256Hex() !== $archive->xmlSha256Hex()
                ) {
                    throw new CpeException('El paquete difiere del intento GRE registrado.');
                }
                $ticketNumber = $attempt->ticket?->number();
                $outcome = $attempt->outcome;
            } else {
                $ticketNumber = $this->store->findTicket($id);
                $outcome = $this->store->findFiscalOutcome($id);
            }
            if ($ticketNumber === null || ($outcome !== null && $outcome !== FiscalOutcome::Unknown)) {
                throw new CpeException('El documento ya tiene resultado fiscal o carece de ticket.');
            }
            try {
                $status = $this->gateway->query(new GreTicket($ticketNumber, ''), $token, $archive);
            } catch (SubmissionException $exception) {
                throw $exception;
            } catch (CpeException $exception) {
                $status = new GreTicketStatus(
                    $exception instanceof CdrConflict ? $exception->responseCode : '',
                    WorkflowState::ReconciliationRequired,
                    FiscalOutcome::Unknown,
                    null,
                    null,
                    null,
                    quarantinedZip: $exception instanceof CdrConflict ? $exception->quarantinedZip() : null,
                );
                $this->record($id, $status->workflowState(), null, $status);
                throw $exception;
            }
            $this->record($id, $status->workflowState(), null, $status);
            return $status;
        } finally {
            $this->lock->release($id);
        }
    }

    private function record(
        DocumentId $id,
        WorkflowState $state,
        ?GreTicket $ticket = null,
        ?GreTicketStatus $status = null,
    ): void {
        if ($this->store instanceof GreJournal) {
            $this->store->record($id, $state, $ticket, $status);
            return;
        }
        if ($ticket !== null) {
            $this->store->saveTicket($id, $ticket->number());
        }
        $this->store->saveFiscalOutcome($id, $status?->fiscalOutcome() ?? FiscalOutcome::Unknown);
        $this->store->saveWorkflow($id, $state);
    }

    private function validateCarrier(UnsignedXml $xml, ?CarrierGuide $guide): void
    {
        $safe = new SafeXml();
        $doc = $safe->load($xml->bytes());
        $id = $xml->documentId();
        $issuer = '/DespatchAdvice/cac:DespatchSupplierParty/cac:Party/cac:PartyIdentification/cbc:ID';
        if (
            $safe->stringValue($doc, '/DespatchAdvice/cbc:ID') !== $id->seriesAndNumber()
            || $safe->stringValue($doc, $issuer) !== $id->issuerRuc()->value()
        ) {
            throw new CpeException('SUN-10. El emisor o número del XML difiere del documento.');
        }
        $this->validateMatrix($xml, 'gre31');
        $refs = '/*/cac:AdditionalDocumentReference[normalize-space(cbc:DocumentTypeCode)="09"]';
        if ($guide === null && $safe->xpath($doc)->evaluate("count($refs)") > 1) {
            throw new CpeException('CAR-007. Faltan datos de las GRE 09 para validar la consolidación.');
        }
        if ($guide !== null) {
            $this->validator->assertReady($guide);
            if ((new CarrierGuideXmlBuilder())->build($guide)->bytes() !== $xml->bytes()) {
                throw new CpeException('El XML difiere de la GRE 31 validada.');
            }
        }
    }

    private function validateMatrix(UnsignedXml $xml, string $name): void
    {
        $matrix = RuleMatrix::load(dirname(__DIR__, 2) . '/resources/rules/' . $name . '-matrix.json');
        $report = (new MatrixXPathValidator(new SafeXml()))->validate($xml->bytes(), $matrix, false);
        foreach ($report->issues() as $issue) {
            if ($issue->severity === \Open9\Cpe\Core\Result\IssueSeverity::Error) {
                throw new CpeException($issue->origin . ' ' . $issue->path . ' ' . $issue->message);
            }
        }
    }
}
