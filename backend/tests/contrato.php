<?php

declare(strict_types=1);

use App\Domain\Categoria;
use App\Domain\Produto;
use App\Repository\CategoriaRepository;
use App\Repository\ProdutoRepository;

/**
 * @param callable():array{categorias:CategoriaRepository,produtos:ProdutoRepository} $factory
 */
function executarContratoRepositorios(string $nomeImplementacao, callable $factory): int
{
    $repos = $factory();
    $catRepo = $repos['categorias'];
    $prodRepo = $repos['produtos'];
    $passou = 0;

    $sufixo = uniqid();
    $cat = $catRepo->criar(new Categoria(null, "Cat Teste {$sufixo}", 'Descrição categoria'));
    afirmar($cat->id !== null && $cat->id > 0, "[{$nomeImplementacao}] Categoria ID gerado");
    $passou++;

    $p1 = $prodRepo->criar(new Produto(null, (int)$cat->id, "Monitor {$sufixo}", 'Painel IPS 4K 144Hz', 2499.90, 12));
    $p2 = $prodRepo->criar(new Produto(null, (int)$cat->id, "Cabo HDMI {$sufixo}", 'Cabo 2.1 certificado', 79.90, 0));
    afirmarIgual(2, $catRepo->contarProdutosVinculados((int)$cat->id), "[{$nomeImplementacao}] Deve contar 2 produtos");
    $passou++;

    // Filtros combinados (busca + categoria + status_estoque)
    $filtrados = $prodRepo->listar([
        'busca'          => $sufixo,
        'categoria_id'   => (int)$cat->id,
        'status_estoque' => 'zerado',
    ]);
    afirmarIgual(1, count($filtrados), "[{$nomeImplementacao}] Filtro combinado deve isolar item zerado");
    afirmarIgual($p2->id, $filtrados[0]->id);
    $passou++;

    // Atualização de saldo de estoque
    $p2Atualizado = $prodRepo->atualizarSaldoEstoque((int)$p2->id, 25);
    afirmarIgual(25, $p2Atualizado->estoque, "[{$nomeImplementacao}] Saldo deve atualizar para 25");
    $passou++;

    // Limpeza respeitando integridade referencial
    afirmar($prodRepo->remover((int)$p1->id) === true);
    afirmar($prodRepo->remover((int)$p2->id) === true);
    afirmar($catRepo->remover((int)$cat->id) === true);
    $passou++;

    return $passou;
}