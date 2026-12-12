<?php

declare(strict_types=1);

namespace App\Controller;

use App\Http\ProdutoPresenter;
use App\Http\Request;
use App\Http\Response;
use App\Service\ProdutoService;

final class ProdutoController
{
    public function __construct(private readonly ProdutoService $service) {}

    public function listar(Request $request): Response
    {
        $filtros = [];
        $busca = trim($request->query('busca'));
        if ($busca !== '') {
            $filtros['busca'] = $busca;
        }

        $catId = $request->query('categoria_id');
        if ($catId !== '' && ctype_digit($catId)) {
            $filtros['categoria_id'] = (int)$catId;
        }

        $statusEstoque = trim($request->query('status_estoque'));
        if ($statusEstoque !== '') {
            $filtros['status_estoque'] = $statusEstoque;
        }

        $produtos = $this->service->listar($filtros);
        return Response::json([
            'data' => ProdutoPresenter::colecao($produtos),
            'meta' => ['total' => count($produtos)],
        ]);
    }

    public function buscar(Request $request, array $params): Response
    {
        $produto = $this->service->buscar((int)$params['id']);
        return Response::json([
            'data' => ProdutoPresenter::item($produto),
        ]);
    }

    public function cadastrar(Request $request): Response
    {
        $produto = $this->service->cadastrar($request->jsonBody(), $request->remoteAddr);
        return Response::json([
            'data' => ProdutoPresenter::item($produto),
        ], 201)->withHeader('Location', '/produtos/' . $produto->id);
    }

    public function atualizar(Request $request, array $params): Response
    {
        $produto = $this->service->atualizar((int)$params['id'], $request->jsonBody(), $request->remoteAddr);
        return Response::json([
            'data' => ProdutoPresenter::item($produto),
        ]);
    }

    public function remover(Request $request, array $params): Response
    {
        $this->service->remover((int)$params['id'], $request->remoteAddr);
        return Response::empty(204);
    }
}