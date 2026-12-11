<?php

declare(strict_types=1);

namespace App;

use App\Controller\ProdutoController;
use App\Http\Request;
use App\Http\Response;
use App\Http\Router;

final class Routes
{
    /** @param callable():ProdutoController $controllerFactory */
    public static function register(Router $router, callable $controllerFactory): void
    {
        $router->map('GET', '/health', static fn(): Response => Response::json(['status' => 'ok']));

        $router->map('GET', '/produtos', static fn(): Response => $controllerFactory()->listar());
        $router->map('GET', '/produtos/{id:int}', static fn(Request $r, array $p): Response => $controllerFactory()->buscar($r, $p));
        $router->map('POST', '/produtos', static fn(Request $r): Response => $controllerFactory()->cadastrar($r));
        $router->map('PUT', '/produtos/{id:int}', static fn(Request $r, array $p): Response => $controllerFactory()->atualizar($r, $p));
        $router->map('DELETE', '/produtos/{id:int}', static fn(Request $r, array $p): Response => $controllerFactory()->remover($r, $p));
    }
}