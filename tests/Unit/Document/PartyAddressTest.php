<?php

declare(strict_types=1);

namespace Open9\Cpe\Tests\Unit\Document;

use Open9\Cpe\Core\Exception\InvalidValue;
use Open9\Cpe\Core\ValueObject\IdentityDocument;
use Open9\Cpe\Core\ValueObject\Ruc;
use Open9\Cpe\Core\ValueObject\Ubigeo;
use Open9\Cpe\Document\Common\Address;
use Open9\Cpe\Document\Common\Party;
use PHPUnit\Framework\TestCase;

final class PartyAddressTest extends TestCase
{
    public function testPartyKeepsIssuerRucSeparateFromName(): void
    {
        $party = Party::withRuc(
            Ruc::fromString('20100000001'),
            'Transportes Ficticios SAC',
            new Address(Ubigeo::fromString('150101'), 'Av. Ficticia 123')
        );

        self::assertSame('20100000001', $party->ruc()?->value());
        self::assertSame('Transportes Ficticios SAC', $party->legalName());
        self::assertSame('150101', $party->address()?->ubigeo()?->value());
    }

    public function testRecipientMayUseDni(): void
    {
        $party = new Party(
            IdentityDocument::fromParts('1', '87654321'),
            'Destinatario Ficticio'
        );

        self::assertNull($party->ruc());
        self::assertSame('87654321', $party->identity()->number());
    }

    public function testRejectsEmptyNameAndEmptyAddress(): void
    {
        try {
            Party::withRuc(Ruc::fromString('20100000001'), '   ');
            self::fail('Debió rechazar razón social vacía.');
        } catch (InvalidValue) {
        }

        $this->expectException(InvalidValue::class);
        new Address(null, '  ');
    }
}
