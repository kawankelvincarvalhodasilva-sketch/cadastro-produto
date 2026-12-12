import { afirmar, afirmarIgual } from './assertivas.js';
import { validarProduto, validarCategoria, validarMovimentacao, normalizarValor } from '../public/js/validador.js';
import { criarEstoqueOnApi } from '../public/js/api.js';

let total = 0;

// 1. Normalização monetária
afirmarIgual(1250.5, normalizarValor('1.250,50'));
afirmarIgual(99.9, normalizarValor('99.90'));
afirmarIgual(null, normalizarValor('abc'));
total += 3;

// 2. Validação de Categoria
afirmar(!validarCategoria({ nome: 'AB' }).valido);
afirmar(validarCategoria({ nome: 'Periféricos', descricao: 'Teclados e mouses' }).valido);
total += 2;

// 3. Validação de Produto (com categoria_id)
const prodInv = validarProduto({ categoria_id: '', nome: 'AB', descricao: 'Curta', valor: '-5', estoque: '-1' });
afirmar(!prodInv.valido);
afirmar(Boolean(prodInv.erros.categoria_id && prodInv.erros.nome && prodInv.erros.descricao && prodInv.erros.valor && prodInv.erros.estoque));

const prodOk = validarProduto({
  categoria_id: '1',
  nome: 'Teclado Mecânico',
  descricao: 'Layout ABNT2 com iluminação branca',
  valor: '349,90',
  estoque: '15',
});
afirmar(prodOk.valido);
afirmarIgual(1, prodOk.dados.categoria_id);
afirmarIgual(349.9, prodOk.dados.valor);
total += 4;

// 4. Validação de Movimentação
afirmar(!validarMovimentacao({ produto_id: '1', tipo: 'Tipo Inválido', quantidade: 0 }).valido);
afirmar(validarMovimentacao({ produto_id: '1', tipo: 'Compra / Reposição', quantidade: '10' }).valido);
total += 2;

// 5. Cliente HTTP com fetch injetado (DIP) e query params
let ultimaUrl = '';
const api = criarEstoqueOnApi({
  baseUrl: 'http://api.local',
  fetchImpl: async (url, opts) => {
    ultimaUrl = url;
    if (opts.method === 'DELETE') return { status: 204, ok: true };
    return { status: 200, ok: true, json: async () => ({ data: [{ id: 1 }] }) };
  },
});

await api.produtos.listar({ busca: 'monitor', categoria_id: 2, status_estoque: 'critico' });
afirmar(ultimaUrl.includes('busca=monitor') && ultimaUrl.includes('categoria_id=2') && ultimaUrl.includes('status_estoque=critico'));
afirmarIgual(null, await api.categorias.remover(1));
total += 2;

console.log(`OK! ${total} testes de frontend do Estoque ON passaram com sucesso.`);