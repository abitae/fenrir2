<?php

declare(strict_types=1);

namespace Open9\Cpe\Gre;

use Open9\Cpe\Archive\ArchiveBuilder;
use Open9\Cpe\Archive\DocumentArchive;
use Open9\Cpe\Core\Clock\SystemClock;
use Open9\Cpe\Core\Contracts\Clock;
use Open9\Cpe\Core\Contracts\DocumentLock;
use Open9\Cpe\Core\Exception\CpeException;
use Open9\Cpe\Core\Result\WorkflowState;
use Open9\Cpe\Core\ValueObject\DocumentId;
use Open9\Cpe\Core\ValueObject\Ruc;
use Open9\Cpe\Document\Gre\CarrierGuide;
use Open9\Cpe\Document\Gre\SenderGuide;
use Open9\Cpe\Signature\SignatureProfile;
use Open9\Cpe\Validation\SenderGuideValidator;
use Open9\Cpe\Xml\Builder\SenderGuideXmlBuilder;
use Open9\Cpe\Signature\SigningIdentity;
use Open9\Cpe\Signature\XmlSigner;
use Open9\Cpe\Transport\OAuth\AccessToken;
use Open9\Cpe\Transport\OAuth\OAuthCredentials;
use Open9\Cpe\Transport\OAuth\ServiceScope;
use Open9\Cpe\Validation\CarrierGuideValidator;
use Open9\Cpe\Xml\Builder\CarrierGuideXmlBuilder;
use Open9\Cpe\Xml\SignedXml;
use Open9\Cpe\Xml\UnsignedXml;

final readonly class CarrierService
{
    private GreOrchestrator $worker;
    private Ruc $issuer;
    private string $tokenKey;

    public function __construct(
        OAuthCredentials $context,
        private GreJournal $journal,
        DocumentLock $lock,
        GreGateway $gateway,
        private XmlSigner $signer,
        private ArchiveBuilder $builder,
        private CarrierGuideValidator $validator = new CarrierGuideValidator(),
        private Clock $clock = new SystemClock(),
    ) {
        if ($context->scope() !== ServiceScope::Gre || $context->environment() !== $journal->environment()) {
            throw new CpeException('El servicio o ambiente OAuth no coincide con el diario GRE.');
        }
        $this->issuer = $context->ruc();
        $this->tokenKey = $context->cacheKey();
        $this->worker = new GreOrchestrator($signer, $builder, $gateway, $journal, $lock, $validator);
    }

    public function prepareSender(SenderGuide $guide): UnsignedXml
    {
        $this->check($guide->id());
        (new SenderGuideValidator())->assertReady($guide);
        return (new SenderGuideXmlBuilder())->build($guide);
    }

    public function submitSender(
        SenderGuide $guide,
        SigningIdentity $identity,
        SignatureProfile $profile,
        AccessToken $token,
    ): GreAttempt {
        $this->check($guide->id(), $token);
        $this->worker->submit($this->prepareSender($guide), $identity, $profile, $token, $guide);
        return $this->status($guide->id());
    }

    public function prepare(CarrierGuide $guide): UnsignedXml
    {
        $this->check($guide->id());
        $this->validator->assertReady($guide);
        return (new CarrierGuideXmlBuilder())->build($guide);
    }

    public function sign(CarrierGuide $guide, SigningIdentity $identity, SignatureProfile $profile): SignedXml
    {
        return $this->signer->sign($this->prepare($guide), $identity, $profile);
    }

    public function package(SignedXml $xml): DocumentArchive
    {
        if (!$xml->documentId() instanceof DocumentId) {
            throw new CpeException('Un resumen no pertenece a GRE.');
        }
        $this->check($xml->documentId());
        return $this->builder->pack($xml->documentId(), $xml);
    }

    public function submit(
        CarrierGuide $guide,
        SigningIdentity $identity,
        SignatureProfile $profile,
        AccessToken $token,
    ): GreAttempt {
        $this->check($guide->id(), $token);
        $xml = (new CarrierGuideXmlBuilder())->build($guide);
        $this->worker->submit($xml, $identity, $profile, $token, $guide);
        return $this->status($guide->id());
    }

    /** Solo lectura local, incluso después de un reinicio. */
    public function status(DocumentId $id): GreAttempt
    {
        $this->check($id);
        return $this->journal->find($id) ?? throw new CpeException('No hay intento GRE registrado.');
    }

    public function recoverCdr(
        DocumentId $id,
        AccessToken $token,
        int $maxQueries = 1,
        int $delaySeconds = 0,
    ): GreAttempt {
        if ($maxQueries < 1 || $delaySeconds < 0) {
            throw new CpeException('Límite de consultas o espera inválidos.');
        }
        $attempt = $this->status($id);
        for ($i = 0; $i < $maxQueries; ++$i) {
            if (!in_array($attempt->state, [WorkflowState::TicketReceived, WorkflowState::Processing], true)) {
                break;
            }
            if ($i > 0) {
                sleep($delaySeconds);
            }
            $this->check($id, $token);
            $this->worker->query($id, $attempt->archive, $token);
            $attempt = $this->status($id);
        }
        return $attempt;
    }

    private function check(DocumentId $id, ?AccessToken $token = null): void
    {
        if (!$id->issuerRuc()->equals($this->issuer) || !in_array($id->type()->code(), ['31', '09'], true)) {
            throw new CpeException('La operación requiere una GRE 09 o 31 de la empresa configurada.');
        }
        if ($token && ($token->cacheKey() !== $this->tokenKey || $token->isExpiredAt($this->clock->now(), 0))) {
            throw new CpeException('Token GRE vencido o de otro contexto.');
        }
    }
}
