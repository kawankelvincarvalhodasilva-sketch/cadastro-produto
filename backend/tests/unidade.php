<?php

declare(strict_types=1);

require_once __DIR__ . '/../src/autoload.php';
require_once __DIR__ . '/assertivas.php';
require_once __DIR__ . '/repositorioEmMemoria.php';
require_once __DIR__ . '/contrato.php';

use App\Config\Config;
use App\Database\Connection;
use App\Domain\ProdutoValidator;
use App\Exception\NotFoundException;
use App\Exception\ValidationException;
use App\Repository\PostgresProdutoRepository;
use App\Service\ProdutoService;

$total = 0;

// 1. Testes de Validação
$validador = new ProdutoValidator();

$resInvalido = $validador->validar([]);
afirmar(!$resInvalido->isValid());
afirmar(isset($resInvalido->errors['categoria'], $resInvalido->errors['nome'], $resInvalido->errors['descricao'], $resInvalido->errors['valor'], $resInvalido->errors['estoque']));
$total++;

$resValido = $validador->validar([
    'categoria' => 'Eletrônicos',
    'nome'      => 'Notebook Pro 14',
    'descricao' => 'Processador octa-core, 16GB RAM e SSD NVMe 512GB',
    'valor'     => '5499,90',
    'estoque'   => '5',
]);
afirmar($resValido->isValid());
afirmarIgual(5499.90, $resValido->data['valor']);
afirmarIgual(5, $resValido->data['estoque']);
$total++;

// 2. Testes de Serviço (DIP com dublê em memória)
$service = new ProdutoService(new ProdutoRepositoryEmMemoria(), $validador);

$p1 = $service->cadastrar([
    'categoria' => 'Periféricos',
    'nome'      => 'Mouse Sem Fio',
    'descricao' => 'Sensor óptico 16000 DPI com bateria recarregável',
    'valor'     => 199.90,
    'estoque'   => 20,
]);
afirmarIgual(1, $p1->id);
$total++;

capturar(ValidationException::class, fn() => $service->cadastrar([
    'categoria' => 'Periféricos',
    'nome'      => 'mouse sem fio',
    'descricao' => 'Descrição diferente mas mesmo nome e categoria',
    'valor'     => 150.00,
    'estoque'   => 10,
]));
$total++;

capturar(NotFoundException::class, fn() => $service->buscar(9999));
$total++;

// 3. Testes de Contrato LSP (Memória + PostgreSQL)
$total += executarContratoRepositorio('EmMemoria', fn() => new ProdutoRepositoryEmMemoria());

$pdo = Connection::create(Config::dbConfig());
$sql = file_get_contents(__DIR__ . '/../database/schema.sql');
$pdo->exec($sql);
$total += executarContratoRepositorio('PostgreSQL', fn() => new PostgresProdutoRepository($pdo));

echo "OK! {$total} verificações de unidade e contrato LSP passaram com sucesso.\n";