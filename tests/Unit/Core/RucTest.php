<?php

declare(strict_types=1);

namespace Open9\Cpe\Tests\Unit\Core;

use Open9\Cpe\Core\Exception\InvalidValue;
use Open9\Cpe\Core\ValueObject\Ruc;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class RucTest extends TestCase
{
    public function testPreservesLeadingZerosAndCanonicalString(): void
    {
        $ruc = Ruc::fromString('01234567890');

        self::assertSame('01234567890', $ruc->value());
        self::assertSame('01234567890', (string) $ruc);
    }

    /**
     * @return list<array{0: string}>
     */
    public static function invalidRucProvider(): array
    {
        return [
            [''],
            ['123'],
            ['1234567890'],
            ['123456789012'],
            ['2010000000A'],
            ['2010 000001'],
            ['20100000001 '],
        ];
    }

    #[DataProvider('invalidRucProvider')]
    public function testRejectsInvalidFormat(string $value): void
    {
        $this->expectException(InvalidValue::class);
        Ruc::fromString($value);
    }
}
