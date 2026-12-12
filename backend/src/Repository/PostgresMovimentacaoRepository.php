<?php

declare(strict_types=1);

namespace App\Repository;

use App\Domain\MovimentacaoEstoque;
use PDO;

final class PostgresMovimentacaoRepository implements MovimentacaoRepository
{
    public function __construct(private readonly PDO $pdo) {}

    public function listar(array $filtros = []): array
    {
        $where = [];
        $params = [];

        if (!empty($filtros['produto_id'])) {
            $where[] = 'm.produto_id = :produto_id';
            $params[':produto_id'] = (int)$filtros['produto_id'];
        }

        if (!empty($filtros['direcao'])) {
            $where[] = 'm.direcao = :direcao';
            $params[':direcao'] = strtoupper((string)$filtros['direcao']);
        }

        $sql = 'SELECT m.id, m.produto_id, p.nome AS produto_nome, c.nome AS categoria_nome,
                       m.direcao, m.tipo, m.quantidade, m.saldo_anterior, m.saldo_posterior,
                       m.observacao, m.criado_em
                FROM movimentacoes_estoque m
                INNER JOIN produtos p ON p.id = m.produto_id
                INNER JOIN categorias c ON c.id = p.categoria_id';

        if ($where !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }

        $sql .= ' ORDER BY m.id DESC LIMIT 200';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return array_map([$this, 'hidratar'], $stmt->fetchAll());
    }

    public function registrar(MovimentacaoEstoque $movimentacao): MovimentacaoEstoque
    {
        $stmt = $this->pdo->prepare(
            'WITH inserida AS (
                INSERT INTO movimentacoes_estoque
                    (produto_id, direcao, tipo, quantidade, saldo_anterior, saldo_posterior, observacao)
                VALUES
                    (:produto_id, :direcao, :tipo, :quantidade, :saldo_anterior, :saldo_posterior, :observacao)
                RETURNING *
            )
            SELECT i.id, i.produto_id, p.nome AS produto_nome, c.nome AS categoria_nome,
                   i.direcao, i.tipo, i.quantidade, i.saldo_anterior, i.saldo_posterior,
                   i.observacao, i.criado_em
            FROM inserida i
            INNER JOIN produtos p ON p.id = i.produto_id
            INNER JOIN categorias c ON c.id = p.categoria_id'
        );

        $stmt->execute([
            ':produto_id'      => $movimentacao->produtoId,
            ':direcao'         => $movimentacao->direcao,
            ':tipo'            => $movimentacao->tipo,
            ':quantidade'      => $movimentacao->quantidade,
            ':saldo_anterior'  => $movimentacao->saldoAnterior,
            ':saldo_posterior' => $movimentacao->saldoPosterior,
            ':observacao'      => $movimentacao->observacao,
        ]);

        return $this->hidratar($stmt->fetch());
    }

    /** @param array<string, mixed> $row */
    private function hidratar(array $row): MovimentacaoEstoque
    {
        return new MovimentacaoEstoque(
            id: (int)$row['id'],
            produtoId: (int)$row['produto_id'],
            direcao: (string)$row['direcao'],
            tipo: (string)$row['tipo'],
            quantidade: (int)$row['quantidade'],
            saldoAnterior: (int)$row['saldo_anterior'],
            saldoPosterior: (int)$row['saldo_posterior'],
            observacao: (string)$row['observacao'],
            produtoNome: (string)($row['produto_nome'] ?? ''),
            categoriaNome: (string)($row['categoria_nome'] ?? ''),
            criadoEm: (string)$row['criado_em'],
        );
    }
}