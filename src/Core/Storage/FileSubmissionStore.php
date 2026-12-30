<?php

declare(strict_types=1);

namespace Open9\Cpe\Core\Storage;

use Open9\Cpe\Core\Contracts\SubmissionStore;
use Open9\Cpe\Core\Exception\CpeException;
use Open9\Cpe\Core\Result\FiscalOutcome;
use Open9\Cpe\Core\Result\WorkflowState;
use Open9\Cpe\Core\ValueObject\DocumentId;

/** Persistencia local atómica; no almacena credenciales ni XML. */
final class FileSubmissionStore implements SubmissionStore
{
    private string $file;

    public function __construct(string $directory)
    {
        if (trim($directory) === '') {
            throw new CpeException('El directorio del store no puede estar vacío.');
        }

        $this->file = rtrim($directory, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'submissions.json';
    }

    public function findWorkflow(DocumentId $id): ?WorkflowState
    {
        $value = $this->read()['workflow'][(string) $id] ?? null;

        return is_string($value) ? WorkflowState::tryFrom($value) : null;
    }

    public function findFiscalOutcome(DocumentId $id): ?FiscalOutcome
    {
        $value = $this->read()['fiscal'][(string) $id] ?? null;

        return is_string($value) ? FiscalOutcome::tryFrom($value) : null;
    }

    public function saveWorkflow(DocumentId $id, WorkflowState $state): void
    {
        $this->mutate(static function (array &$data) use ($id, $state): void {
            $data['workflow'][(string) $id] = $state->value;
        });
    }

    public function saveFiscalOutcome(DocumentId $id, FiscalOutcome $outcome): void
    {
        $this->mutate(static function (array &$data) use ($id, $outcome): void {
            $data['fiscal'][(string) $id] = $outcome->value;
        });
    }

    public function saveTicket(DocumentId $id, string $ticket): void
    {
        if (trim($ticket) === '') {
            throw new CpeException('El ticket no puede estar vacío.');
        }

        $this->mutate(static function (array &$data) use ($id, $ticket): void {
            $data['tickets'][(string) $id] = $ticket;
        });
    }

    public function findTicket(DocumentId $id): ?string
    {
        $value = $this->read()['tickets'][(string) $id] ?? null;

        return is_string($value) ? $value : null;
    }

    /** @return array{workflow: array<string, string>, fiscal: array<string, string>, tickets: array<string, string>} */
    private function read(): array
    {
        if (!is_file($this->file)) {
            return $this->emptyData();
        }

        $contents = file_get_contents($this->file);
        if ($contents === false || $contents === '') {
            throw new CpeException('No se pudo leer el store de envíos.');
        }
        $decoded = json_decode($contents, true);
        if (!is_array($decoded)) {
            throw new CpeException('El store de envíos no contiene JSON válido.');
        }

        foreach (['workflow', 'fiscal', 'tickets'] as $section) {
            if (!is_array($decoded[$section] ?? null)) {
                throw new CpeException('El store de envíos está incompleto.');
            }
            foreach ($decoded[$section] as $key => $value) {
                if (
                    !is_string($key) || !is_string($value) || trim($value) === ''
                    || ($section === 'workflow' && WorkflowState::tryFrom($value) === null)
                    || ($section === 'fiscal' && FiscalOutcome::tryFrom($value) === null)
                ) {
                    throw new CpeException('El store contiene registros inválidos.');
                }
            }
        }

        return $decoded;
    }

    /** @param callable(array{workflow: array<string, string>, fiscal: array<string, string>, tickets: array<string, string>} &$data): void $change */
    private function mutate(callable $change): void
    {
        $directory = dirname($this->file);
        if (!is_dir($directory) && !mkdir($directory, 0700, true) && !is_dir($directory)) {
            throw new CpeException('No se pudo crear el directorio del store de envíos.');
        }

        $handle = fopen($this->file . '.lock', 'c+');
        if ($handle === false) {
            throw new CpeException('No se pudo abrir el store de envíos.');
        }

        try {
            if (!flock($handle, LOCK_EX)) {
                throw new CpeException('No se pudo bloquear el store de envíos.');
            }
            clearstatcache(true, $this->file);
            $data = $this->read();
            $change($data);
            $encoded = json_encode($data, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . PHP_EOL;
            $tmp = tempnam($directory, 'o9s');
            if ($tmp === false) {
                throw new CpeException('No se pudo crear el temporal del store.');
            }
            try {
                if (realpath(dirname($tmp)) !== realpath($directory)) {
                    throw new CpeException('Temporal fuera del directorio del store.');
                }
                $output = fopen($tmp, 'wb');
                if ($output === false) {
                    throw new CpeException('No se pudo abrir el temporal del store.');
                }
                try {
                    if (fwrite($output, $encoded) !== strlen($encoded) || !fflush($output) || !fsync($output)) {
                        throw new CpeException('Escritura del store incompleta.');
                    }
                } finally {
                    fclose($output);
                }
                if (!rename($tmp, $this->file)) {
                    throw new CpeException('No se pudo reemplazar el store.');
                }
            } finally {
                if (is_file($tmp)) {
                    unlink($tmp);
                }
            }
        } finally {
            fclose($handle);
        }
    }

    /** @return array{workflow: array<string, string>, fiscal: array<string, string>, tickets: array<string, string>} */
    private function emptyData(): array
    {
        return ['workflow' => [], 'fiscal' => [], 'tickets' => []];
    }
}
