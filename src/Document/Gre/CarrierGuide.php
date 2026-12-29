<?php

declare(strict_types=1);

namespace Open9\Cpe\Document\Gre;

use DateTimeImmutable;
use Open9\Cpe\Core\Contracts\ElectronicDocument;
use Open9\Cpe\Core\Exception\InvalidValue;
use Open9\Cpe\Core\ValueObject\DocumentId;
use Open9\Cpe\Document\Common\Party;

/**
 * GRE Transportista tipo 31. El emisor es el transportista, distinto del remitente.
 */
final readonly class CarrierGuide implements ElectronicDocument
{
    /**
     * @param list<RelatedDocument> $relatedDocuments
     * @param list<ShipmentItem> $items
     */
    private function __construct(
        private DocumentId $id,
        private DateTimeImmutable $issueAt,
        private Party $carrier,
        private Party $sender,
        private Party $recipient,
        private Shipment $shipment,
        private array $relatedDocuments,
        private array $items,
        private ?string $note,
        private ?Party $freightPayer,
    ) {
    }

    /**
     * @param list<RelatedDocument> $relatedDocuments
     * @param list<ShipmentItem> $items
     */
    public static function create(
        DocumentId $id,
        DateTimeImmutable $issueAt,
        Party $carrier,
        Party $sender,
        Party $recipient,
        Shipment $shipment,
        array $relatedDocuments = [],
        array $items = [],
        ?string $note = null,
        ?Party $freightPayer = null,
    ): self {
        if (!$id->type()->isCarrierGuide()) {
            throw InvalidValue::because('CarrierGuide solo admite el tipo de documento 31.');
        }

        $carrierRuc = $carrier->ruc();
        if ($carrierRuc === null || !$carrierRuc->equals($id->issuerRuc())) {
            throw InvalidValue::because('El RUC del transportista debe coincidir con el emisor del DocumentId.');
        }

        if ($note !== null && (trim($note) === '' || strlen($note) > 250)) {
            throw InvalidValue::because('La observación de la GRE 31 debe tener entre 1 y 250 caracteres.');
        }

        return new self(
            $id,
            $issueAt,
            $carrier,
            $sender,
            $recipient,
            $shipment,
            $relatedDocuments,
            $items,
            $note,
            $freightPayer,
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
        return $this->carrier;
    }

    public function carrier(): Party
    {
        return $this->carrier;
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

    public function freightPayer(): ?Party
    {
        return $this->freightPayer;
    }
}
