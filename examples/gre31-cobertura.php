<?php

declare(strict_types=1);

// Una fila por condición, incluso si el código SUNAT se repite dentro del mismo campo.
$raw = file_get_contents(dirname(__DIR__) . '/resources/rules/gre31-matrix.json');
if ($raw === false) {
    throw new RuntimeException('Matriz GRE 31 ausente.');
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
            $covered => ['TESTED_OFFLINE', 'CarrierConsolidationTest::testMatrixChecksValuesAttributesAndEveryDriver'],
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
