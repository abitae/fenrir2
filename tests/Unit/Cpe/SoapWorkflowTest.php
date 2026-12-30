<?php

declare(strict_types=1);

namespace Open9\Cpe\Tests\Unit\Cpe;

use DateTimeImmutable;
use Open9\Cpe\Core\Clock\SystemClock;
use Open9\Cpe\Core\Exception\CpeException;
use Open9\Cpe\Core\Result\FiscalOutcome;
use Open9\Cpe\Core\Result\WorkflowState;
use Open9\Cpe\Core\ValueObject\Ruc;
use Open9\Cpe\Cpe\MockSoapGateway;
use Open9\Cpe\Cpe\SoapCredentials;
use Open9\Cpe\Cpe\SqliteSoapWorkflow;
use Open9\Cpe\Document\Common\Party;
use Open9\Cpe\Document\Summary\DailySummary;
use Open9\Cpe\Document\Summary\ReversionDocuments;
use Open9\Cpe\Document\Summary\SummaryId;
use Open9\Cpe\Document\Summary\VoidedDocuments;
use Open9\Cpe\Signature\SignatureProfile;
use Open9\Cpe\Signature\XmlSigner;
use Open9\Cpe\Tests\Support\TestCertificates;
use Open9\Cpe\Xml\Builder\DailySummaryXmlBuilder;
use Open9\Cpe\Xml\Builder\ReversionDocumentsXmlBuilder;
use Open9\Cpe\Xml\Builder\VoidedDocumentsXmlBuilder;
use Open9\Cpe\Xml\Parser\SafeXml;
use PDO;
use PHPUnit\Framework\TestCase;
use ZipArchive;

final class SoapWorkflowTest extends TestCase
{
    public function testInvoiceTimeoutThenConsultByIdentityWithoutAnotherPost(): void
    {
        if (!extension_loaded('pdo_sqlite')) {
            self::markTestSkipped('Requiere PDO SQLite.');
        }
        $issuer = Ruc::fromString('20100000001');
        $id = \Open9\Cpe\Core\ValueObject\DocumentId::fromParts($issuer, '01', 'F001', 1);
        $body = '<Invoice xmlns="urn:oasis:names:specification:ubl:schema:xsd:Invoice-2"'
            . ' xmlns:cac="urn:oasis:names:specification:ubl:schema:xsd:CommonAggregateComponents-2"'
            . ' xmlns:cbc="urn:oasis:names:specification:ubl:schema:xsd:CommonBasicComponents-2"'
            . ' xmlns:ext="urn:oasis:names:specification:ubl:schema:xsd:CommonExtensionComponents-2">'
            . '<ext:UBLExtensions><ext:UBLExtension><ext:ExtensionContent/></ext:UBLExtension></ext:UBLExtensions>'
            . '<cbc:ID>F001-1</cbc:ID><cbc:InvoiceTypeCode>01</cbc:InvoiceTypeCode>'
            . '<cac:AccountingSupplierParty><cac:Party><cac:PartyIdentification>'
            . '<cbc:ID schemeID="6">20100000001</cbc:ID></cac:PartyIdentification>'
            . '</cac:Party></cac:AccountingSupplierParty></Invoice>';
        $xml = (new \Open9\Cpe\Xml\Parser\IncomingDocumentReader())->read($body, $id);
        $credentials = new SoapCredentials($issuer, 'DEMO', 'mock');
        $gateway = new MockSoapGateway();
        $gateway->enqueue(['fail' => 'network']);
        $workflow = new SqliteSoapWorkflow(
            new PDO('sqlite::memory:'),
            'lab',
            $gateway,
            new XmlSigner(new SafeXml(), new SystemClock()),
        );
        try {
            $workflow->submit($xml, TestCertificates::identity(), SignatureProfile::testOnlySha256(), $credentials);
            self::fail('Faltó el timeout.');
        } catch (CpeException) {
            self::assertSame(WorkflowState::ReconciliationRequired, $workflow->status($id)->state);
        }
        $client = new \Open9\Cpe\Tests\Support\OfflineSoapClient(dirname(__DIR__, 2) . '/Support/consult-lab.wsdl');
        $query = new \Open9\Cpe\Query\SoapDocumentQuery(
            $client,
            new \Open9\Cpe\Gre\CdrParser(new SafeXml(), new \Open9\Cpe\Archive\ZipInspector()),
        );
        $client->response = '<g:getStatusResponse><status><statusCode>demo</statusCode></status></g:getStatusResponse>';
        self::assertSame('demo', $query->status($id, $credentials));
        self::assertStringContainsString('<rucComprobante>20100000001</rucComprobante>', $client->request);
        self::assertStringContainsString('<serieComprobante>F001</serieComprobante>', $client->request);
        $foreign = $this->cdr((string) $id, 'F001-2');
        self::assertSame(FiscalOutcome::Unknown, $workflow->recoverCdr($id, $foreign)->outcome());
        $bytes = $this->cdr((string) $id, 'F001-1');
        $client->response = '<g:getStatusCdrResponse><statusCdr><content>' . base64_encode($bytes)
            . '</content><statusCode>demo</statusCode></statusCdr></g:getStatusCdrResponse>';
        $recovered = $query->recover($id, $credentials);
        self::assertNotNull($recovered['zip']);
        self::assertSame(FiscalOutcome::Accepted, $workflow->recoverCdr($id, $recovered['zip'])->outcome());
        self::assertSame($bytes, $workflow->recoverCdr($id, $foreign)->cdrZip);
    }

