<?php

declare(strict_types=1);

namespace Open9\Cpe\Validation;

use Open9\Cpe\Core\Exception\CpeException;

final readonly class RuleMatrix
{
    /**
     * @param list<array<string, mixed>> $fields
     */
    public function __construct(
        private string $source,
        private string $document,
        private array $fields,
    ) {
    }

    public static function load(string $path): self
    {
        if (!is_file($path)) {
            throw new CpeException('No se encontró la matriz de reglas: ' . $path);
        }

        $raw = file_get_contents($path);
        if ($raw === false) {
            throw new CpeException('No se pudo leer la matriz de reglas.');
        }

        $decoded = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
        if (!is_array($decoded) || !isset($decoded['fields']) || !is_array($decoded['fields'])) {
            throw new CpeException('La matriz de reglas no tiene el formato esperado.');
        }

        /** @var list<array<string, mixed>> $fields */
        $fields = array_values($decoded['fields']);

        return new self(
            is_string($decoded['source'] ?? null) ? $decoded['source'] : 'UNKNOWN',
            is_string($decoded['document'] ?? null) ? $decoded['document'] : 'UNKNOWN',
            $fields,
        );
    }

    public function source(): string
    {
        return $this->source;
    }

    public function document(): string
    {
        return $this->document;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function fields(): array
    {
        return $this->fields;
    }
}
