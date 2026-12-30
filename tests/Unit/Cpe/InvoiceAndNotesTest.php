<?php

declare(strict_types=1);

namespace Open9\Cpe\Tests\Unit\Cpe;

use DateTimeImmutable;
use Open9\Cpe\Core\ValueObject\Decimal;
use Open9\Cpe\Core\ValueObject\DocumentId;
use Open9\Cpe\Core\ValueObject\IdentityDocument;
use Open9\Cpe\Core\ValueObject\RoundingMode;
use Open9\Cpe\Core\ValueObject\Ruc;
use Open9\Cpe\Cpe\MockSoapGateway;
use Open9\Cpe\Cpe\SoapCredentials;
use Open9\Cpe\Cpe\WsSecurityHeader;
use Open9\Cpe\Document\Common\Party;
use Open9\Cpe\Document\Sale\CreditNote;
use Open9\Cpe\Document\Sale\Invoice;
use Open9\Cpe\Document\Summary\DailySummary;
use Open9\Cpe\Document\Summary\SummaryId;
use Open9\Cpe\Document\Summary\VoidedDocuments;
use Open9\Cpe\Tax\SaleLineInput;
use Open9\Cpe\Tax\TaxContext;
use Open9\Cpe\Tax\TaxEngine;
use Open9\Cpe\Tax\TaxRateSchedule;
use Open9\Cpe\Validation\InvoiceValidator;
use Open9\Cpe\Xml\Builder\CreditNoteXmlBuilder;
use Open9\Cpe\Xml\Builder\DailySummaryXmlBuilder;
use Open9\Cpe\Xml\Builder\InvoiceXmlBuilder;
use Open9\Cpe\Xml\Builder\VoidedDocumentsXmlBuilder;
use Open9\Cpe\Xml\Parser\SafeXml;
use PHPUnit\Framework\TestCase;

final class InvoiceAndNotesTest extends TestCase
{
    public function testInvoiceAndReceiptXml(): void
    {
        $calc = $this->calculation();
        $invoice = Invoice::create(
            DocumentId::fromParts('20100000001', '01', 'F001', 1),
            new DateTimeImmutable('2026-12-29T11:00:00-05:00'),
            Party::withRuc(Ruc::fromString('20100000001'), 'Emisor Ficticio SAC'),
            new Party(IdentityDocument::fromParts('6', '20100000002'), 'Cliente Ficticio SAC'),
            $calc,
            '0101',
        );
        self::assertTrue((new InvoiceValidator())->validate($invoice, $calc)->isValid());
        $xml = (new InvoiceXmlBuilder())->build($invoice);
        $safe = new SafeXml();
        $document = $safe->load($xml->bytes());
        self::assertSame('01', $safe->stringValue($document, '/Invoice/cbc:InvoiceTypeCode'));
        self::assertSame('F001-1', $safe->stringValue($document, '/Invoice/cbc:ID'));
        self::assertSame('23.60', $safe->stringValue($document, '/Invoice/cac:LegalMonetaryTotal/cbc:PayableAmount'));

        self::assertSame('11.80', $calc->lines()[0]->unitSalePrice()->value());
        self::assertSame('23.60', $calc->lines()[0]->lineTotal()->value());
        self::assertSame('11.80', $safe->stringValue($document, '//cac:AlternativeConditionPrice/cbc:PriceAmount'));
        self::assertTrue(strpos($xml->bytes(), '<cbc:ProfileID>') < strpos($xml->bytes(), '<cbc:ID>'));

        $receipt = Invoice::create(
            DocumentId::fromParts('20100000001', '03', 'B001', 2),
            new DateTimeImmutable('2026-12-29T11:00:00-05:00'),
            Party::withRuc(Ruc::fromString('20100000001'), 'Emisor Ficticio SAC'),
            new Party(IdentityDocument::fromParts('1', '12345678'), 'Cliente Boleta'),
            $calc,
            '0101',
        );
        $receiptXml = (new InvoiceXmlBuilder())->build($receipt);
        $receiptDoc = $safe->load($receiptXml->bytes());
        self::assertSame('03', $safe->stringValue($receiptDoc, '/Invoice/cbc:InvoiceTypeCode'));

        $credit = Invoice::create(
            DocumentId::fromParts('20100000001', '01', 'F001', 8),
            new DateTimeImmutable('2026-12-29T11:00:00-05:00'),
            Party::withRuc(Ruc::fromString('20100000001'), 'Emisor Ficticio SAC'),
            new Party(IdentityDocument::fromParts('6', '20100000002'), 'Cliente Ficticio SAC'),
            $this->creditCalculation(),
            '0101',
            null,
            \Open9\Cpe\Document\Sale\PaymentPlan::credit(
                Decimal::fromString('118.00', 2),
                [
                    new \Open9\Cpe\Document\Sale\Installment(
                        1,
                        Decimal::fromString('59.00', 2),
                        new DateTimeImmutable('2027-01-15')
                    ),
                    new \Open9\Cpe\Document\Sale\Installment(
                        2,
                        Decimal::fromString('59.00', 2),
                        new DateTimeImmutable('2027-02-15')
                    ),
                ],
            ),
        );
        $creditXml = (new InvoiceXmlBuilder())->build($credit);
        $bytes = $creditXml->bytes();
        self::assertTrue(strpos($bytes, '<cac:PaymentTerms>') < strpos($bytes, '<cac:TaxTotal>'));
        $creditDoc = $safe->load($creditXml->bytes());
        self::assertSame('Credito', $safe->stringValue($creditDoc, '/Invoice/cac:PaymentTerms/cbc:PaymentMeansID'));
        self::assertSame('118.00', $safe->stringValue($creditDoc, '/Invoice/cac:LegalMonetaryTotal/cbc:PayableAmount'));
    }

