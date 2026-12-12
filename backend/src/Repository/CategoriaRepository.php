<?php

declare(strict_types=1);

namespace App\Repository;

use App\Domain\Categoria;

interface CategoriaRepository
{
    /** @return Categoria[] */
    public function listarTodas(): array;

    public function buscarPorId(int $id): ?Categoria;

    public function buscarPorNome(string $nome): ?Categoria;

    public function contarProdutosVinculados(int $id): int;

    public function criar(Categoria $categoria): Categoria;

    public function atualizar(Categoria $categoria): Categoria;

    public function remover(int $id): bool;
}