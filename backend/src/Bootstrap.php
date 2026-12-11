<?php

declare(strict_types=1);

namespace App;

use App\Config\Config;
use App\Controller\ProdutoController;
use App\Database\Connection;
use App\Domain\ProdutoValidator;
use App\Http\Cors;
use App\Http\ErrorHandler;
use App\Http\Request;
use App\Http\Response;
use App\Http\ResponseEmitter;
use App\Http\Router;
use App\Repository\PostgresProdutoRepository;
use App\Service\ProdutoService;
use Throwable;

final class Bootstrap
{
    public function run(): void
    {
        $request = Request::fromGlobals();
        $cors = new Cors(Config::corsAllowedOrigins());
        $corsHeaders = $cors->headers($request->header('origin'));

        if ($request->method === 'OPTIONS') {
            (new ResponseEmitter())->emit(Response::empty(204)->withHeaders($corsHeaders));
            return;
        }

        $router = new Router();
        Routes::register($router, fn(): ProdutoController => $this->produtoController());

        try {
            $response = $router->dispatch($request);
        } catch (Throwable $e) {
            $response = (new ErrorHandler())->handle($e);
        }

        (new ResponseEmitter())->emit($response->withHeaders($corsHeaders));
    }

    private function produtoController(): ProdutoController
    {
        $pdo = Connection::create(Config::dbConfig());
        $repository = new PostgresProdutoRepository($pdo);
        $validator = new ProdutoValidator();
        $service = new ProdutoService($repository, $validator);

        return new ProdutoController($service);
    }
}