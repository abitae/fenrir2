<?php

declare(strict_types=1);

namespace Open9\Cpe\Core\Exception;

final class InvalidValue extends CpeException
{
    public static function because(string $message): self
    {
        return new self($message);
    }
}
