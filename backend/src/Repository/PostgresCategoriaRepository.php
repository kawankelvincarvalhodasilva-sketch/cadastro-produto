<?php

declare(strict_types=1);

namespace App\Repository;

use App\Domain\Categoria;
use PDO;

final class PostgresCategoriaRepository implements CategoriaRepository
{
    public function __construct(private readonly PDO $pdo) {}

    public function listarTodas(): array
    {
        $stmt = $this->pdo->query(
            'SELECT c.id, c.nome, c.descricao, c.criado_em, c.atualizado_em,
                    COUNT(p.id)::int AS total_produtos
             FROM categorias c
             LEFT JOIN produtos p ON p.categoria_id = c.id
             GROUP BY c.id
             ORDER BY c.nome ASC'
        );

        return array_map([$this, 'hidratar'], $stmt->fetchAll());
    }

    public function buscarPorId(int $id): ?Categoria
    {
        $stmt = $this->pdo->prepare(
            'SELECT c.id, c.nome, c.descricao, c.criado_em, c.atualizado_em,
                    COUNT(p.id)::int AS total_produtos
             FROM categorias c
             LEFT JOIN produtos p ON p.categoria_id = c.id
             WHERE c.id = :id
             GROUP BY c.id'
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();

        return $row ? $this->hidratar($row) : null;
    }

    public function buscarPorNome(string $nome): ?Categoria
    {
        $stmt = $this->pdo->prepare(
            'SELECT c.id, c.nome, c.descricao, c.criado_em, c.atualizado_em, 0 AS total_produtos
             FROM categorias c
             WHERE LOWER(c.nome) = LOWER(:nome)
             LIMIT 1'
        );
        $stmt->execute([':nome' => $nome]);
        $row = $stmt->fetch();

        return $row ? $this->hidratar($row) : null;
    }

    public function contarProdutosVinculados(int $id): int
    {
        $stmt = $this->pdo->prepare('SELECT COUNT(*)::int FROM produtos WHERE categoria_id = :id');
        $stmt->execute([':id' => $id]);
        return (int)$stmt->fetchColumn();
    }

    public function criar(Categoria $categoria): Categoria
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO categorias (nome, descricao)
             VALUES (:nome, :descricao)
             RETURNING id, nome, descricao, criado_em, atualizado_em, 0 AS total_produtos'
        );
        $stmt->execute([
            ':nome'      => $categoria->nome,
            ':descricao' => $categoria->descricao,
        ]);

        return $this->hidratar($stmt->fetch());
    }

    public function atualizar(Categoria $categoria): Categoria
    {
        $stmt = $this->pdo->prepare(
            'UPDATE categorias
             SET nome = :nome,
                 descricao = :descricao,
                 atualizado_em = CURRENT_TIMESTAMP
             WHERE id = :id
             RETURNING id, nome, descricao, criado_em, atualizado_em,
                       (SELECT COUNT(*)::int FROM produtos WHERE categoria_id = :id) AS total_produtos'
        );
        $stmt->execute([
            ':id'        => $categoria->id,
            ':nome'      => $categoria->nome,
            ':descricao' => $categoria->descricao,
        ]);

        return $this->hidratar($stmt->fetch());
    }

    public function remover(int $id): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM categorias WHERE id = :id');
        $stmt->execute([':id' => $id]);
        return $stmt->rowCount() > 0;
    }

    /** @param array<string, mixed> $row */
    private function hidratar(array $row): Categoria
    {
        return new Categoria(
            id: (int)$row['id'],
            nome: (string)$row['nome'],
            descricao: (string)$row['descricao'],
            totalProdutos: (int)($row['total_produtos'] ?? 0),
            criadoEm: (string)$row['criado_em'],
            atualizadoEm: (string)$row['atualizado_em'],
        );
    }
}