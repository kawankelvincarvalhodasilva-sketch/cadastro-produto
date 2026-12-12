<?php

declare(strict_types=1);

namespace App\Controller;

use App\Http\MovimentacaoPresenter;
use App\Http\Request;
use App\Http\Response;
use App\Service\EstoqueService;

final class EstoqueController
{
    public function __construct(private readonly EstoqueService $service) {}

    public function listar(Request $request): Response
    {
        $filtros = [];
        $prodId = $request->query('produto_id');
        if ($prodId !== '' && ctype_digit($prodId)) {
            $filtros['produto_id'] = (int)$prodId;
        }

        $direcao = trim($request->query('direcao'));
        if ($direcao !== '') {
            $filtros['direcao'] = $direcao;
        }

        $lista = $this->service->listarMovimentacoes($filtros);
        return Response::json([
            'data' => MovimentacaoPresenter::colecao($lista),
            'meta' => ['total' => count($lista)],
        ]);
    }

    public function registrar(Request $request): Response
    {
        $mov = $this->service->movimentar($request->jsonBody(), $request->remoteAddr);
        return Response::json([
            'data' => MovimentacaoPresenter::item($mov),
        ], 201);
    }
}