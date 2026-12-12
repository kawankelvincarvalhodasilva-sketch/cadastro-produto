<?php

declare(strict_types=1);

namespace App\Domain;

final class MovimentacaoValidator implements MovimentacaoValidatorInterface
{
    /** Mapa Tipo => Direção obrigatória */
    public const TIPOS_PERMITIDOS = [
        'Compra / Reposição'   => 'ENTRADA',
        'Devolução de Cliente' => 'ENTRADA',
        'Ajuste de Entrada'    => 'ENTRADA',
        'Venda / Expedição'    => 'SAIDA',
        'Avaria / Perda'       => 'SAIDA',
        'Ajuste de Saída'      => 'SAIDA',
    ];

    public function validar(array $input): ValidationResult
    {
        $errors = [];

        $produtoIdRaw  = $input['produto_id'] ?? null;
        $tipo          = trim((string)($input['tipo'] ?? ''));
        $quantidadeRaw = $input['quantidade'] ?? null;
        $observacao    = trim((string)($input['observacao'] ?? ''));

        $produtoId = null;
        if (is_int($produtoIdRaw) && $produtoIdRaw > 0) {
            $produtoId = $produtoIdRaw;
        } elseif (is_string($produtoIdRaw) && preg_match('/^[1-9]\d*$/', trim($produtoIdRaw)) === 1) {
            $produtoId = (int)trim($produtoIdRaw);
        }

        if ($produtoId === null) {
            $errors['produto_id'] = 'Selecione um produto válido para movimentar.';
        }

        $direcao = self::TIPOS_PERMITIDOS[$tipo] ?? null;
        if ($tipo === '') {
            $errors['tipo'] = 'O tipo de movimentação é obrigatório.';
        } elseif ($direcao === null) {
            $errors['tipo'] = 'Selecione um tipo de movimentação padrão válido.';
        }

        $quantidade = null;
        if (is_int($quantidadeRaw)) {
            $quantidade = $quantidadeRaw;
        } elseif (is_string($quantidadeRaw) && preg_match('/^-?\d+$/', trim($quantidadeRaw)) === 1) {
            $quantidade = (int)trim($quantidadeRaw);
        }

        if ($quantidade === null) {
            $errors['quantidade'] = 'Informe uma quantidade inteira válida.';
        } elseif ($quantidade <= 0 || $quantidade > 1000000) {
            $errors['quantidade'] = 'A quantidade movimentada deve ser maior que zero.';
        }

        if (mb_strlen($observacao) > 255) {
            $errors['observacao'] = 'A observação deve ter no máximo 255 caracteres.';
        }

        return new ValidationResult(
            data: [
                'produto_id' => $produtoId ?? 0,
                'direcao'    => $direcao ?? '',
                'tipo'       => $tipo,
                'quantidade' => $quantidade ?? 0,
                'observacao' => $observacao,
            ],
            errors: $errors
        );
    }
}