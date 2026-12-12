<?php

declare(strict_types=1);

use App\Domain\Categoria;
use App\Domain\MovimentacaoEstoque;
use App\Domain\Produto;
use App\Domain\RegistroAuditoria;
use App\Repository\AuditoriaRepository;
use App\Repository\CategoriaRepository;
use App\Repository\MovimentacaoRepository;
use App\Repository\ProdutoRepository;
use App\Repository\TransactionManager;

final class InMemoryTransactionManager implements TransactionManager
{
    public function executar(callable $operacao): mixed
    {
        return $operacao();
    }
}

final class CategoriaRepositoryEmMemoria implements CategoriaRepository
{
    /** @var array<int, Categoria> */
    public array $itens = [];
    private int $seq = 1;

    /** @var ProdutoRepositoryEmMemoria|null */
    public ?ProdutoRepositoryEmMemoria $produtoRepo = null;

    public function listarTodas(): array
    {
        $lista = array_map(function (Categoria $c): Categoria {
            return new Categoria(
                id: $c->id,
                nome: $c->nome,
                descricao: $c->descricao,
                totalProdutos: $this->contarProdutosVinculados((int)$c->id),
                criadoEm: $c->criadoEm,
                atualizadoEm: $c->atualizadoEm
            );
        }, array_values($this->itens));

        usort($lista, static fn(Categoria $a, Categoria $b): int => strcmp($a->nome, $b->nome));
        return $lista;
    }

    public function buscarPorId(int $id): ?Categoria
    {
        if (!isset($this->itens[$id])) {
            return null;
        }
        $c = $this->itens[$id];
        return new Categoria(
            id: $c->id,
            nome: $c->nome,
            descricao: $c->descricao,
            totalProdutos: $this->contarProdutosVinculados($id),
            criadoEm: $c->criadoEm,
            atualizadoEm: $c->atualizadoEm
        );
    }

    public function buscarPorNome(string $nome): ?Categoria
    {
        foreach ($this->itens as $c) {
            if (mb_strtolower($c->nome) === mb_strtolower($nome)) {
                return $c;
            }
        }
        return null;
    }

    public function contarProdutosVinculados(int $id): int
    {
        if ($this->produtoRepo === null) {
            return 0;
        }
        $count = 0;
        foreach ($this->produtoRepo->itens as $p) {
            if ($p->categoriaId === $id) {
                $count++;
            }
        }
        return $count;
    }

    public function criar(Categoria $categoria): Categoria
    {
        $id = $this->seq++;
        $nova = new Categoria($id, $categoria->nome, $categoria->descricao, 0, '2026-01-01T00:00:00Z', '2026-01-01T00:00:00Z');
        $this->itens[$id] = $nova;
        return $nova;
    }

    public function atualizar(Categoria $categoria): Categoria
    {
        $atualizada = new Categoria(
            $categoria->id,
            $categoria->nome,
            $categoria->descricao,
            $this->contarProdutosVinculados((int)$categoria->id),
            $categoria->criadoEm ?? '2026-01-01T00:00:00Z',
            '2026-01-01T00:00:00Z'
        );
        $this->itens[(int)$categoria->id] = $atualizada;
        return $atualizada;
    }

    public function remover(int $id): bool
    {
        if (!isset($this->itens[$id])) {
            return false;
        }
        unset($this->itens[$id]);
        return true;
    }
}

final class ProdutoRepositoryEmMemoria implements ProdutoRepository
{
    /** @var array<int, Produto> */
    public array $itens = [];
    private int $seq = 1;

    public function __construct(
        private readonly ?CategoriaRepositoryEmMemoria $catRepo = null,
        public ?MovimentacaoRepositoryEmMemoria $movRepo = null
    ) {}

