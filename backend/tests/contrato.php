<?php

declare(strict_types=1);

use App\Domain\Produto;
use App\Repository\ProdutoRepository;

/** @param callable():ProdutoRepository $factory */
function executarContratoRepositorio(string $nomeImplementacao, callable $factory): int
{
    $repo = $factory();
    $passou = 0;

    // 1. Criar e recuperar por ID
    $criado = $repo->criar(new Produto(null, 'Eletrônicos', 'Monitor 27 UHD', 'Painel IPS 4K 144Hz', 2499.90, 12));
    afirmar($criado->id !== null && $criado->id > 0, "[{$nomeImplementacao}] ID deve ser gerado");
    afirmarIgual('Monitor 27 UHD', $criado->nome);
    afirmarIgual(2499.90, $criado->valor);
    $passou++;

    $buscado = $repo->buscarPorId((int)$criado->id);
    afirmar($buscado !== null, "[{$nomeImplementacao}] Deve encontrar produto criado");
    afirmarIgual(12, $buscado->estoque);
    $passou++;

    // 2. Busca case-insensitive por categoria + nome
    $dup = $repo->buscarPorCategoriaENome('eletrônicos', 'monitor 27 uhd');
    afirmar($dup !== null && $dup->id === $criado->id, "[{$nomeImplementacao}] Deve encontrar por categoria+nome");
    $passou++;

    // 3. Atualização preserva ID e muda campos
    $atualizado = $repo->atualizar(new Produto($criado->id, 'Periféricos', 'Teclado Mecânico', 'Switch Tactile RGB', 450.00, 30));
    afirmarIgual($criado->id, $atualizado->id);
    afirmarIgual('Periféricos', $atualizado->categoria);
    afirmarIgual(30, $atualizado->estoque);
    $passou++;

    // 4. Listagem ordenada decrescente
    $segundo = $repo->criar(new Produto(null, 'Áudio & Vídeo', 'Microfone USB', 'Condensador cardioide estúdio', 389.50, 8));
    $lista = $repo->listarTodos();
    afirmar(count($lista) >= 2, "[{$nomeImplementacao}] Deve listar produtos");
    afirmarIgual($segundo->id, $lista[0]->id, "[{$nomeImplementacao}] Mais recente primeiro");
    $passou++;

    // 5. Remoção
    afirmar($repo->remover((int)$criado->id) === true, "[{$nomeImplementacao}] Deve remover existente");
    afirmar($repo->remover((int)$criado->id) === false, "[{$nomeImplementacao}] Segunda remoção retorna false");
    afirmar($repo->buscarPorId((int)$criado->id) === null, "[{$nomeImplementacao}] Não deve existir após remoção");
    $repo->remover((int)$segundo->id);
    $passou++;

    return $passou;
}