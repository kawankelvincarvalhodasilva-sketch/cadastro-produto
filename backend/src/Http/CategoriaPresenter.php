<?php

declare(strict_types=1);

namespace App\Http;

use App\Domain\Categoria;

final class CategoriaPresenter
{
    /** @return array<string, mixed> */
    public static function item(Categoria $c): array
    {
        return [
            'id'             => $c->id,
            'nome'           => $c->nome,
            'descricao'      => $c->descricao,
            'total_produtos' => $c->totalProdutos,
        ];
    }

    /**
     * @param Categoria[] $categorias
     * @return array<int, array<string, mixed>>
     */
    public static function colecao(array $categorias): array
    {
        return array_map([self::class, 'item'], $categorias);
    }
}