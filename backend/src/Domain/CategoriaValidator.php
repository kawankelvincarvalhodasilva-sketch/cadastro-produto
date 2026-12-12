<?php

declare(strict_types=1);

namespace App\Domain;

final class CategoriaValidator implements CategoriaValidatorInterface
{
    public function validar(array $input): ValidationResult
    {
        $errors = [];

        $nome = preg_replace('/\s+/', ' ', trim((string)($input['nome'] ?? ''))) ?? '';
        $descricao = trim((string)($input['descricao'] ?? ''));

        $lenNome = mb_strlen($nome);
        if ($nome === '') {
            $errors['nome'] = 'O nome da categoria é obrigatório.';
        } elseif ($lenNome < 3 || $lenNome > 80) {
            $errors['nome'] = 'O nome da categoria deve ter entre 3 e 80 caracteres.';
        }

        if (mb_strlen($descricao) > 255) {
            $errors['descricao'] = 'A descrição deve ter no máximo 255 caracteres.';
        }

        return new ValidationResult(
            data: [
                'nome'      => $nome,
                'descricao' => $descricao,
            ],
            errors: $errors
        );
    }
}