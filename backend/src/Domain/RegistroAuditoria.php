<?php

declare(strict_types=1);

namespace App\Domain;

final readonly class RegistroAuditoria
{
    /**
     * @param array<string, mixed>|null $dadosAnteriores
     * @param array<string, mixed>|null $dadosNovos
     */
    public function __construct(
        public ?int $id,
        public string $entidade,
        public int $entidadeId,
        public string $acao,
        public ?array $dadosAnteriores,
        public ?array $dadosNovos,
        public string $ipOrigem = '127.0.0.1',
        public ?string $criadoEm = null,
    ) {}
}