    public function testBatchIdentitySurvivesNewConnectionAndReplay(): void
    {
        if (!extension_loaded('pdo_sqlite')) {
            self::markTestSkipped('Requiere PDO SQLite.');
        }
        $ruc = Ruc::fromString('20100000001');
        $party = Party::withRuc($ruc, 'Demo');
        $day = new DateTimeImmutable('2026-12-20');
        $rc = new DailySummary(SummaryId::dailySummary($ruc, $day, 1), $day, $party, [
            ['type' => '03', 'id' => 'B001-1', 'total' => '10.00', 'currency' => 'USD', 'customerDoc' => ''],
        ]);
        $line = ['series' => 'F001', 'number' => '1', 'reason' => 'Error de prueba'];
        $ra = new VoidedDocuments(SummaryId::voidedDocuments($ruc, $day, 1), $day, $party, [
            ['type' => '01'] + $line,
        ]);
        $rr = new ReversionDocuments(SummaryId::reversion($ruc, $day, 1), $day, $party, [
            ['type' => '20', 'series' => 'R001'] + $line,
        ]);
        $identity = TestCertificates::identity();
        $credentials = new SoapCredentials($ruc, 'LAB', 'demo');
        $signer = new XmlSigner(new SafeXml(), new SystemClock());
        $gateway = new MockSoapGateway();
        $path = tempnam(sys_get_temp_dir(), 'o9s');
        self::assertNotFalse($path);
        $documents = [
            (new DailySummaryXmlBuilder())->build($rc),
            (new VoidedDocumentsXmlBuilder())->build($ra),
            (new ReversionDocumentsXmlBuilder())->build($rr),
        ];
        self::assertStringContainsString('currencyID="USD"', $documents[0]->bytes());
        try {
            foreach ($documents as $doc) {
                $id = $doc->summaryId();
                $other = $id->kind() === 'RR';
                $open = static fn () => new SqliteSoapWorkflow(
                    new PDO('sqlite:' . $path),
                    'mock',
                    $gateway,
                    $signer,
                    $other,
                );
                $profile = SignatureProfile::testOnlySha256();
                $gateway->enqueue(['ticket' => 'mock-' . $id->kind()]);
                $first = $open()->submit($doc, $identity, $profile, $credentials);
                self::assertSame($id . '.zip', $first->archive->zipFileName());
                self::assertSame(FiscalOutcome::Unknown, $first->outcome());
                $gateway->enqueue(['statusCode' => '98']);
                self::assertSame(WorkflowState::Processing, $open()->poll($id, $credentials)->state);
                $gateway->enqueue(['statusCode' => '0', 'cdrZip' => $this->cdr((string) $id, $id->identifier())]);
                $done = $open()->poll($id, $credentials);
                self::assertSame(FiscalOutcome::Accepted, $done->outcome());
                self::assertSame($first->archive->zipBytes(), $done->archive->zipBytes());
                self::assertSame($id, $done->cdr?->documentId());
                try {
                    $open()->submit($doc, $identity, $profile, $credentials);
                    self::fail('Disponible para reenvío.');
                } catch (CpeException $error) {
                    self::assertStringContainsString('previo', $error->getMessage());
                }
            }
        } finally {
            unlink($path);
        }
    }

    private function cdr(string $stem, string $ref): string
    {
        $xml = '<ApplicationResponse xmlns="urn:oasis:names:specification:ubl:schema:xsd:ApplicationResponse-2"'
            . ' xmlns:cac="urn:oasis:names:specification:ubl:schema:xsd:CommonAggregateComponents-2"'
            . ' xmlns:cbc="urn:oasis:names:specification:ubl:schema:xsd:CommonBasicComponents-2">'
            . '<cac:DocumentResponse><cac:Response><cbc:ResponseCode>0</cbc:ResponseCode></cac:Response>'
            . '<cac:DocumentReference><cbc:ID>' . $ref . '</cbc:ID></cac:DocumentReference>'
            . '</cac:DocumentResponse></ApplicationResponse>';
        $path = tempnam(sys_get_temp_dir(), 'o9c');
        self::assertNotFalse($path);
        $zip = new ZipArchive();
        $zip->open($path, ZipArchive::OVERWRITE);
        $zip->addFromString('R-' . $stem . '.xml', $xml);
        $zip->close();
        $bytes = file_get_contents($path);
        unlink($path);
        self::assertNotFalse($bytes);
        return $bytes;
    }
}
