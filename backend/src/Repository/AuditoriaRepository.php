<?php

declare(strict_types=1);

namespace App\Repository;

use App\Domain\RegistroAuditoria;

interface AuditoriaRepository
{
    /**
     * @param array{entidade?:string,acao?:string} $filtros
     * @return RegistroAuditoria[]
     */
    public function listar(array $filtros = []): array;

    public function registrar(RegistroAuditoria $registro): RegistroAuditoria;
}