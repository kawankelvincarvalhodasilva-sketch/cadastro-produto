<?php

declare(strict_types=1);

namespace App;

use App\Config\Config;
use App\Controller\AuditoriaController;
use App\Controller\CategoriaController;
use App\Controller\EstoqueController;
use App\Controller\ProdutoController;
use App\Database\Connection;
use App\Domain\CategoriaValidator;
use App\Domain\MovimentacaoValidator;
use App\Domain\ProdutoValidator;
use App\Http\Cors;
use App\Http\ErrorHandler;
use App\Http\Request;
use App\Http\Response;
use App\Http\ResponseEmitter;
use App\Http\Router;
use App\Repository\PdoTransactionManager;
use App\Repository\PostgresAuditoriaRepository;
use App\Repository\PostgresCategoriaRepository;
use App\Repository\PostgresMovimentacaoRepository;
use App\Repository\PostgresProdutoRepository;
use App\Service\AuditoriaService;
use App\Service\CategoriaService;
use App\Service\EstoqueService;
use App\Service\ProdutoService;
use PDO;
use Throwable;

final class Bootstrap
{
    private ?PDO $pdo = null;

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
        Routes::register($router, [
            'produtos'   => fn(): ProdutoController => $this->produtoController(),
            'categorias' => fn(): CategoriaController => $this->categoriaController(),
            'estoque'    => fn(): EstoqueController => $this->estoqueController(),
            'auditoria'  => fn(): AuditoriaController => $this->auditoriaController(),
        ]);

        try {
            $response = $router->dispatch($request);
        } catch (Throwable $e) {
            $response = (new ErrorHandler())->handle($e);
        }

        (new ResponseEmitter())->emit($response->withHeaders($corsHeaders));
    }

    private function pdo(): PDO
    {
        if ($this->pdo === null) {
            $this->pdo = Connection::create(Config::dbConfig());
        }
        return $this->pdo;
    }

    private function auditoriaService(): AuditoriaService
    {
        return new AuditoriaService(new PostgresAuditoriaRepository($this->pdo()));
    }

    private function categoriaController(): CategoriaController
    {
        $pdo = $this->pdo();
        return new CategoriaController(new CategoriaService(
            new PostgresCategoriaRepository($pdo),
            new CategoriaValidator(),
            $this->auditoriaService(),
            new PdoTransactionManager($pdo)
        ));
    }

    private function produtoController(): ProdutoController
    {
        $pdo = $this->pdo();
        return new ProdutoController(new ProdutoService(
            new PostgresProdutoRepository($pdo),
            new PostgresCategoriaRepository($pdo),
            new ProdutoValidator(),
            $this->auditoriaService(),
            new PdoTransactionManager($pdo)
        ));
    }

    private function estoqueController(): EstoqueController
    {
        $pdo = $this->pdo();
        return new EstoqueController(new EstoqueService(
            new PostgresProdutoRepository($pdo),
            new PostgresMovimentacaoRepository($pdo),
            new MovimentacaoValidator(),
            $this->auditoriaService(),
            new PdoTransactionManager($pdo)
        ));
    }

    private function auditoriaController(): AuditoriaController
    {
        return new AuditoriaController($this->auditoriaService());
    }
}