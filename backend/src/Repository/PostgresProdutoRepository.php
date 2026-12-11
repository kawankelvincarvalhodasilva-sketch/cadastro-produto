<?php

declare(strict_types=1);

namespace App\Repository;

use App\Domain\Produto;
use PDO;

final class PostgresProdutoRepository implements ProdutoRepository
{
    public function __construct(private readonly PDO $pdo) {}

    public function listarTodos(): array
    {
        $stmt = $this->pdo->query(
            'SELECT id, categoria, nome, descricao, valor, estoque, criado_em, atualizado_em
             FROM produtos
             ORDER BY id DESC'
        );

        $rows = $stmt->fetchAll();
        return array_map([$this, 'hidratar'], $rows);
    }

    public function buscarPorId(int $id): ?Produto
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, categoria, nome, descricao, valor, estoque, criado_em, atualizado_em
             FROM produtos
             WHERE id = :id'
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();

        return $row ? $this->hidratar($row) : null;
    }

    public function buscarPorCategoriaENome(string $categoria, string $nome): ?Produto
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, categoria, nome, descricao, valor, estoque, criado_em, atualizado_em
             FROM produtos
             WHERE LOWER(categoria) = LOWER(:categoria) AND LOWER(nome) = LOWER(:nome)
             LIMIT 1'
        );
        $stmt->execute([
            ':categoria' => $categoria,
            ':nome'      => $nome,
        ]);
        $row = $stmt->fetch();

        return $row ? $this->hidratar($row) : null;
    }

    public function criar(Produto $produto): Produto
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO produtos (categoria, nome, descricao, valor, estoque)
             VALUES (:categoria, :nome, :descricao, :valor, :estoque)
             RETURNING id, categoria, nome, descricao, valor, estoque, criado_em, atualizado_em'
        );
        $stmt->execute([
            ':categoria' => $produto->categoria,
            ':nome'      => $produto->nome,
            ':descricao' => $produto->descricao,
            ':valor'     => number_format($produto->valor, 2, '.', ''),
            ':estoque'   => $produto->estoque,
        ]);

        return $this->hidratar($stmt->fetch());
    }

    public function atualizar(Produto $produto): Produto
    {
        $stmt = $this->pdo->prepare(
            'UPDATE produtos
             SET categoria = :categoria,
                 nome = :nome,
                 descricao = :descricao,
                 valor = :valor,
                 estoque = :estoque,
                 atualizado_em = CURRENT_TIMESTAMP
             WHERE id = :id
             RETURNING id, categoria, nome, descricao, valor, estoque, criado_em, atualizado_em'
        );
        $stmt->execute([
            ':id'        => $produto->id,
            ':categoria' => $produto->categoria,
            ':nome'      => $produto->nome,
            ':descricao' => $produto->descricao,
            ':valor'     => number_format($produto->valor, 2, '.', ''),
            ':estoque'   => $produto->estoque,
        ]);

        return $this->hidratar($stmt->fetch());
    }

    public function remover(int $id): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM produtos WHERE id = :id');
        $stmt->execute([':id' => $id]);
        return $stmt->rowCount() > 0;
    }

    /** @param array<string, mixed> $row */
    private function hidratar(array $row): Produto
    {
        return new Produto(
            id: (int)$row['id'],
            categoria: (string)$row['categoria'],
            nome: (string)$row['nome'],
            descricao: (string)$row['descricao'],
            valor: (float)$row['valor'],
            estoque: (int)$row['estoque'],
            criadoEm: (string)$row['criado_em'],
            atualizadoEm: (string)$row['atualizado_em'],
        );
    }
}