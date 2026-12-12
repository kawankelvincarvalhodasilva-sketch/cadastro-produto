<?php

declare(strict_types=1);

namespace App\Http;

use App\Domain\RegistroAuditoria;

final class AuditoriaPresenter
{
    /** @return array<string, mixed> */
    public static function item(RegistroAuditoria $r): array
    {
        return [
            'id'               => $r->id,
            'entidade'         => $r->entidade,
            'entidade_id'      => $r->entidadeId,
            'acao'             => $r->acao,
            'dados_anteriores' => $r->dadosAnteriores,
            'dados_novos'      => $r->dadosNovos,
            'ip_origem'        => $r->ipOrigem,
            'criado_em'        => $r->criadoEm,
        ];
    }

    /**
     * @param RegistroAuditoria[] $lista
     * @return array<int, array<string, mixed>>
     */
    public static function colecao(array $lista): array
    {
        return array_map([self::class, 'item'], $lista);
    }
}