import { afirmar, afirmarIgual } from './assertivas.js';
import { validarProduto, normalizarValor } from '../public/js/validador.js';
import { criarProdutosApi, ApiError } from '../public/js/api.js';

let total = 0;

// 1. Normalização monetária
afirmarIgual(1250.5, normalizarValor('1.250,50'));
afirmarIgual(99.9, normalizarValor('99.90'));
afirmarIgual(null, normalizarValor('abc'));
total += 3;

// 2. Validação de formulário
const inv = validarProduto({ categoria: 'Inexistente', nome: 'AB', descricao: 'Curta', valor: '-5', estoque: '-1' });
afirmar(!inv.valido);
afirmar(Boolean(inv.erros.categoria && inv.erros.nome && inv.erros.descricao && inv.erros.valor && inv.erros.estoque));
total += 2;

const ok = validarProduto({
  categoria: 'Eletrônicos',
  nome: 'Teclado Mecânico',
  descricao: 'Layout ABNT2 com iluminação branca',
  valor: '349,90',
  estoque: '15',
});
afirmar(ok.valido);
afirmarIgual(349.9, ok.dados.valor);
afirmarIgual(15, ok.dados.estoque);
total += 3;

// 3. Cliente HTTP com fetch injetado (DIP)
const api = criarProdutosApi({
  baseUrl: 'http://api.local',
  fetchImpl: async (url, opts) => {
    if (opts.method === 'DELETE') return { status: 204, ok: true };
    return {
      status: 200,
      ok: true,
      json: async () => ({ data: [{ id: 1, nome: 'Item Teste' }] }),
    };
  },
});

const lista = await api.listar();
afirmarIgual(1, lista.data.length);
afirmarIgual(null, await api.remover(1));
total += 2;

console.log(`OK! ${total} testes de frontend passaram com sucesso.`);