<?php

declare(strict_types=1);

namespace App\Controller;

use App\Http\AuditoriaPresenter;
use App\Http\Request;
use App\Http\Response;
use App\Service\AuditoriaService;

final class AuditoriaController
{
    public function __construct(private readonly AuditoriaService $service) {}

    public function listar(Request $request): Response
    {
        $filtros = [];
        $entidade = trim($request->query('entidade'));
        if ($entidade !== '') {
            $filtros['entidade'] = $entidade;
        }

        $acao = trim($request->query('acao'));
        if ($acao !== '') {
            $filtros['acao'] = $acao;
        }

        $logs = $this->service->listar($filtros);
        return Response::json([
            'data' => AuditoriaPresenter::colecao($logs),
            'meta' => ['total' => count($logs)],
        ]);
    }
}