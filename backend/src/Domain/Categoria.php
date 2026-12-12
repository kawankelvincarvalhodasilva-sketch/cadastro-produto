<?php

declare(strict_types=1);

namespace App\Domain;

final readonly class Categoria
{
    public function __construct(
        public ?int $id,
        public string $nome,
        public string $descricao = '',
        public int $totalProdutos = 0,
        public ?string $criadoEm = null,
        public ?string $atualizadoEm = null,
    ) {}
}