<?php

declare(strict_types=1);

namespace App\Domain;

final class ProdutoValidator implements ProdutoValidatorInterface
{
    /** @param array<string, mixed> $input */
    public function validar(array $input): ValidationResult
    {
        $errors = [];

        $categoriaIdRaw = $input['categoria_id'] ?? null;
        $nome           = preg_replace('/\s+/', ' ', trim((string)($input['nome'] ?? ''))) ?? '';
        $descricao      = trim((string)($input['descricao'] ?? ''));
        $valorRaw       = $input['valor'] ?? null;
        $estoqueRaw     = $input['estoque'] ?? null;

        $categoriaId = $this->parseInteiroPositivo($categoriaIdRaw);
        if ($categoriaId === null) {
            $errors['categoria_id'] = 'Selecione uma categoria válida.';
        }

        $lenNome = mb_strlen($nome);
        if ($nome === '') {
            $errors['nome'] = 'O nome do produto é obrigatório.';
        } elseif ($lenNome < 3 || $lenNome > 120) {
            $errors['nome'] = 'O nome deve ter entre 3 e 120 caracteres.';
        }

        $lenDesc = mb_strlen($descricao);
        if ($descricao === '') {
            $errors['descricao'] = 'A descrição é obrigatória.';
        } elseif ($lenDesc < 10 || $lenDesc > 500) {
            $errors['descricao'] = 'A descrição deve ter entre 10 e 500 caracteres.';
        }

        $valor = $this->parseValor($valorRaw);
        if ($valor === null) {
            $errors['valor'] = 'Informe um valor numérico válido.';
        } elseif ($valor <= 0 || $valor > 9999999.99) {
            $errors['valor'] = 'O valor deve ser maior que zero.';
        }

        $estoque = $this->parseEstoque($estoqueRaw);
        if ($estoque === null) {
            $errors['estoque'] = 'O estoque deve ser um número inteiro.';
        } elseif ($estoque < 0 || $estoque > 1000000) {
            $errors['estoque'] = 'O estoque não pode ser negativo.';
        }

        return new ValidationResult(
            data: [
                'categoria_id' => $categoriaId ?? 0,
                'nome'         => $nome,
                'descricao'    => $descricao,
                'valor'        => $valor ?? 0.0,
                'estoque'      => $estoque ?? 0,
            ],
            errors: $errors
        );
    }

    private function parseInteiroPositivo(mixed $raw): ?int
    {
        if (is_int($raw) && $raw > 0) {
            return $raw;
        }
        if (is_string($raw) && preg_match('/^[1-9]\d*$/', trim($raw)) === 1) {
            return (int)trim($raw);
        }
        return null;
    }

    private function parseValor(mixed $raw): ?float
    {
        if (is_int($raw) || is_float($raw)) {
            return round((float)$raw, 2);
        }
        if (!is_string($raw) || trim($raw) === '') {
            return null;
        }
        $normalized = str_replace(',', '.', trim($raw));
        if (!is_numeric($normalized)) {
            return null;
        }
        return round((float)$normalized, 2);
    }

    private function parseEstoque(mixed $raw): ?int
    {
        if (is_int($raw)) {
            return $raw;
        }
        if (is_string($raw) && preg_match('/^-?\d+$/', trim($raw)) === 1) {
            return (int)trim($raw);
        }
        return null;
    }
}