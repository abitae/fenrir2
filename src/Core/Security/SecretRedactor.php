<?php

declare(strict_types=1);

namespace Open9\Cpe\Core\Security;

/**
 * Redacción por defecto de secretos en mensajes de log.
 */
final class SecretRedactor
{
    /**
     * @param array<string, mixed> $context
     * @return array<string, mixed>
     */
    public function redact(array $context): array
    {
        $redacted = [];
        foreach ($context as $key => $value) {
            $normalized = strtolower((string) $key);
            if ($this->isSensitiveKey($normalized)) {
                $redacted[$key] = '[REDACTED]';
                continue;
            }

            if (is_array($value)) {
                /** @var array<string, mixed> $value */
                $redacted[$key] = $this->redact($value);
                continue;
            }

            if (is_string($value)) {
                $redacted[$key] = $this->redactString($value);
                continue;
            }

            $redacted[$key] = $value;
        }

        return $redacted;
    }

    public function redactString(string $value): string
    {
        $patterns = [
            '/(password|clave|token|secret|pfx|p12)[=:][^&\s]+/i',
            '/Bearer\s+[A-Za-z0-9._\-]+/',
            '/-----BEGIN [A-Z ]+-----.*?-----END [A-Z ]+-----/s',
        ];

        $redacted = $value;
        foreach ($patterns as $pattern) {
            $replaced = preg_replace($pattern, '[REDACTED]', $redacted);
            if (is_string($replaced)) {
                $redacted = $replaced;
            }
        }

        return $redacted;
    }

    private function isSensitiveKey(string $key): bool
    {
        foreach (['password', 'secret', 'token', 'clave', 'pfx', 'p12', 'private', 'authorization'] as $needle) {
            if (str_contains($key, $needle)) {
                return true;
            }
        }

        return false;
    }
}
