<?php

declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

use Open9\Cpe\Core\ValueObject\Decimal;
use Open9\Cpe\Core\ValueObject\DocumentId;
use Open9\Cpe\Core\ValueObject\IdentityDocument;
use Open9\Cpe\Core\ValueObject\RoundingMode;
use Open9\Cpe\Core\ValueObject\Ruc;
use Open9\Cpe\Document\Common\Party;
use Open9\Cpe\Document\Sale\Installment;
use Open9\Cpe\Document\Sale\Invoice;
use Open9\Cpe\Document\Sale\PaymentPlan;
use Open9\Cpe\Tax\SaleLineInput;
use Open9\Cpe\Tax\TaxContext;
use Open9\Cpe\Tax\TaxEngine;
use Open9\Cpe\Tax\TaxRateSchedule;
use Open9\Cpe\Validation\InvoiceValidator;
use Open9\Cpe\Xml\Builder\InvoiceXmlBuilder;
use Open9\Cpe\Xml\Parser\SafeXml;

$calc = (new TaxEngine())->calculate([
    new SaleLineInput(
        1,
        'Servicio ficticio',
        Decimal::fromString('2', 0),
        'NIU',
        Decimal::fromString('50.00', 2),
        '10'
    ),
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

$invoice = Invoice::create(
    DocumentId::fromParts('20100000001', '01', 'F001', 1),
    new DateTimeImmutable('2026-12-29T11:00:00-05:00'),
    Party::withRuc(Ruc::fromString('20100000001'), 'Emisor Ficticio SAC'),
    new Party(IdentityDocument::fromParts('6', '20100000002'), 'Cliente Ficticio SAC'),
    $calc,
    '0101',
    null,
    PaymentPlan::credit(
        Decimal::fromString('118.00', 2),
        [
            new Installment(1, Decimal::fromString('59.00', 2), new DateTimeImmutable('2027-01-15')),
            new Installment(2, Decimal::fromString('59.00', 2), new DateTimeImmutable('2027-02-15')),
        ],
    ),
);

$report = (new InvoiceValidator())->validate($invoice, $calc);
if (!$report->isValid()) {
    fwrite(STDERR, "La factura de ejemplo no pasó validación local.\n");
    exit(1);
}

$xml = (new InvoiceXmlBuilder())->build($invoice);
$safe = new SafeXml();
$document = $safe->load($xml->bytes());
$payable = $safe->stringValue($document, '/Invoice/cac:LegalMonetaryTotal/cbc:PayableAmount');

fwrite(STDOUT, $xml->documentId()->filenameStem() . ' | credito ' . $payable . ' | XML sin firmar' . PHP_EOL);
