<?php

declare(strict_types=1);

namespace App\Service;

use App\Domain\MovimentacaoEstoque;
use App\Domain\MovimentacaoValidatorInterface;
use App\Exception\NotFoundException;
use App\Exception\ValidationException;
use App\Repository\MovimentacaoRepository;
use App\Repository\ProdutoRepository;
use App\Repository\TransactionManager;

final class EstoqueService
{
    public function __construct(
        private readonly ProdutoRepository $produtoRepository,
        private readonly MovimentacaoRepository $movimentacaoRepository,
        private readonly MovimentacaoValidatorInterface $validator,
        private readonly AuditoriaService $auditoria,
        private readonly TransactionManager $tx
    ) {}

    /**
     * @param array{produto_id?:int,direcao?:string} $filtros
     * @return MovimentacaoEstoque[]
     */
    public function listarMovimentacoes(array $filtros = []): array
    {
        return $this->movimentacaoRepository->listar($filtros);
    }

    /** @param array<string, mixed> $input */
    public function movimentar(array $input, string $ipOrigem = '127.0.0.1'): MovimentacaoEstoque
    {
        $resultado = $this->validator->validar($input);
        if (!$resultado->isValid()) {
            throw new ValidationException($resultado->errors);
        }

        $produtoId  = $resultado->data['produto_id'];
        $direcao    = $resultado->data['direcao'];
        $tipo       = $resultado->data['tipo'];
        $quantidade = $resultado->data['quantidade'];
        $observacao = $resultado->data['observacao'];

        $produto = $this->produtoRepository->buscarPorId($produtoId);
        if ($produto === null) {
            throw new NotFoundException('Produto selecionado não foi encontrado.');
        }

        $saldoAnterior = $produto->estoque;
        $saldoPosterior = $direcao === 'ENTRADA'
            ? $saldoAnterior + $quantidade
            : $saldoAnterior - $quantidade;

        if ($saldoPosterior < 0) {
            throw new ValidationException([
                'quantidade' => sprintf(
                    'Saldo insuficiente para esta saída. Estoque atual disponível: %d unidade(s).',
                    $saldoAnterior
                ),
            ]);
        }

        return $this->tx->executar(function () use (
            $produto,
            $direcao,
            $tipo,
            $quantidade,
            $saldoAnterior,
            $saldoPosterior,
            $observacao,
            $ipOrigem
        ): MovimentacaoEstoque {
            $this->produtoRepository->atualizarSaldoEstoque((int)$produto->id, $saldoPosterior);

            $mov = $this->movimentacaoRepository->registrar(new MovimentacaoEstoque(
                id: null,
                produtoId: (int)$produto->id,
                direcao: $direcao,
                tipo: $tipo,
                quantidade: $quantidade,
                saldoAnterior: $saldoAnterior,
                saldoPosterior: $saldoPosterior,
                observacao: $observacao,
                produtoNome: $produto->nome,
                categoriaNome: $produto->categoriaNome,
            ));

            $this->auditoria->registrar(
                'ESTOQUE',
                (int)$produto->id,
                'MOVIMENTACAO_' . $direcao,
                ['produto' => $produto->nome, 'estoque' => $saldoAnterior],
                [
                    'produto'    => $produto->nome,
                    'tipo'       => $tipo,
                    'quantidade' => $quantidade,
                    'estoque'    => $saldoPosterior,
                    'observacao' => $observacao,
                ],
                $ipOrigem
            );

            return $mov;
        });
    }
}