    public function listar(array $filtros = []): array
    {
        $lista = array_values($this->itens);

        if (!empty($filtros['busca'])) {
            $termo = mb_strtolower($filtros['busca']);
            $lista = array_filter($lista, static fn(Produto $p): bool =>
                str_contains(mb_strtolower($p->nome), $termo) ||
                str_contains(mb_strtolower($p->descricao), $termo) ||
                str_contains(mb_strtolower($p->categoriaNome), $termo)
            );
        }

        if (!empty($filtros['categoria_id'])) {
            $catId = (int)$filtros['categoria_id'];
            $lista = array_filter($lista, static fn(Produto $p): bool => $p->categoriaId === $catId);
        }

       $status = $filtros['status_estoque'] ?? '';
        if ($status === 'alto') {
            $lista = array_filter($lista, static fn(Produto $p): bool => $p->estoque > 50);
        } elseif ($status === 'normal') {
            $lista = array_filter($lista, static fn(Produto $p): bool => $p->estoque > 15 && $p->estoque <= 50);
        } elseif ($status === 'baixo') {
            $lista = array_filter($lista, static fn(Produto $p): bool => $p->estoque >= 6 && $p->estoque <= 15);
        } elseif ($status === 'critico') {
            $lista = array_filter($lista, static fn(Produto $p): bool => $p->estoque >= 1 && $p->estoque <= 5);
        } elseif ($status === 'zerado') {
            $lista = array_filter($lista, static fn(Produto $p): bool => $p->estoque === 0);
        }

        $lista = array_values($lista);
        usort($lista, static fn(Produto $a, Produto $b): int => ($b->id ?? 0) <=> ($a->id ?? 0));
        return $lista;
    }

    public function buscarPorId(int $id): ?Produto
    {
        return $this->itens[$id] ?? null;
    }

    public function buscarPorCategoriaENome(int $categoriaId, string $nome): ?Produto
    {
        foreach ($this->itens as $item) {
            if ($item->categoriaId === $categoriaId && mb_strtolower($item->nome) === mb_strtolower($nome)) {
                return $item;
            }
        }
        return null;
    }

    public function possuiMovimentacoes(int $id): bool
    {
        if ($this->movRepo === null) {
            return false;
        }
        foreach ($this->movRepo->itens as $m) {
            if ($m->produtoId === $id) {
                return true;
            }
        }
        return false;
    }

    public function criar(Produto $produto): Produto
    {
        $id = $this->seq++;
        $catNome = $this->resolverNomeCategoria($produto->categoriaId, $produto->categoriaNome);
        $novo = new Produto(
            id: $id,
            categoriaId: $produto->categoriaId,
            nome: $produto->nome,
            descricao: $produto->descricao,
            valor: $produto->valor,
            estoque: $produto->estoque,
            categoriaNome: $catNome,
            criadoEm: '2026-01-01T00:00:00Z',
            atualizadoEm: '2026-01-01T00:00:00Z',
        );
        $this->itens[$id] = $novo;
        return $novo;
    }

    public function atualizar(Produto $produto): Produto
    {
        $catNome = $this->resolverNomeCategoria($produto->categoriaId, $produto->categoriaNome);
        $atualizado = new Produto(
            id: $produto->id,
            categoriaId: $produto->categoriaId,
            nome: $produto->nome,
            descricao: $produto->descricao,
            valor: $produto->valor,
            estoque: $produto->estoque,
            categoriaNome: $catNome,
            criadoEm: $produto->criadoEm ?? '2026-01-01T00:00:00Z',
            atualizadoEm: '2026-01-01T00:00:00Z',
        );
        $this->itens[(int)$produto->id] = $atualizado;
        return $atualizado;
    }

    public function atualizarSaldoEstoque(int $id, int $novoEstoque): Produto
    {
        $atual = $this->itens[$id];
        $atualizado = new Produto(
            id: $atual->id,
            categoriaId: $atual->categoriaId,
            nome: $atual->nome,
            descricao: $atual->descricao,
            valor: $atual->valor,
            estoque: $novoEstoque,
            categoriaNome: $atual->categoriaNome,
            criadoEm: $atual->criadoEm,
            atualizadoEm: '2026-01-01T00:00:00Z',
        );
        $this->itens[$id] = $atualizado;
        return $atualizado;
    }

