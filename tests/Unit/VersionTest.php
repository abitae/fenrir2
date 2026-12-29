<?php

declare(strict_types=1);

namespace Open9\Cpe\Tests\Unit;

use Open9\Cpe\Version;
use PHPUnit\Framework\TestCase;

final class VersionTest extends TestCase
{
    public function testAutoloadExposesPackageIdentity(): void
    {
        self::assertTrue(class_exists(Version::class));
        self::assertSame('open9/cpe', Version::package());
        self::assertSame('0.1.0-dev', Version::string());
        self::assertSame(Version::STRING, Version::string());
        self::assertSame(Version::PACKAGE, Version::package());
    }
}
