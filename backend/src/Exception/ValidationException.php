<?php

declare(strict_types=1);

namespace App\Exception;

use RuntimeException;

final class ValidationException extends RuntimeException
{
    /** @param array<string, string> $fields */
    public function __construct(
        public readonly array $fields,
        string $message = 'Existem campos inválidos na requisição.'
    ) {
        parent::__construct($message, 422);
    }
}