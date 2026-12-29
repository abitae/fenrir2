<?php

declare(strict_types=1);

namespace Open9\Cpe\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class PlatformTest extends TestCase
{
    public function testPhpBaselineIs83OrNewer(): void
    {
        self::assertTrue(
            version_compare(PHP_VERSION, '8.3.0', '>='),
            'Open9 CPE requiere PHP 8.3 o superior.'
        );
    }

    /**
     * @return list<array{0: string}>
     */
    public static function requiredExtensionProvider(): array
    {
        return [
            ['bcmath'],
            ['dom'],
            ['libxml'],
            ['openssl'],
            ['zip'],
        ];
    }

    #[DataProvider('requiredExtensionProvider')]
    public function testRequiredExtensionIsLoaded(string $extension): void
    {
        self::assertTrue(
            extension_loaded($extension),
            sprintf('La extensión %s es obligatoria.', $extension)
        );
    }
}
