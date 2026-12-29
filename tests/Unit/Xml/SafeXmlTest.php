<?php

declare(strict_types=1);

namespace Open9\Cpe\Tests\Unit\Xml;

use Open9\Cpe\Core\Exception\CpeException;
use Open9\Cpe\Xml\Parser\SafeXml;
use PHPUnit\Framework\TestCase;

final class SafeXmlTest extends TestCase
{
    public function testRejectsDoctypeAndExternalEntities(): void
    {
        $xml = '<?xml version="1.0"?><!DOCTYPE foo [<!ENTITY xxe SYSTEM "file:///etc/passwd">]><foo>&xxe;</foo>';
        $this->expectException(CpeException::class);
        (new SafeXml())->load($xml);
    }

    public function testLoadsWellFormedXml(): void
    {
        $document = (new SafeXml())->load('<?xml version="1.0"?><root><a>1</a></root>');
        self::assertSame('root', $document->documentElement?->localName);
    }
}
