<?php

declare(strict_types=1);

namespace App\Repository;

use App\Domain\MovimentacaoEstoque;

interface MovimentacaoRepository
{
    /**
     * @param array{produto_id?:int,direcao?:string} $filtros
     * @return MovimentacaoEstoque[]
     */
    public function listar(array $filtros = []): array;

    public function registrar(MovimentacaoEstoque $movimentacao): MovimentacaoEstoque;
}