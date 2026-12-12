<?php

declare(strict_types=1);

namespace App\Domain;

final readonly class MovimentacaoEstoque
{
    public function __construct(
        public ?int $id,
        public int $produtoId,
        public string $direcao,
        public string $tipo,
        public int $quantidade,
        public int $saldoAnterior,
        public int $saldoPosterior,
        public string $observacao = '',
        public string $produtoNome = '',
        public string $categoriaNome = '',
        public ?string $criadoEm = null,
    ) {}
}