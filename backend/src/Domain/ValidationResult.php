<?php

declare(strict_types=1);

namespace App\Domain;

final readonly class ValidationResult
{
    /**
     * @param array<string, mixed>  $data
     * @param array<string, string> $errors
     */
    public function __construct(
        public array $data,
        public array $errors = []
    ) {}

    public function isValid(): bool
    {
        return $this->errors === [];
    }
}