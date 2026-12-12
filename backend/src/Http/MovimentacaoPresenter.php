<?php

declare(strict_types=1);

namespace App\Http;

use App\Domain\MovimentacaoEstoque;

final class MovimentacaoPresenter
{
    /** @return array<string, mixed> */
    public static function item(MovimentacaoEstoque $m): array
    {
        return [
            'id'              => $m->id,
            'produto_id'      => $m->produtoId,
            'produto'         => $m->produtoNome,
            'categoria'       => $m->categoriaNome,
            'direcao'         => $m->direcao,
            'tipo'            => $m->tipo,
            'quantidade'      => $m->quantidade,
            'saldo_anterior'  => $m->saldoAnterior,
            'saldo_posterior' => $m->saldoPosterior,
            'observacao'      => $m->observacao,
            'criado_em'       => $m->criadoEm,
        ];
    }

    /**
     * @param MovimentacaoEstoque[] $lista
     * @return array<int, array<string, mixed>>
     */
    public static function colecao(array $lista): array
    {
        return array_map([self::class, 'item'], $lista);
    }
}