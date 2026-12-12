<?php

declare(strict_types=1);

namespace App\Repository;

use App\Domain\RegistroAuditoria;
use PDO;

final class PostgresAuditoriaRepository implements AuditoriaRepository
{
    public function __construct(private readonly PDO $pdo) {}

    public function listar(array $filtros = []): array
    {
        $where = [];
        $params = [];

        if (!empty($filtros['entidade'])) {
            $where[] = 'entidade = :entidade';
            $params[':entidade'] = strtoupper((string)$filtros['entidade']);
        }

        if (!empty($filtros['acao'])) {
            $where[] = 'acao = :acao';
            $params[':acao'] = strtoupper((string)$filtros['acao']);
        }

        $sql = 'SELECT id, entidade, entidade_id, acao, dados_anteriores, dados_novos, ip_origem, criado_em
                FROM auditoria_logs';

        if ($where !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }

        $sql .= ' ORDER BY id DESC LIMIT 200';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return array_map([$this, 'hidratar'], $stmt->fetchAll());
    }

    public function registrar(RegistroAuditoria $registro): RegistroAuditoria
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO auditoria_logs
                (entidade, entidade_id, acao, dados_anteriores, dados_novos, ip_origem)
             VALUES
                (:entidade, :entidade_id, :acao, :dados_anteriores::jsonb, :dados_novos::jsonb, :ip_origem)
             RETURNING id, entidade, entidade_id, acao, dados_anteriores, dados_novos, ip_origem, criado_em'
        );

        $stmt->execute([
            ':entidade'         => $registro->entidade,
            ':entidade_id'      => $registro->entidadeId,
            ':acao'             => $registro->acao,
            ':dados_anteriores' => $registro->dadosAnteriores !== null
                ? json_encode($registro->dadosAnteriores, JSON_UNESCAPED_UNICODE)
                : null,
            ':dados_novos'      => $registro->dadosNovos !== null
                ? json_encode($registro->dadosNovos, JSON_UNESCAPED_UNICODE)
                : null,
            ':ip_origem'        => $registro->ipOrigem,
        ]);

        return $this->hidratar($stmt->fetch());
    }

    /** @param array<string, mixed> $row */
    private function hidratar(array $row): RegistroAuditoria
    {
        $antes = is_string($row['dados_anteriores'])
            ? json_decode($row['dados_anteriores'], true)
            : $row['dados_anteriores'];

        $depois = is_string($row['dados_novos'])
            ? json_decode($row['dados_novos'], true)
            : $row['dados_novos'];

        return new RegistroAuditoria(
            id: (int)$row['id'],
            entidade: (string)$row['entidade'],
            entidadeId: (int)$row['entidade_id'],
            acao: (string)$row['acao'],
            dadosAnteriores: is_array($antes) ? $antes : null,
            dadosNovos: is_array($depois) ? $depois : null,
            ipOrigem: (string)$row['ip_origem'],
            criadoEm: (string)$row['criado_em'],
        );
    }
}