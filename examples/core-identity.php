<?php

declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

use Open9\Cpe\Core\Clock\FixedClock;
use Open9\Cpe\Core\ValueObject\Decimal;
use Open9\Cpe\Core\ValueObject\DocumentId;
use Open9\Cpe\Core\ValueObject\Ruc;
use Open9\Cpe\Document\Common\Party;

$clock = new FixedClock(new DateTimeImmutable('2026-12-29T16:00:00+00:00'));
$id = DocumentId::fromParts('20100000001', '31', 'V001', 1);
$carrier = Party::withRuc(Ruc::fromString('20100000001'), 'Transportes Ficticios SAC');
$weight = Decimal::fromString('12.500', 3);

fwrite(
    STDOUT,
    sprintf(
        "%s | %s | %s | %s\n",
        $id->filenameStem(),
        $carrier->legalName(),
        $weight->value(),
        $clock->now()->format(DATE_ATOM)
    )
);
