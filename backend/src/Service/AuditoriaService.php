<?php

declare(strict_types=1);

namespace App\Service;

use App\Domain\RegistroAuditoria;
use App\Repository\AuditoriaRepository;

final class AuditoriaService
{
    public function __construct(private readonly AuditoriaRepository $repository) {}

    /**
     * @param array{entidade?:string,acao?:string} $filtros
     * @return RegistroAuditoria[]
     */
    public function listar(array $filtros = []): array
    {
        return $this->repository->listar($filtros);
    }

    /**
     * @param array<string, mixed>|null $antes
     * @param array<string, mixed>|null $depois
     */
    public function registrar(
        string $entidade,
        int $entidadeId,
        string $acao,
        ?array $antes,
        ?array $depois,
        string $ipOrigem = '127.0.0.1'
    ): void {
        $this->repository->registrar(new RegistroAuditoria(
            id: null,
            entidade: strtoupper($entidade),
            entidadeId: $entidadeId,
            acao: strtoupper($acao),
            dadosAnteriores: $antes,
            dadosNovos: $depois,
            ipOrigem: $ipOrigem,
        ));
    }
}