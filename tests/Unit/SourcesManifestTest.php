<?php

declare(strict_types=1);

namespace Open9\Cpe\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class SourcesManifestTest extends TestCase
{
    public function testManifestIsReadableAndDoesNotInventHashes(): void
    {
        $path = dirname(__DIR__, 2) . '/resources/sources-manifest.json';
        self::assertFileExists($path);

        $raw = file_get_contents($path);
        self::assertNotFalse($raw);

        $decoded = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($decoded);
        self::assertArrayHasKey('generatedAt', $decoded);
        self::assertArrayHasKey('sources', $decoded);
        self::assertIsArray($decoded['sources']);
        self::assertNotSame([], $decoded['sources']);

        $ids = [];
        foreach ($decoded['sources'] as $source) {
            self::assertIsArray($source);
            foreach (['id', 'sourceUrl', 'status', 'sha256', 'retrievedAt', 'localPath'] as $key) {
                self::assertArrayHasKey($key, $source);
            }

            self::assertIsString($source['id']);
            self::assertNotSame('', $source['id']);
            self::assertArrayNotHasKey($source['id'], $ids);
            $ids[$source['id']] = true;

            $hash = $source['sha256'];
            if ($hash === null) {
                self::assertContains(
                    $source['status'],
                    [
                        'LOCATED_NOT_DOWNLOADED',
                        'DOWNLOAD_BLOCKED',
                        'INSPECTED_WITHOUT_LOCAL_BINARY',
                        'HISTORICAL_NOT_AUTHORITY',
                    ],
                    sprintf('La fuente %s no puede omitir hash si se declara descargada.', $source['id'])
                );
                continue;
            }

            self::assertIsString($hash);
            self::assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $hash);
            self::assertNotNull($source['retrievedAt']);
            self::assertNotNull($source['localPath']);
        }

        foreach (['SUN-08', 'SUN-09', 'SUN-10', 'SUN-11', 'SUN-12'] as $requiredId) {
            self::assertArrayHasKey($requiredId, $ids);
        }
    }
}
