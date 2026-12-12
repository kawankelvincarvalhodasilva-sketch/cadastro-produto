<?php

declare(strict_types=1);

namespace App\Repository;

use App\Domain\Produto;
use PDO;

final class PostgresProdutoRepository implements ProdutoRepository
{
    public function __construct(private readonly PDO $pdo) {}

    public function listar(array $filtros = []): array
    {
        $where = [];
        $params = [];

        if (!empty($filtros['busca'])) {
            $where[] = '(p.nome ILIKE :busca OR p.descricao ILIKE :busca OR c.nome ILIKE :busca)';
            $params[':busca'] = '%' . $filtros['busca'] . '%';
        }

        if (!empty($filtros['categoria_id'])) {
            $where[] = 'p.categoria_id = :categoria_id';
            $params[':categoria_id'] = (int)$filtros['categoria_id'];
        }

        $status = $filtros['status_estoque'] ?? '';
        if ($status === 'alto') {
            $where[] = 'p.estoque > 50';
        } elseif ($status === 'normal') {
            $where[] = 'p.estoque > 15 AND p.estoque <= 50';
        } elseif ($status === 'baixo') {
            $where[] = 'p.estoque >= 6 AND p.estoque <= 15';
        } elseif ($status === 'critico') {
            $where[] = 'p.estoque >= 1 AND p.estoque <= 5';
        } elseif ($status === 'zerado') {
            $where[] = 'p.estoque = 0';
        }

        $sql = 'SELECT p.id, p.categoria_id, c.nome AS categoria_nome, p.nome, p.descricao,
                       p.valor, p.estoque, p.criado_em, p.atualizado_em
                FROM produtos p
                INNER JOIN categorias c ON c.id = p.categoria_id';

        if ($where !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }

        $sql .= ' ORDER BY p.id DESC';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return array_map([$this, 'hidratar'], $stmt->fetchAll());
    }

    public function buscarPorId(int $id): ?Produto
    {
        $stmt = $this->pdo->prepare(
            'SELECT p.id, p.categoria_id, c.nome AS categoria_nome, p.nome, p.descricao,
                    p.valor, p.estoque, p.criado_em, p.atualizado_em
             FROM produtos p
             INNER JOIN categorias c ON c.id = p.categoria_id
             WHERE p.id = :id'
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();

        return $row ? $this->hidratar($row) : null;
    }

    public function buscarPorCategoriaENome(int $categoriaId, string $nome): ?Produto
    {
        $stmt = $this->pdo->prepare(
            'SELECT p.id, p.categoria_id, c.nome AS categoria_nome, p.nome, p.descricao,
                    p.valor, p.estoque, p.criado_em, p.atualizado_em
             FROM produtos p
             INNER JOIN categorias c ON c.id = p.categoria_id
             WHERE p.categoria_id = :categoria_id AND LOWER(p.nome) = LOWER(:nome)
             LIMIT 1'
        );
        $stmt->execute([
            ':categoria_id' => $categoriaId,
            ':nome'         => $nome,
        ]);
        $row = $stmt->fetch();

        return $row ? $this->hidratar($row) : null;
    }

    public function possuiMovimentacoes(int $id): bool
    {
        $stmt = $this->pdo->prepare('SELECT 1 FROM movimentacoes_estoque WHERE produto_id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        return (bool)$stmt->fetchColumn();
    }

    public function criar(Produto $produto): Produto
    {
        $stmt = $this->pdo->prepare(
            'WITH inserido AS (
                INSERT INTO produtos (categoria_id, nome, descricao, valor, estoque)
                VALUES (:categoria_id, :nome, :descricao, :valor, :estoque)
                RETURNING *
            )
            SELECT i.id, i.categoria_id, c.nome AS categoria_nome, i.nome, i.descricao,
                   i.valor, i.estoque, i.criado_em, i.atualizado_em
            FROM inserido i
            INNER JOIN categorias c ON c.id = i.categoria_id'
        );
        $stmt->execute([
            ':categoria_id' => $produto->categoriaId,
            ':nome'         => $produto->nome,
            ':descricao'    => $produto->descricao,
            ':valor'        => number_format($produto->valor, 2, '.', ''),
            ':estoque'      => $produto->estoque,
        ]);

        return $this->hidratar($stmt->fetch());
    }

    public function atualizar(Produto $produto): Produto
    {
        $stmt = $this->pdo->prepare(
            'WITH atualizado AS (
                UPDATE produtos
                SET categoria_id = :categoria_id,
                    nome = :nome,
                    descricao = :descricao,
                    valor = :valor,
                    estoque = :estoque,
                    atualizado_em = CURRENT_TIMESTAMP
                WHERE id = :id
                RETURNING *
            )
            SELECT a.id, a.categoria_id, c.nome AS categoria_nome, a.nome, a.descricao,
                   a.valor, a.estoque, a.criado_em, a.atualizado_em
            FROM atualizado a
            INNER JOIN categorias c ON c.id = a.categoria_id'
        );
        $stmt->execute([
            ':id'           => $produto->id,
            ':categoria_id' => $produto->categoriaId,
            ':nome'         => $produto->nome,
            ':descricao'    => $produto->descricao,
            ':valor'        => number_format($produto->valor, 2, '.', ''),
            ':estoque'      => $produto->estoque,
        ]);

        return $this->hidratar($stmt->fetch());
    }

    public function atualizarSaldoEstoque(int $id, int $novoEstoque): Produto
    {
        $stmt = $this->pdo->prepare(
            'WITH atualizado AS (
                UPDATE produtos
                SET estoque = :estoque,
                    atualizado_em = CURRENT_TIMESTAMP
                WHERE id = :id
                RETURNING *
            )
            SELECT a.id, a.categoria_id, c.nome AS categoria_nome, a.nome, a.descricao,
                   a.valor, a.estoque, a.criado_em, a.atualizado_em
            FROM atualizado a
            INNER JOIN categorias c ON c.id = a.categoria_id'
        );
        $stmt->execute([
            ':id'      => $id,
            ':estoque' => $novoEstoque,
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
            categoriaId: (int)$row['categoria_id'],
            nome: (string)$row['nome'],
            descricao: (string)$row['descricao'],
            valor: (float)$row['valor'],
            estoque: (int)$row['estoque'],
            categoriaNome: (string)($row['categoria_nome'] ?? ''),
            criadoEm: (string)$row['criado_em'],
            atualizadoEm: (string)$row['atualizado_em'],
        );
    }
}