<?php

declare(strict_types=1);

// Una fila por condición, incluso si el código SUNAT se repite dentro del mismo campo.
$type = $argv[1] ?? '31';
if (!in_array($type, ['09', '31'], true)) {
    throw new InvalidArgumentException('Indique el tipo 09 o 31.');
}
$raw = file_get_contents(dirname(__DIR__) . '/resources/rules/gre' . $type . '-matrix.json');
if ($raw === false) {
    throw new RuntimeException('Matriz GRE ausente.');
}
$matrix = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
$tested = [
    1 => ['2111', '2110'],
    2 => ['2113', '2112'],
    6 => ['1051'],
    8 => ['2678', '2511'],
    35 => ['2566', '2567'],
    36 => ['3355'],
    38 => ['2567'],
    39 => ['3355'],
    41 => ['3357', '3358'],
    44 => ['2572', '2573'],
    46 => ['2570'],
    48 => ['2573'],
    52 => ['2523', '2881'],
];
$test = 'CarrierConsolidationTest::testMatrixChecksValuesAttributesAndEveryDriver';
if ($type === '09') {
    $tested = [
        1 => ['2111', '2110'],
        2 => ['2113', '2112'],
        6 => ['1050', '1051'],
        8 => ['2678', '2511'],
        32 => ['2532', '2773'],
        34 => ['3617'],
    ];
    $test = 'SenderGuideXmlTest::testSenderMatrixAndPublicTransport';
}
$totals = [];
$rows = [];
foreach ($matrix['fields'] as $field) {
    foreach ($field['validaciones'] as $index => $validation) {
        $n = $field['n'];
        $channel = $validation['canal'];
        $covered = in_array((string) $validation['codigo'], $tested[$n] ?? [], true);
        [$state, $evidence] = match (true) {
            $channel === 'REST' => ['REMOTE', 'Requiere contraste con el servicio SUNAT y sus listados.'],
            $channel !== 'XSL' => ['BLOCKED', 'Confirmar canal y aplicabilidad en SUN-10 original.'],
            $covered => ['TESTED_OFFLINE', $test],
            default => ['BLOCKED', 'Falta caso trazado y contraste con XSL oficial SUN-11.'],
        };
        $totals[$state] = ($totals[$state] ?? 0) + 1;
        $rows[] = [
            'id' => $n . '.' . ($index + 1),
            'source' => $matrix['source'],
            'published' => $matrix['published'],
            'validity' => 'BLOCKED. Revalidar vigencia contra SUN-10 original.',
            'field' => $field['dato'],
            'scenario' => $validation['condicion'],
            'severity' => $validation['retorno'],
            'channel' => $channel,
            'code' => $validation['codigo'],
            'state' => $state,
            'evidence' => $evidence,
        ];
    }
}
echo json_encode(['totals' => $totals, 'rows' => $rows], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE), PHP_EOL;
