<?php

declare(strict_types=1);

require_once __DIR__ . '/../src/autoload.php';
require_once __DIR__ . '/assertivas.php';
require_once __DIR__ . '/repositorioEmMemoria.php';
require_once __DIR__ . '/contrato.php';

use App\Config\Config;
use App\Database\Connection;
use App\Domain\CategoriaValidator;
use App\Domain\MovimentacaoValidator;
use App\Domain\ProdutoValidator;
use App\Exception\HttpException;
use App\Exception\ValidationException;
use App\Repository\PostgresCategoriaRepository;
use App\Repository\PostgresProdutoRepository;
use App\Service\AuditoriaService;
use App\Service\CategoriaService;
use App\Service\EstoqueService;
use App\Service\ProdutoService;

$total = 0;

// Montagem de dublês em memória
$catRepo = new CategoriaRepositoryEmMemoria();
$movRepo = new MovimentacaoRepositoryEmMemoria();
$prodRepo = new ProdutoRepositoryEmMemoria($catRepo, $movRepo);
$catRepo->produtoRepo = $prodRepo;
$audRepo = new AuditoriaRepositoryEmMemoria();
$tx = new InMemoryTransactionManager();

$audService = new AuditoriaService($audRepo);
$catService = new CategoriaService($catRepo, new CategoriaValidator(), $audService, $tx);
$prodService = new ProdutoService($prodRepo, $catRepo, new ProdutoValidator(), $audService, $tx);
$estoqueService = new EstoqueService($prodRepo, $movRepo, new MovimentacaoValidator(), $audService, $tx);

// 1. Cadastro de categoria e auditoria automática
$cat = $catService->cadastrar(['nome' => 'Hardware', 'descricao' => 'Componentes internos'], '10.0.0.1');
afirmarIgual(1, $cat->id);
afirmarIgual(1, count($audService->listar(['entidade' => 'CATEGORIA'])));
$total++;

// 2. Cadastro de produto vinculado
$prod = $prodService->cadastrar([
    'categoria_id' => $cat->id,
    'nome'         => 'Placa de Vídeo RTX',
    'descricao'    => 'GPU 12GB GDDR6 com ray tracing',
    'valor'        => '3299,90',
    'estoque'      => 10,
], '10.0.0.1');
afirmarIgual(10, $prod->estoque);
$total++;

// 3. Bloqueio de exclusão de categoria em uso (Integridade Referencial)
capturar(HttpException::class, fn() => $catService->remover((int)$cat->id));
$total++;

// 4. Movimentação de entrada e saída de estoque
$movEntrada = $estoqueService->movimentar([
    'produto_id' => $prod->id,
    'tipo'       => 'Compra / Reposição',
    'quantidade' => 5,
    'observacao' => 'Nota fiscal 1042',
]);
afirmarIgual(15, $movEntrada->saldoPosterior);
$total++;

$movSaida = $estoqueService->movimentar([
    'produto_id' => $prod->id,
    'tipo'       => 'Venda / Expedição',
    'quantidade' => 4,
    'observacao' => 'Pedido #88',
]);
afirmarIgual(11, $movSaida->saldoPosterior);
$total++;

// 5. Bloqueio de saída maior que saldo disponível
capturar(ValidationException::class, fn() => $estoqueService->movimentar([
    'produto_id' => $prod->id,
    'tipo'       => 'Venda / Expedição',
    'quantidade' => 50,
]));
$total++;

// 6. Bloqueio de exclusão de produto com histórico de movimentação
capturar(HttpException::class, fn() => $prodService->remover((int)$prod->id));
$total++;

// 7. Contrato LSP (Memória + PostgreSQL real)
$total += executarContratoRepositorios('EmMemoria', static function (): array {
    $c = new CategoriaRepositoryEmMemoria();
    $p = new ProdutoRepositoryEmMemoria($c);
    $c->produtoRepo = $p;
    return ['categorias' => $c, 'produtos' => $p];
});

$pdo = Connection::create(Config::dbConfig());
$sql = file_get_contents(__DIR__ . '/../database/schema.sql');
$pdo->exec($sql);

$total += executarContratoRepositorios('PostgreSQL', static fn(): array => [
    'categorias' => new PostgresCategoriaRepository($pdo),
    'produtos'   => new PostgresProdutoRepository($pdo),
]);

echo "OK! {$total} verificações de unidade, integridade referencial, auditoria e contrato LSP passaram!\n";