    public function testVoidingDeadlineDoesNotApplyRetroactively(): void
    {
        $rule = new \Open9\Cpe\Validation\VoidingWindow();
        $id = DocumentId::fromParts('20100000001', '01', 'F001', 5);
        $generated = new DateTimeImmutable('2027-01-01T11:30:00-05:00');
        self::assertTrue($rule->contains($id, $generated, new DateTimeImmutable('2027-01-08T23:59:59-05:00')));
        self::assertFalse($rule->contains($id, $generated, new DateTimeImmutable('2027-01-09T00:00:00-05:00')));
        $this->expectException(\Open9\Cpe\Core\Exception\CpeException::class);
        $rule->lastDay($id, $generated->modify('-1 day'));
    }

    public function testAdjustmentsAreAtomicAndPenaltyCatalogUsesIssueDate(): void
    {
        if (!extension_loaded('pdo_sqlite')) {
            self::markTestSkipped('Requiere SQLite.');
        }
        $issuer = Party::withRuc(Ruc::fromString('20100000001'), 'Proveedor');
        $customer = Party::withRuc(Ruc::fromString('20100000002'), 'Receptor');
        $id = DocumentId::fromParts('20100000001', '01', 'F001', 10);
        $day = new DateTimeImmutable('2026-12-31');
        $invoice = Invoice::create($id, $day, $issuer, $customer, $this->creditCalculation(), '0101');
        $ledger = new \Open9\Cpe\Document\Sale\SqliteAdjustmentLedger(new \PDO('sqlite::memory:'));
        $credit = fn (int $n) => CreditNote::create(
            DocumentId::fromParts($id->issuerRuc(), '07', 'F001', $n),
            $day,
            $issuer,
            $customer,
            $id,
            '07',
            'Ajuste parcial',
            $this->calculation(),
        );
        self::assertSame('94.40', $ledger->apply($invoice, $credit(1))->value());
        try {
            $ledger->apply($invoice, $credit(1));
            self::fail('Nota duplicada');
        } catch (\Open9\Cpe\Core\Exception\InvalidValue $error) {
            self::assertStringContainsString('registrada', $error->getMessage());
        }
        foreach ([2, 3, 4, 5] as $n) {
            $balance = $ledger->apply($invoice, $credit($n));
        }
        self::assertSame('0.00', $balance->value());
        try {
            $ledger->apply($invoice, $credit(6));
            self::fail('Exceso de saldo.');
        } catch (\Open9\Cpe\Core\Exception\InvalidValue $error) {
            self::assertStringContainsString('insuficiente', $error->getMessage());
        }
        $penalty = static fn (DateTimeImmutable $date, \Open9\Cpe\Tax\TaxCalculation $calc) =>
            \Open9\Cpe\Document\Sale\DebitNote::create(
                DocumentId::fromParts($id->issuerRuc(), '08', 'F001', 1),
                $date,
                $issuer,
                $customer,
                $id,
                '13',
                'Penalidad',
                $calc,
            );
        $next = $day->modify('+1 day');
        $unaffected = (new TaxEngine())->calculate([
            new SaleLineInput(1, 'Demo', Decimal::fromString('1', 0), 'NIU', Decimal::fromString('10.00', 2), '30'),
        ], new TaxContext($next, 'PEN', new TaxRateSchedule([[
            'taxCode' => '1000', 'rate' => Decimal::zero(2), 'source' => 'TEST', 'effectiveFrom' => $day,
        ]]), 2, RoundingMode::HalfUp, '0101'));
        foreach ([[$day, $unaffected], [$next, $this->calculation()]] as [$date, $calc]) {
            try {
                $penalty($date, $calc);
                self::fail('Penalidad inválida.');
            } catch (\Open9\Cpe\Core\Exception\InvalidValue $error) {
                self::assertNotEmpty($error->getMessage());
            }
        }
        self::assertSame('10.00', $ledger->apply($invoice, $penalty($next, $unaffected))->value());
    }

