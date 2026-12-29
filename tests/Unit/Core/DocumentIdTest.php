<?php

declare(strict_types=1);

namespace Open9\Cpe\Tests\Unit\Core;

use Open9\Cpe\Core\Exception\InvalidValue;
use Open9\Cpe\Core\ValueObject\DocumentId;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class DocumentIdTest extends TestCase
{
    public function testBuildsCarrierGuideIdentity(): void
    {
        $id = DocumentId::fromParts('20100000001', '31', 'V001', 1);

        self::assertSame('20100000001-31-V001-1', $id->filenameStem());
        self::assertSame('V001-1', $id->seriesAndNumber());
        self::assertTrue($id->type()->isCarrierGuide());
        self::assertFalse($id->type()->isSenderGuide());
    }

    public function testRejectsZeroCorrelative(): void
    {
        $this->expectException(InvalidValue::class);
        DocumentId::fromParts('20100000001', '31', 'V001', 0);
    }

    public function testRejectsSenderSeriesOnCarrierGuide(): void
    {
        $this->expectException(InvalidValue::class);
        DocumentId::fromParts('20100000001', '31', 'T001', 1);
    }

    public function testRejectsCarrierSeriesOnSenderGuide(): void
    {
        $this->expectException(InvalidValue::class);
        DocumentId::fromParts('20100000001', '09', 'V001', 1);
    }

    public function testAcceptsSenderGuideSeries(): void
    {
        $id = DocumentId::fromParts('20100000001', '09', 'T001', 25);

        self::assertTrue($id->type()->isSenderGuide());
        self::assertSame('T001-25', $id->seriesAndNumber());
    }

    /**
     * @return list<array{0: string, 1: string, 2: string}>
     */
    public static function compatibleSeriesProvider(): array
    {
        return [
            ['01', 'F001', '8'],
            ['01', '1234', '8'],
            ['03', 'B001', '9'],
            ['03', '12', '9'],
        ];
    }

    #[DataProvider('compatibleSeriesProvider')]
    public function testAcceptsVerifiedInvoiceAndReceiptSeries(
        string $type,
        string $series,
        string $number,
    ): void {
        $id = DocumentId::fromParts('20100000001', $type, $series, $number);

        self::assertSame($series . '-' . $number, $id->seriesAndNumber());
    }

    public function testRejectsInvoiceSeriesOnReceipt(): void
    {
        $this->expectException(InvalidValue::class);
        DocumentId::fromParts('20100000001', '03', 'F001', 1);
    }
}
