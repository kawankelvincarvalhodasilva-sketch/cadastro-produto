<?php

declare(strict_types=1);

namespace App\Domain;

interface ProdutoValidatorInterface
{
    /** @param array<string, mixed> $input */
    public function validar(array $input): ValidationResult;
}