<?php

declare(strict_types=1);

namespace App\Domain;

final readonly class Produto
{
    public function __construct(
        public ?int $id,
        public int $categoriaId,
        public string $nome,
        public string $descricao,
        public float $valor,
        public int $estoque,
        public string $categoriaNome = '',
        public ?string $criadoEm = null,
        public ?string $atualizadoEm = null,
    ) {}
}