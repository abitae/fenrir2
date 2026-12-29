<?php

declare(strict_types=1);

namespace Open9\Cpe\Gre;

use Open9\Cpe\Archive\ArchiveBuilder;
use Open9\Cpe\Archive\DocumentArchive;
use Open9\Cpe\Core\Contracts\DocumentLock;
use Open9\Cpe\Core\Contracts\SubmissionStore;
use Open9\Cpe\Core\Exception\CpeException;
use Open9\Cpe\Core\Result\FiscalOutcome;
use Open9\Cpe\Core\Result\WorkflowState;
use Open9\Cpe\Core\ValueObject\DocumentId;
use Open9\Cpe\Signature\SignatureProfile;
use Open9\Cpe\Signature\SigningIdentity;
use Open9\Cpe\Signature\XmlSigner;
use Open9\Cpe\Transport\OAuth\AccessToken;
use Open9\Cpe\Xml\UnsignedXml;

final class GreOrchestrator
{
    public function __construct(
        private XmlSigner $signer,
        private ArchiveBuilder $archiveBuilder,
        private GreGateway $gateway,
        private SubmissionStore $store,
        private DocumentLock $lock,
    ) {
    }

    public function submit(
        UnsignedXml $xml,
        SigningIdentity $identity,
        SignatureProfile $profile,
        AccessToken $token,
    ): GreTicket {
        $id = $xml->documentId();
        if (!$this->lock->acquire($id)) {
            throw new CpeException('El documento ya tiene un envío activo.');
        }

        try {
            $current = $this->store->findWorkflow($id);
            if ($current === WorkflowState::ReconciliationRequired || $current === WorkflowState::TicketReceived) {
                throw new CpeException('Hay que conciliar el envío previo antes de reenviar.');
            }

            $this->store->saveWorkflow($id, WorkflowState::Submitting);
            $signed = $this->signer->sign($xml, $identity, $profile);
            $archive = $this->archiveBuilder->pack($id, $signed);
            $this->store->saveWorkflow($id, WorkflowState::Packaged);

            try {
                $ticket = $this->gateway->submit($archive, $token);
            } catch (CpeException $exception) {
                $this->store->saveWorkflow($id, WorkflowState::ReconciliationRequired);
                $this->store->saveFiscalOutcome($id, FiscalOutcome::Unknown);
                throw $exception;
            }

            $this->store->saveTicket($id, $ticket->number());
            $this->store->saveWorkflow($id, WorkflowState::TicketReceived);
            $this->store->saveFiscalOutcome($id, FiscalOutcome::Unknown);

            return $ticket;
        } finally {
            $this->lock->release($id);
        }
    }

    public function query(DocumentId $id, DocumentArchive $archive, AccessToken $token): GreTicketStatus
    {
        $ticketNumber = $this->store->findTicket($id);
        if ($ticketNumber === null) {
            throw new CpeException('No hay ticket persistido para consultar.');
        }

        $status = $this->gateway->query(new GreTicket($ticketNumber, ''), $token, $archive);
        $this->store->saveWorkflow($id, $status->workflowState());
        $this->store->saveFiscalOutcome($id, $status->fiscalOutcome());

        return $status;
    }
}
