<?php

declare(strict_types=1);

namespace App\Service;

use App\Domain\Produto;
use App\Domain\ProdutoValidatorInterface;
use App\Exception\NotFoundException;
use App\Exception\ValidationException;
use App\Repository\ProdutoRepository;

final class ProdutoService
{
    public function __construct(
        private readonly ProdutoRepository $repository,
        private readonly ProdutoValidatorInterface $validator
    ) {}

    /** @return Produto[] */
    public function listar(): array
    {
        return $this->repository->listarTodos();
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
    public function cadastrar(array $input): Produto
    {
        $resultado = $this->validator->validar($input);
        $errors = $resultado->errors;

        if (!isset($errors['nome']) && !isset($errors['categoria'])) {
            $existente = $this->repository->buscarPorCategoriaENome(
                $resultado->data['categoria'],
                $resultado->data['nome']
            );
            if ($existente !== null) {
                $errors['nome'] = 'Já existe um produto com este nome nesta categoria.';
            }
        }

        if ($errors !== []) {
            throw new ValidationException($errors);
        }

        return $this->repository->criar(new Produto(
            id: null,
            categoria: $resultado->data['categoria'],
            nome: $resultado->data['nome'],
            descricao: $resultado->data['descricao'],
            valor: $resultado->data['valor'],
            estoque: $resultado->data['estoque'],
        ));
    }

    /** @param array<string, mixed> $input */
    public function atualizar(int $id, array $input): Produto
    {
        $atual = $this->buscar($id);

        $resultado = $this->validator->validar($input);
        $errors = $resultado->errors;

        if (!isset($errors['nome']) && !isset($errors['categoria'])) {
            $existente = $this->repository->buscarPorCategoriaENome(
                $resultado->data['categoria'],
                $resultado->data['nome']
            );
            if ($existente !== null && $existente->id !== $atual->id) {
                $errors['nome'] = 'Já existe outro produto com este nome nesta categoria.';
            }
        }

        if ($errors !== []) {
            throw new ValidationException($errors);
        }

        return $this->repository->atualizar(new Produto(
            id: $atual->id,
            categoria: $resultado->data['categoria'],
            nome: $resultado->data['nome'],
            descricao: $resultado->data['descricao'],
            valor: $resultado->data['valor'],
            estoque: $resultado->data['estoque'],
            criadoEm: $atual->criadoEm,
        ));
    }

    public function remover(int $id): void
    {
        if (!$this->repository->remover($id)) {
            throw new NotFoundException('Produto não encontrado.');
        }
    }
}