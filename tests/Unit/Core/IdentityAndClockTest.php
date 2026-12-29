<?php

declare(strict_types=1);

namespace Open9\Cpe\Tests\Unit\Core;

use DateTimeImmutable;
use DateTimeZone;
use Open9\Cpe\Core\Clock\FixedClock;
use Open9\Cpe\Core\Clock\SystemClock;
use Open9\Cpe\Core\Exception\InvalidValue;
use Open9\Cpe\Core\ValueObject\IdentityDocument;
use Open9\Cpe\Core\ValueObject\IdentityDocumentType;
use Open9\Cpe\Core\ValueObject\Ubigeo;
use PHPUnit\Framework\TestCase;

final class IdentityAndClockTest extends TestCase
{
    public function testDniPreservesLeadingZeros(): void
    {
        $dni = IdentityDocument::fromParts(IdentityDocumentType::Dni, '01234567');

        self::assertSame('01234567', $dni->number());
        self::assertNull($dni->ruc());
    }

    public function testRejectsInvalidDniAndUnknownCatalogCode(): void
    {
        try {
            IdentityDocument::fromParts('1', '123');
            self::fail('Debió rechazar DNI inválido.');
        } catch (InvalidValue) {
        }

        $this->expectException(InvalidValue::class);
        IdentityDocument::fromParts('Z', 'ABC');
    }

    public function testUbigeoRequiresSixDigits(): void
    {
        self::assertSame('010101', Ubigeo::fromString('010101')->value());

        $this->expectException(InvalidValue::class);
        Ubigeo::fromString('10101');
    }

    public function testFixedClockReturnsUtcInstant(): void
    {
        $local = new DateTimeImmutable('2026-12-29 11:00:00', new DateTimeZone('America/Lima'));
        $clock = new FixedClock($local);

        self::assertSame('UTC', $clock->now()->getTimezone()->getName());
        self::assertSame('2026-12-29 16:00:00', $clock->now()->format('Y-m-d H:i:s'));
    }

    public function testSystemClockUsesUtc(): void
    {
        $now = (new SystemClock())->now();

        self::assertSame('UTC', $now->getTimezone()->getName());
    }
}
