<?php

declare(strict_types=1);

namespace App\Service;

use App\Domain\Produto;
use App\Domain\ProdutoValidatorInterface;
use App\Exception\HttpException;
use App\Exception\NotFoundException;
use App\Exception\ValidationException;
use App\Repository\CategoriaRepository;
use App\Repository\ProdutoRepository;
use App\Repository\TransactionManager;

final class ProdutoService
{
    public function __construct(
        private readonly ProdutoRepository $repository,
        private readonly CategoriaRepository $categoriaRepository,
        private readonly ProdutoValidatorInterface $validator,
        private readonly AuditoriaService $auditoria,
        private readonly TransactionManager $tx
    ) {}

    /**
     * @param array{busca?:string,categoria_id?:int,status_estoque?:string} $filtros
     * @return Produto[]
     */
    public function listar(array $filtros = []): array
    {
        return $this->repository->listar($filtros);
    }

    public function buscar(int $id): Produto
    {
        $produto = $this->repository->buscarPorId($id);
        if ($produto === null) {
            throw new NotFoundException('Produto não encontrado.');
        }
        return $produto;
    }

    /** @param array<string, mixed> $input */
    public function cadastrar(array $input, string $ipOrigem = '127.0.0.1'): Produto
    {
        $resultado = $this->validator->validar($input);
        $errors = $resultado->errors;

        if (!isset($errors['categoria_id'])) {
            $categoria = $this->categoriaRepository->buscarPorId($resultado->data['categoria_id']);
            if ($categoria === null) {
                $errors['categoria_id'] = 'A categoria selecionada não existe no cadastro.';
            }
        }

        if (!isset($errors['nome']) && !isset($errors['categoria_id'])) {
            $existente = $this->repository->buscarPorCategoriaENome(
                $resultado->data['categoria_id'],
                $resultado->data['nome']
            );
            if ($existente !== null) {
                $errors['nome'] = 'Já existe um produto com este nome nesta categoria.';
            }
        }

        if ($errors !== []) {
            throw new ValidationException($errors);
        }

        return $this->tx->executar(function () use ($resultado, $ipOrigem): Produto {
            $criado = $this->repository->criar(new Produto(
                id: null,
                categoriaId: $resultado->data['categoria_id'],
                nome: $resultado->data['nome'],
                descricao: $resultado->data['descricao'],
                valor: $resultado->data['valor'],
                estoque: $resultado->data['estoque'],
            ));

            $this->auditoria->registrar(
                'PRODUTO',
                (int)$criado->id,
                'CRIACAO',
                null,
                $this->snapshot($criado),
                $ipOrigem
            );

            return $criado;
        });
    }

    /** @param array<string, mixed> $input */
    public function atualizar(int $id, array $input, string $ipOrigem = '127.0.0.1'): Produto
    {
        $atual = $this->buscar($id);
        $resultado = $this->validator->validar($input);
        $errors = $resultado->errors;

        if (!isset($errors['categoria_id'])) {
            if ($this->categoriaRepository->buscarPorId($resultado->data['categoria_id']) === null) {
                $errors['categoria_id'] = 'A categoria selecionada não existe no cadastro.';
            }
        }

        if (!isset($errors['nome']) && !isset($errors['categoria_id'])) {
            $existente = $this->repository->buscarPorCategoriaENome(
                $resultado->data['categoria_id'],
                $resultado->data['nome']
            );
            if ($existente !== null && $existente->id !== $atual->id) {
                $errors['nome'] = 'Já existe outro produto com este nome nesta categoria.';
            }
        }

        if ($errors !== []) {
            throw new ValidationException($errors);
        }

        return $this->tx->executar(function () use ($atual, $resultado, $ipOrigem): Produto {
            $atualizado = $this->repository->atualizar(new Produto(
                id: $atual->id,
                categoriaId: $resultado->data['categoria_id'],
                nome: $resultado->data['nome'],
                descricao: $resultado->data['descricao'],
                valor: $resultado->data['valor'],
                estoque: $resultado->data['estoque'],
                categoriaNome: $atual->categoriaNome,
                criadoEm: $atual->criadoEm,
            ));

            $this->auditoria->registrar(
                'PRODUTO',
                (int)$atualizado->id,
                'EDICAO',
                $this->snapshot($atual),
                $this->snapshot($atualizado),
                $ipOrigem
            );

            return $atualizado;
        });
    }

    public function remover(int $id, string $ipOrigem = '127.0.0.1'): void
    {
        $atual = $this->buscar($id);

        if ($this->repository->possuiMovimentacoes($id)) {
            throw new HttpException(
                409,
                'integrity_conflict',
                sprintf(
                    'Não é possível excluir o produto "%s" porque ele possui histórico de movimentações de estoque registrado.',
                    $atual->nome
                )
            );
        }

        $this->tx->executar(function () use ($atual, $ipOrigem): void {
            $this->repository->remover((int)$atual->id);
            $this->auditoria->registrar(
                'PRODUTO',
                (int)$atual->id,
                'EXCLUSAO',
                $this->snapshot($atual),
                null,
                $ipOrigem
            );
        });
    }

    /** @return array<string, mixed> */
    private function snapshot(Produto $p): array
    {
        return [
            'categoria_id' => $p->categoriaId,
            'categoria'    => $p->categoriaNome,
            'nome'         => $p->nome,
            'descricao'    => $p->descricao,
            'valor'        => $p->valor,
            'estoque'      => $p->estoque,
        ];
    }
}