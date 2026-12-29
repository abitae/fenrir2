<?php

declare(strict_types=1);

namespace Open9\Cpe\Tests\Unit\Cpe;

use DateTimeImmutable;
use Open9\Cpe\Core\Exception\CpeException;
use Open9\Cpe\Core\Exception\InvalidValue;
use Open9\Cpe\Core\ValueObject\Decimal;
use Open9\Cpe\Core\ValueObject\DocumentId;
use Open9\Cpe\Core\ValueObject\IdentityDocument;
use Open9\Cpe\Core\ValueObject\Ruc;
use Open9\Cpe\Cpe\SoapEnvironment;
use Open9\Cpe\Document\Common\Party;
use Open9\Cpe\Document\Sale\AdjustmentLedger;
use Open9\Cpe\Document\Summary\DailySummary;
use Open9\Cpe\Document\Summary\ReversionDocuments;
use Open9\Cpe\Document\Summary\SummaryId;
use Open9\Cpe\Document\Withholding\Perception;
use Open9\Cpe\Document\Withholding\Retention;
use Open9\Cpe\Document\Withholding\SettlementLine;
use Open9\Cpe\Sire\BookCode;
use Open9\Cpe\Validation\DailySummaryValidator;
use Open9\Cpe\Validation\PerceptionValidator;
use Open9\Cpe\Validation\RetentionValidator;
use Open9\Cpe\Xml\Builder\PerceptionXmlBuilder;
use Open9\Cpe\Xml\Builder\RetentionXmlBuilder;
use Open9\Cpe\Xml\Builder\ReversionDocumentsXmlBuilder;
use PHPUnit\Framework\TestCase;

final class WithholdingAndSummaryTest extends TestCase
{
    public function testRetentionAndPerceptionReconcileAndXmlStaysBlocked(): void
    {
        $agent = Party::withRuc(Ruc::fromString('20100000001'), 'Agente Ficticio SAC');
        $supplier = Party::withRuc(Ruc::fromString('20100000002'), 'Proveedor Ficticio SAC');
        $line = new SettlementLine(
            DocumentId::fromParts('20100000002', '01', 'F001', 10),
            new DateTimeImmutable('2026-12-20'),
            Decimal::fromString('118.00', 2),
            new DateTimeImmutable('2026-12-29'),
            '1',
            Decimal::fromString('118.00', 2),
            Decimal::fromString('3.54', 2),
            new DateTimeImmutable('2026-12-29'),
            Decimal::fromString('114.46', 2),
            'PEN',
        );
        $retention = Retention::create(
            DocumentId::fromParts('20100000001', '20', 'R001', 1),
            new DateTimeImmutable('2026-12-29T11:00:00-05:00'),
            $agent,
            $supplier,
            '01',
            Decimal::fromString('3.00', 2),
            Decimal::fromString('3.54', 2),
            Decimal::fromString('114.46', 2),
            [$line],
        );
        self::assertTrue((new RetentionValidator())->validate($retention)->isValid());

        $perceptionLine = new SettlementLine(
            DocumentId::fromParts('20100000001', '01', 'F001', 11),
            new DateTimeImmutable('2026-12-20'),
            Decimal::fromString('118.00', 2),
            new DateTimeImmutable('2026-12-29'),
            '1',
            Decimal::fromString('118.00', 2),
            Decimal::fromString('2.36', 2),
            new DateTimeImmutable('2026-12-29'),
            Decimal::fromString('120.36', 2),
            'PEN',
        );
        $perception = Perception::create(
            DocumentId::fromParts('20100000001', '40', 'P001', 1),
            new DateTimeImmutable('2026-12-29T11:00:00-05:00'),
            $agent,
            new Party(IdentityDocument::fromParts('6', '20100000003'), 'Cliente Ficticio SAC'),
            '01',
            Decimal::fromString('2.00', 2),
            Decimal::fromString('2.36', 2),
            Decimal::fromString('120.36', 2),
            [$perceptionLine],
        );
        self::assertTrue((new PerceptionValidator())->validate($perception)->isValid());

        try {
            (new RetentionXmlBuilder())->build($retention);
            self::fail('XML 20 debe permanecer bloqueado sin XSD');
        } catch (CpeException $exception) {
            self::assertStringContainsString('bloqueado', $exception->getMessage());
        }

        $this->expectException(CpeException::class);
        (new PerceptionXmlBuilder())->build($perception);
    }

    public function testReversionXmlAndDailySummaryThreshold(): void
    {
        $supplier = Party::withRuc(Ruc::fromString('20100000001'), 'Emisor Ficticio SAC');
        $reversion = new ReversionDocuments(
            SummaryId::reversion(Ruc::fromString('20100000001'), new DateTimeImmutable('2026-12-29'), 1),
            new DateTimeImmutable('2026-12-28'),
            $supplier,
            [['type' => '20', 'series' => 'R001', 'number' => '1', 'reason' => 'Error de emision']],
        );
        $xml = (new ReversionDocumentsXmlBuilder())->build($reversion);
        self::assertStringContainsString('RR-20261229-1', $xml->bytes());
        self::assertStringContainsString('<sac:DocumentSerialID>R001</sac:DocumentSerialID>', $xml->bytes());

        $over = new DailySummary(
            SummaryId::dailySummary(Ruc::fromString('20100000001'), new DateTimeImmutable('2026-12-29'), 2),
            new DateTimeImmutable('2026-12-29'),
            $supplier,
            [['id' => 'B001-9', 'type' => '03', 'customerDoc' => '', 'total' => '700.01']],
        );
        self::assertFalse((new DailySummaryValidator())->validate($over)->isValid());
        self::assertSame('080000', BookCode::Rce->value);
        self::assertSame(
            'https://e-beta.sunat.gob.pe/ol-ti-itemision-otroscpe-gem-beta/billService?wsdl',
            SoapEnvironment::Beta->otherCpeWsdl(),
        );
    }

    public function testCreditAdjustmentCannotExceedOriginalBalance(): void
    {
        $ledger = new AdjustmentLedger();
        $original = DocumentId::fromParts('20100000001', '01', 'F001', 1);
        $ledger->registerOriginal($original, Decimal::fromString('118.00', 2));
        $ledger->applyCredit($original, Decimal::fromString('59.00', 2));
        self::assertSame('59.00', $ledger->remaining($original)->value());

        $this->expectException(InvalidValue::class);
        $ledger->applyCredit($original, Decimal::fromString('60.00', 2));
    }
}
