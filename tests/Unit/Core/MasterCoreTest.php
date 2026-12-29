<?php

declare(strict_types=1);

namespace Open9\Cpe\Tests\Unit\Core;

use Open9\Cpe\Core\Exception\InvalidValue;
use Open9\Cpe\Core\Result\FiscalOutcome;
use Open9\Cpe\Core\Result\WorkflowState;
use Open9\Cpe\Core\Security\SecretRedactor;
use Open9\Cpe\Core\ValueObject\Currency;
use Open9\Cpe\Core\ValueObject\DocumentId;
use Open9\Cpe\Core\ValueObject\IdentityDocumentType;
use Open9\Cpe\Core\ValueObject\ProfileId;
use PHPUnit\Framework\TestCase;

final class MasterCoreTest extends TestCase
{
    public function testProfileCurrencyAndIdentityCatalog(): void
    {
        self::assertSame('31', ProfileId::fromCode('31')->code());
        self::assertSame('PEN', Currency::fromCode('PEN')->code());
        self::assertSame(IdentityDocumentType::TemporaryStayCard, IdentityDocumentType::fromCode('H'));
        self::assertSame('R001-1', DocumentId::fromParts('20100000001', '20', 'R001', 1)->seriesAndNumber());
        self::assertSame('P001-1', DocumentId::fromParts('20100000001', '40', 'P001', 1)->seriesAndNumber());
    }

    public function testWorkflowAndFiscalStatesStaySeparated(): void
    {
        self::assertSame('RESPONSE_RECEIVED', WorkflowState::ResponseReceived->value);
        self::assertSame('TRANSPORT_ERROR', WorkflowState::TransportError->value);
        self::assertSame('NOT_SUBMITTED', FiscalOutcome::NotSubmitted->value);
        self::assertSame('PENDING', FiscalOutcome::Pending->value);
        self::assertNotSame(WorkflowState::Completed->value, FiscalOutcome::Accepted->value);
    }

    public function testSecretRedactorHidesCredentials(): void
    {
        $redactor = new SecretRedactor();
        $clean = $redactor->redact([
            'password' => 'SOLPASS',
            'note' => 'Bearer abc.def',
            'nested' => ['client_secret' => 'xyz'],
        ]);
        self::assertSame('[REDACTED]', $clean['password']);
        self::assertSame('[REDACTED]', $clean['nested']['client_secret']);
        self::assertStringNotContainsString('abc.def', (string) $clean['note']);
        self::assertStringNotContainsString('SOLPASS', json_encode($clean, JSON_THROW_ON_ERROR));
    }

    public function testRejectsUnknownProfile(): void
    {
        $this->expectException(InvalidValue::class);
        ProfileId::fromCode('99');
    }
}
