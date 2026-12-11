<?php

declare(strict_types=1);

use App\Domain\Produto;
use App\Repository\ProdutoRepository;

final class ProdutoRepositoryEmMemoria implements ProdutoRepository
{
    /** @var array<int, Produto> */
    private array $itens = [];
    private int $seq = 1;

    public function listarTodos(): array
    {
        $lista = array_values($this->itens);
        usort($lista, static fn(Produto $a, Produto $b): int => ($b->id ?? 0) <=> ($a->id ?? 0));
        return $lista;
    }

    public function buscarPorId(int $id): ?Produto
    {
        return $this->itens[$id] ?? null;
    }

    public function buscarPorCategoriaENome(string $categoria, string $nome): ?Produto
    {
        foreach ($this->itens as $item) {
            if (
                mb_strtolower($item->categoria) === mb_strtolower($categoria) &&
                mb_strtolower($item->nome) === mb_strtolower($nome)
            ) {
                return $item;
            }
        }
        return null;
    }

    public function criar(Produto $produto): Produto
    {
        $id = $this->seq++;
        $novo = new Produto(
            id: $id,
            categoria: $produto->categoria,
            nome: $produto->nome,
            descricao: $produto->descricao,
            valor: $produto->valor,
            estoque: $produto->estoque,
            criadoEm: '2026-01-01T00:00:00Z',
            atualizadoEm: '2026-01-01T00:00:00Z',
        );
        $this->itens[$id] = $novo;
        return $novo;
    }

    public function atualizar(Produto $produto): Produto
    {
        $atualizado = new Produto(
            id: $produto->id,
            categoria: $produto->categoria,
            nome: $produto->nome,
            descricao: $produto->descricao,
            valor: $produto->valor,
            estoque: $produto->estoque,
            criadoEm: $produto->criadoEm ?? '2026-01-01T00:00:00Z',
            atualizadoEm: '2026-01-01T00:00:00Z',
        );
        $this->itens[(int)$produto->id] = $atualizado;
        return $atualizado;
    }

    public function remover(int $id): bool
    {
        if (!isset($this->itens[$id])) {
            return false;
        }
        unset($this->itens[$id]);
        return true;
    }
}