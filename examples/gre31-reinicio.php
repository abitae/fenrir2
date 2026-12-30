<?php

declare(strict_types=1);

use Open9\Cpe\Gre\GreAttempt;
use Open9\Cpe\Signature\SignatureProfile;
use Open9\Cpe\Tests\Support\GreFixtures;
use Open9\Cpe\Tests\Support\GreLab;
use Open9\Cpe\Tests\Support\TestCertificates;

require dirname(__DIR__) . '/vendor/autoload.php';

// Requiere dependencias de desarrollo y pdo_sqlite. Todo el transporte es simulado.
$lab = new GreLab();
$show = static function (GreAttempt $attempt): void {
    echo $attempt->state->value, ' / ', $attempt->outcome->value, ' / ',
        $attempt->allowsTransit() ? 'PERMITIDO' : 'BLOQUEADO', ' / ', $attempt->nextAction(), PHP_EOL;
    foreach ($attempt->status?->cdr()?->notes() ?? [] as $note) {
        echo $note, PHP_EOL;
    }
};

try {
    $guide = GreFixtures::carrierGuide();
    $worker = $lab->worker();
    $draft = $worker->prepare($guide);
    echo 'Simulación local de ', $draft->documentId(), PHP_EOL;
    $lab->queueTicket();
    $show($worker->submit($guide, TestCertificates::identity(), SignatureProfile::testOnlySha256(), $lab->token));
    unset($worker);

    // Otra conexión recupera el ZIP y el ticket. No necesita la clave de firma.
    $worker = $lab->worker();
    $lab->http->enqueue(['body' => '{"codRespuesta":"98"}']);
    $show($worker->recoverCdr($guide->id(), $lab->token));
    $lab->queueCdr();
    $show($worker->recoverCdr($guide->id(), $lab->token));
} finally {
    unset($worker);
    $lab->cleanup();
}
