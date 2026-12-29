<?php

declare(strict_types=1);

namespace Open9\Cpe\Document\Gre;

use DateTimeImmutable;
use Open9\Cpe\Core\Contracts\ElectronicDocument;
use Open9\Cpe\Core\Exception\InvalidValue;
use Open9\Cpe\Core\ValueObject\DocumentId;
use Open9\Cpe\Document\Common\Party;

/**
 * GRE Remitente tipo 09. El emisor es el remitente; no reutiliza semántica de GRE 31.
 */
final readonly class SenderGuide implements ElectronicDocument
{
    /**
     * @param list<RelatedDocument> $relatedDocuments
     * @param list<ShipmentItem> $items
     */
    private function __construct(
        private DocumentId $id,
        private DateTimeImmutable $issueAt,
        private Party $sender,
        private Party $recipient,
        private Shipment $shipment,
        private array $relatedDocuments,
        private array $items,
        private ?string $note,
        private ?Party $supplier,
        private ?Party $buyer,
    ) {
    }

    /**
     * @param list<RelatedDocument> $relatedDocuments
     * @param list<ShipmentItem> $items
     */
    public static function create(
        DocumentId $id,
        DateTimeImmutable $issueAt,
        Party $sender,
        Party $recipient,
        Shipment $shipment,
        array $relatedDocuments = [],
        array $items = [],
        ?string $note = null,
        ?Party $supplier = null,
        ?Party $buyer = null,
    ): self {
        if (!$id->type()->isSenderGuide()) {
            throw InvalidValue::because('SenderGuide solo admite el tipo de documento 09.');
        }

        $senderRuc = $sender->ruc();
        if ($senderRuc === null || !$senderRuc->equals($id->issuerRuc())) {
            throw InvalidValue::because('El RUC del remitente debe coincidir con el emisor del DocumentId.');
        }

        if ($note !== null && (trim($note) === '' || strlen($note) > 250)) {
            throw InvalidValue::because('La observación de la GRE 09 debe tener entre 1 y 250 caracteres.');
        }

        return new self(
            $id,
            $issueAt,
            $sender,
            $recipient,
            $shipment,
            $relatedDocuments,
            $items,
            $note,
            $supplier,
            $buyer,
        );
    }

    public function id(): DocumentId
    {
        return $this->id;
    }

    public function issueAt(): DateTimeImmutable
    {
        return $this->issueAt;
    }

    public function issuer(): Party
    {
        return $this->sender;
    }

    public function sender(): Party
    {
        return $this->sender;
    }

    public function recipient(): Party
    {
        return $this->recipient;
    }

    public function shipment(): Shipment
    {
        return $this->shipment;
    }

    /**
     * @return list<RelatedDocument>
     */
    public function relatedDocuments(): array
    {
        return $this->relatedDocuments;
    }

    /**
     * @return list<ShipmentItem>
     */
    public function items(): array
    {
        return $this->items;
    }

    public function note(): ?string
    {
        return $this->note;
    }

    public function supplier(): ?Party
    {
        return $this->supplier;
    }

    public function buyer(): ?Party
    {
        return $this->buyer;
    }
}
