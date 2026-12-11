<?php

declare(strict_types=1);

namespace App\Repository;

use App\Domain\Produto;

interface ProdutoRepository
{
    /** @return Produto[] */
    public function listarTodos(): array;

    public function buscarPorId(int $id): ?Produto;

    public function buscarPorCategoriaENome(string $categoria, string $nome): ?Produto;

    public function criar(Produto $produto): Produto;

    public function atualizar(Produto $produto): Produto;

    public function remover(int $id): bool;
}