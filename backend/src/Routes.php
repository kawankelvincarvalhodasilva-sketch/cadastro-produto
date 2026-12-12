<?php

declare(strict_types=1);

namespace App;

use App\Controller\AuditoriaController;
use App\Controller\CategoriaController;
use App\Controller\EstoqueController;
use App\Controller\ProdutoController;
use App\Http\Request;
use App\Http\Response;
use App\Http\Router;

final class Routes
{
    /**
     * @param array{
     *   produtos: callable():ProdutoController,
     *   categorias: callable():CategoriaController,
     *   estoque: callable():EstoqueController,
     *   auditoria: callable():AuditoriaController
     * } $factories
     */
    public static function register(Router $router, array $factories): void
    {
        $router->map('GET', '/health', static fn(): Response => Response::json(['status' => 'ok', 'app' => 'Estoque ON']));

        // Categorias
        $router->map('GET', '/categorias', static fn(): Response => ($factories['categorias'])()->listar());
        $router->map('GET', '/categorias/{id:int}', static fn(Request $r, array $p): Response => ($factories['categorias'])()->buscar($r, $p));
        $router->map('POST', '/categorias', static fn(Request $r): Response => ($factories['categorias'])()->cadastrar($r));
        $router->map('PUT', '/categorias/{id:int}', static fn(Request $r, array $p): Response => ($factories['categorias'])()->atualizar($r, $p));
        $router->map('DELETE', '/categorias/{id:int}', static fn(Request $r, array $p): Response => ($factories['categorias'])()->remover($r, $p));

        // Produtos
        $router->map('GET', '/produtos', static fn(Request $r): Response => ($factories['produtos'])()->listar($r));
        $router->map('GET', '/produtos/{id:int}', static fn(Request $r, array $p): Response => ($factories['produtos'])()->buscar($r, $p));
        $router->map('POST', '/produtos', static fn(Request $r): Response => ($factories['produtos'])()->cadastrar($r));
        $router->map('PUT', '/produtos/{id:int}', static fn(Request $r, array $p): Response => ($factories['produtos'])()->atualizar($r, $p));
        $router->map('DELETE', '/produtos/{id:int}', static fn(Request $r, array $p): Response => ($factories['produtos'])()->remover($r, $p));

        // Movimentações de Estoque
        $router->map('GET', '/movimentacoes', static fn(Request $r): Response => ($factories['estoque'])()->listar($r));
        $router->map('POST', '/movimentacoes', static fn(Request $r): Response => ($factories['estoque'])()->registrar($r));

        // Auditoria (Somente leitura - Imutável)
        $router->map('GET', '/auditoria', static fn(Request $r): Response => ($factories['auditoria'])()->listar($r));
    }
}