    public function testCreditNoteAndSummaries(): void
    {
        $calc = $this->calculation();
        $note = CreditNote::create(
            DocumentId::fromParts('20100000001', '07', 'F001', 3),
            new DateTimeImmutable('2026-12-29T11:00:00-05:00'),
            Party::withRuc(Ruc::fromString('20100000001'), 'Emisor Ficticio SAC'),
            new Party(IdentityDocument::fromParts('6', '20100000002'), 'Cliente Ficticio SAC'),
            DocumentId::fromParts('20100000001', '01', 'F001', 1),
            '01',
            'Anulacion de la operacion',
            $calc,
        );
        $xml = (new CreditNoteXmlBuilder())->build($note);
        $safe = new SafeXml();
        $document = $safe->load($xml->bytes());
        self::assertSame('01', $safe->stringValue($document, '/CreditNote/cac:DiscrepancyResponse/cbc:ResponseCode'));

        $supplier = Party::withRuc(Ruc::fromString('20100000001'), 'Emisor Ficticio SAC');
        $summary = new DailySummary(
            SummaryId::dailySummary(Ruc::fromString('20100000001'), new DateTimeImmutable('2026-12-29'), 1),
            new DateTimeImmutable('2026-12-29'),
            $supplier,
            [['id' => 'B001-2', 'type' => '03', 'customerDoc' => '12345678', 'total' => '23.60']],
        );
        $summaryXml = (new DailySummaryXmlBuilder())->build($summary);
        self::assertStringContainsString('RC-20261229-1', $summaryXml->bytes());
        self::assertStringContainsString('<cbc:CustomizationID>1.1</cbc:CustomizationID>', $summaryXml->bytes());

        $voided = new VoidedDocuments(
            SummaryId::voidedDocuments(Ruc::fromString('20100000001'), new DateTimeImmutable('2026-12-29'), 1),
            new DateTimeImmutable('2026-12-28'),
            $supplier,
            [['type' => '01', 'series' => 'F001', 'number' => '1', 'reason' => 'Error de emision']],
        );
        $voidedXml = (new VoidedDocumentsXmlBuilder())->build($voided);
        self::assertStringContainsString('RA-20261229-1', $voidedXml->bytes());
        self::assertStringContainsString('<cbc:UBLVersionID>2.0</cbc:UBLVersionID>', $voidedXml->bytes());
        self::assertStringContainsString('<sac:DocumentSerialID>F001</sac:DocumentSerialID>', $voidedXml->bytes());
        self::assertTrue((new \Open9\Cpe\Validation\DailySummaryValidator())->validate($summary)->isValid());
    }

