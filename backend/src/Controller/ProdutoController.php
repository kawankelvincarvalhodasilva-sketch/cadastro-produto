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

    public function listar(): Response
    {
        $produtos = $this->service->listar();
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
        $payload = $request->jsonBody();
        $produto = $this->service->cadastrar($payload);

        return Response::json([
            'data' => ProdutoPresenter::item($produto),
        ], 201)->withHeader('Location', '/produtos/' . $produto->id);
    }

    public function atualizar(Request $request, array $params): Response
    {
        $payload = $request->jsonBody();
        $produto = $this->service->atualizar((int)$params['id'], $payload);

        return Response::json([
            'data' => ProdutoPresenter::item($produto),
        ]);
    }

    public function remover(Request $request, array $params): Response
    {
        $this->service->remover((int)$params['id']);
        return Response::empty(204);
    }
}