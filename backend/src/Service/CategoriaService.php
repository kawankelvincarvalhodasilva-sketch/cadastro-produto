<?php

declare(strict_types=1);

namespace App\Service;

use App\Domain\Categoria;
use App\Domain\CategoriaValidatorInterface;
use App\Exception\HttpException;
use App\Exception\NotFoundException;
use App\Exception\ValidationException;
use App\Repository\CategoriaRepository;
use App\Repository\TransactionManager;

final class CategoriaService
{
    public function __construct(
        private readonly CategoriaRepository $repository,
        private readonly CategoriaValidatorInterface $validator,
        private readonly AuditoriaService $auditoria,
        private readonly TransactionManager $tx
    ) {}

    /** @return Categoria[] */
    public function listar(): array
    {
        return $this->repository->listarTodas();
    }

    public function buscar(int $id): Categoria
    {
        $cat = $this->repository->buscarPorId($id);
        if ($cat === null) {
            throw new NotFoundException('Categoria não encontrada.');
        }
        return $cat;
    }

    /** @param array<string, mixed> $input */
    public function cadastrar(array $input, string $ipOrigem = '127.0.0.1'): Categoria
    {
        $resultado = $this->validator->validar($input);
        $errors = $resultado->errors;

        if (!isset($errors['nome'])) {
            if ($this->repository->buscarPorNome($resultado->data['nome']) !== null) {
                $errors['nome'] = 'Já existe uma categoria cadastrada com este nome.';
            }
        }

        if ($errors !== []) {
            throw new ValidationException($errors);
        }

        return $this->tx->executar(function () use ($resultado, $ipOrigem): Categoria {
            $criada = $this->repository->criar(new Categoria(
                id: null,
                nome: $resultado->data['nome'],
                descricao: $resultado->data['descricao'],
            ));

            $this->auditoria->registrar(
                'CATEGORIA',
                (int)$criada->id,
                'CRIACAO',
                null,
                ['nome' => $criada->nome, 'descricao' => $criada->descricao],
                $ipOrigem
            );

            return $criada;
        });
    }

    /** @param array<string, mixed> $input */
    public function atualizar(int $id, array $input, string $ipOrigem = '127.0.0.1'): Categoria
    {
        $atual = $this->buscar($id);
        $resultado = $this->validator->validar($input);
        $errors = $resultado->errors;

        if (!isset($errors['nome'])) {
            $existente = $this->repository->buscarPorNome($resultado->data['nome']);
            if ($existente !== null && $existente->id !== $atual->id) {
                $errors['nome'] = 'Já existe outra categoria com este nome.';
            }
        }

        if ($errors !== []) {
            throw new ValidationException($errors);
        }

        return $this->tx->executar(function () use ($atual, $resultado, $ipOrigem): Categoria {
            $atualizada = $this->repository->atualizar(new Categoria(
                id: $atual->id,
                nome: $resultado->data['nome'],
                descricao: $resultado->data['descricao'],
                totalProdutos: $atual->totalProdutos,
                criadoEm: $atual->criadoEm,
            ));

            $this->auditoria->registrar(
                'CATEGORIA',
                (int)$atualizada->id,
                'EDICAO',
                ['nome' => $atual->nome, 'descricao' => $atual->descricao],
                ['nome' => $atualizada->nome, 'descricao' => $atualizada->descricao],
                $ipOrigem
            );

            return $atualizada;
        });
    }

    public function remover(int $id, string $ipOrigem = '127.0.0.1'): void
    {
        $atual = $this->buscar($id);
        $vinculados = $this->repository->contarProdutosVinculados($id);

        if ($vinculados > 0) {
            throw new HttpException(
                409,
                'integrity_conflict',
                sprintf(
                    'Não é possível excluir a categoria "%s" porque existem %d produto(s) vinculado(s) a ela. Reclassifique ou remova os produtos antes.',
                    $atual->nome,
                    $vinculados
                )
            );
        }

        $this->tx->executar(function () use ($atual, $ipOrigem): void {
            $this->repository->remover((int)$atual->id);
            $this->auditoria->registrar(
                'CATEGORIA',
                (int)$atual->id,
                'EXCLUSAO',
                ['nome' => $atual->nome, 'descricao' => $atual->descricao],
                null,
                $ipOrigem
            );
        });
    }
}