    public function remover(int $id): bool
    {
        if (!isset($this->itens[$id])) {
            return false;
        }
        unset($this->itens[$id]);
        return true;
    }

    private function resolverNomeCategoria(int $categoriaId, string $fallback): string
    {
        if ($this->catRepo !== null && isset($this->catRepo->itens[$categoriaId])) {
            return $this->catRepo->itens[$categoriaId]->nome;
        }
        return $fallback !== '' ? $fallback : 'Categoria #' . $categoriaId;
    }
}

final class MovimentacaoRepositoryEmMemoria implements MovimentacaoRepository
{
    /** @var MovimentacaoEstoque[] */
    public array $itens = [];
    private int $seq = 1;

    public function listar(array $filtros = []): array
    {
        $lista = $this->itens;
        if (!empty($filtros['produto_id'])) {
            $pid = (int)$filtros['produto_id'];
            $lista = array_filter($lista, static fn(MovimentacaoEstoque $m): bool => $m->produtoId === $pid);
        }
        if (!empty($filtros['direcao'])) {
            $dir = strtoupper((string)$filtros['direcao']);
            $lista = array_filter($lista, static fn(MovimentacaoEstoque $m): bool => $m->direcao === $dir);
        }
        $lista = array_values($lista);
        usort($lista, static fn(MovimentacaoEstoque $a, MovimentacaoEstoque $b): int => ($b->id ?? 0) <=> ($a->id ?? 0));
        return $lista;
    }

    public function registrar(MovimentacaoEstoque $mov): MovimentacaoEstoque
    {
        $id = $this->seq++;
        $nova = new MovimentacaoEstoque(
            id: $id,
            produtoId: $mov->produtoId,
            direcao: $mov->direcao,
            tipo: $mov->tipo,
            quantidade: $mov->quantidade,
            saldoAnterior: $mov->saldoAnterior,
            saldoPosterior: $mov->saldoPosterior,
            observacao: $mov->observacao,
            produtoNome: $mov->produtoNome,
            categoriaNome: $mov->categoriaNome,
            criadoEm: '2026-01-01T00:00:00Z',
        );
        $this->itens[] = $nova;
        return $nova;
    }
}

final class AuditoriaRepositoryEmMemoria implements AuditoriaRepository
{
    /** @var RegistroAuditoria[] */
    public array $itens = [];
    private int $seq = 1;

    public function listar(array $filtros = []): array
    {
        $lista = $this->itens;
        if (!empty($filtros['entidade'])) {
            $ent = strtoupper((string)$filtros['entidade']);
            $lista = array_filter($lista, static fn(RegistroAuditoria $r): bool => $r->entidade === $ent);
        }
        if (!empty($filtros['acao'])) {
            $acao = strtoupper((string)$filtros['acao']);
            $lista = array_filter($lista, static fn(RegistroAuditoria $r): bool => $r->acao === $acao);
        }
        $lista = array_values($lista);
        usort($lista, static fn(RegistroAuditoria $a, RegistroAuditoria $b): int => ($b->id ?? 0) <=> ($a->id ?? 0));
        return $lista;
    }

    public function registrar(RegistroAuditoria $reg): RegistroAuditoria
    {
        $id = $this->seq++;
        $novo = new RegistroAuditoria(
            id: $id,
            entidade: $reg->entidade,
            entidadeId: $reg->entidadeId,
            acao: $reg->acao,
            dadosAnteriores: $reg->dadosAnteriores,
            dadosNovos: $reg->dadosNovos,
            ipOrigem: $reg->ipOrigem,
            criadoEm: '2026-01-01T00:00:00Z',
        );
        $this->itens[] = $novo;
        return $novo;
    }
}