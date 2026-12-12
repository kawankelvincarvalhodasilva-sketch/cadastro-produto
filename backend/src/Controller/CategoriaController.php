<?php

declare(strict_types=1);

namespace App\Controller;

use App\Http\CategoriaPresenter;
use App\Http\Request;
use App\Http\Response;
use App\Service\CategoriaService;

final class CategoriaController
{
    public function __construct(private readonly CategoriaService $service) {}

    public function listar(): Response
    {
        $categorias = $this->service->listar();
        return Response::json([
            'data' => CategoriaPresenter::colecao($categorias),
            'meta' => ['total' => count($categorias)],
        ]);
    }

    public function buscar(Request $request, array $params): Response
    {
        $categoria = $this->service->buscar((int)$params['id']);
        return Response::json([
            'data' => CategoriaPresenter::item($categoria),
        ]);
    }

    public function cadastrar(Request $request): Response
    {
        $categoria = $this->service->cadastrar($request->jsonBody(), $request->remoteAddr);
        return Response::json([
            'data' => CategoriaPresenter::item($categoria),
        ], 201)->withHeader('Location', '/categorias/' . $categoria->id);
    }

    public function atualizar(Request $request, array $params): Response
    {
        $categoria = $this->service->atualizar((int)$params['id'], $request->jsonBody(), $request->remoteAddr);
        return Response::json([
            'data' => CategoriaPresenter::item($categoria),
        ]);
    }

    public function remover(Request $request, array $params): Response
    {
        $this->service->remover((int)$params['id'], $request->remoteAddr);
        return Response::empty(204);
    }
}