<?php

declare(strict_types=1);

namespace App\Http;

use App\Domain\Produto;

final class ProdutoPresenter
{
    /** @return array<string, mixed> */
    public static function item(Produto $produto): array
    {
        return [
            'id'           => $produto->id,
            'categoria_id' => $produto->categoriaId,
            'categoria'    => $produto->categoriaNome,
            'nome'         => $produto->nome,
            'descricao'    => $produto->descricao,
            'valor'        => $produto->valor,
            'estoque'      => $produto->estoque,
        ];
    }

    /**
     * @param Produto[] $produtos
     * @return array<int, array<string, mixed>>
     */
    public static function colecao(array $produtos): array
    {
        return array_map([self::class, 'item'], $produtos);
    }
}