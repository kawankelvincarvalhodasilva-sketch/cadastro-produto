<?php

declare(strict_types=1);

namespace App\Repository;

use App\Domain\Produto;

interface ProdutoRepository
{
    /**
     * @param array{busca?:string,categoria_id?:int,status_estoque?:string} $filtros
     * @return Produto[]
     */
    public function listar(array $filtros = []): array;

    public function buscarPorId(int $id): ?Produto;

    public function buscarPorCategoriaENome(int $categoriaId, string $nome): ?Produto;

    public function possuiMovimentacoes(int $id): bool;

    public function criar(Produto $produto): Produto;

    public function atualizar(Produto $produto): Produto;

    public function atualizarSaldoEstoque(int $id, int $novoEstoque): Produto;

    public function remover(int $id): bool;
}