    public function testSoapMockAndWsSecurityDoesNotLeakInAssertion(): void
    {
        $header = (new WsSecurityHeader())->usernameToken(
            new SoapCredentials(Ruc::fromString('20100000001'), 'SOLUSER', 'SOLPASS')
        );
        self::assertStringContainsString('UsernameToken', $header);

        $gateway = new MockSoapGateway();
        $gateway->enqueue(['fail' => 'timeout']);
        $this->expectException(\Open9\Cpe\Core\Exception\CpeException::class);
        $archive = $this->dummyArchive();
        $gateway->sendBill($archive, new SoapCredentials(Ruc::fromString('20100000001'), 'SOLUSER', 'SOLPASS'));
    }

    private function creditCalculation(): \Open9\Cpe\Tax\TaxCalculation
    {
        return (new TaxEngine())->calculate([
            new SaleLineInput(1, 'Item', Decimal::fromString('2', 0), 'NIU', Decimal::fromString('50.00', 2), '10'),
        ], new TaxContext(
            new DateTimeImmutable('2026-12-29'),
            'PEN',
            new TaxRateSchedule([[
                'taxCode' => '1000',
                'rate' => Decimal::fromString('18.000', 3),
                'effectiveFrom' => new DateTimeImmutable('2020-01-01'),
                'source' => 'TEST_FIXTURE_NOT_SUNAT_CONSTANT',
            ]]),
            2,
            RoundingMode::HalfUp,
            '0101',
        ));
    }

    private function calculation(): \Open9\Cpe\Tax\TaxCalculation
    {
        return (new TaxEngine())->calculate([
            new SaleLineInput(1, 'Item', Decimal::fromString('2', 0), 'NIU', Decimal::fromString('10.00', 2), '10'),
        ], new TaxContext(
            new DateTimeImmutable('2026-12-29'),
            'PEN',
            new TaxRateSchedule([[
                'taxCode' => '1000',
                'rate' => Decimal::fromString('18.000', 3),
                'effectiveFrom' => new DateTimeImmutable('2020-01-01'),
                'source' => 'TEST_FIXTURE_NOT_SUNAT_CONSTANT',
            ]]),
            2,
            RoundingMode::HalfUp,
            '0101',
        ));
    }

    private function dummyArchive(): \Open9\Cpe\Archive\DocumentArchive
    {
        $unsigned = (new InvoiceXmlBuilder())->build(Invoice::create(
            DocumentId::fromParts('20100000001', '01', 'F001', 1),
            new DateTimeImmutable('2026-12-29T11:00:00-05:00'),
            Party::withRuc(Ruc::fromString('20100000001'), 'Emisor Ficticio SAC'),
            new Party(IdentityDocument::fromParts('6', '20100000002'), 'Cliente Ficticio SAC'),
            $this->calculation(),
            '0101',
        ));
        $signed = (new \Open9\Cpe\Signature\XmlSigner(
            new SafeXml(),
            new \Open9\Cpe\Core\Clock\SystemClock()
        ))->sign(
            $unsigned,
            \Open9\Cpe\Tests\Support\TestCertificates::identity(),
            \Open9\Cpe\Signature\SignatureProfile::testOnlySha256()
        );

        return (new \Open9\Cpe\Archive\ArchiveBuilder(new \Open9\Cpe\Archive\ZipInspector()))
            ->pack($unsigned->documentId(), $signed);
    }
}
