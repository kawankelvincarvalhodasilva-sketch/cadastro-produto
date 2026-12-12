import { API_BASE_URL } from './config.js';
import { criarEstoqueOnApi } from './api.js';
import { criarMensagens } from './ui/mensagens.js';
import { criarNavegacao } from './ui/navegacao.js';
import { criarProdutosView } from './ui/produtosView.js';
import { criarEstoqueView } from './ui/estoqueView.js';
import { criarCategoriasView } from './ui/categoriasView.js';
import { criarAuditoriaView } from './ui/auditoriaView.js';

const api = criarEstoqueOnApi({ baseUrl: API_BASE_URL });
const mensagens = criarMensagens(document.querySelector('#feedback-banner'));

let viewAtual = 'produtos';

const views = {
  produtos: criarProdutosView({
    api,
    mensagens,
    onDataChanged: () => {},
  }),
  estoque: criarEstoqueView({
    api,
    mensagens,
    onDataChanged: () => views.produtos.carregar().catch(() => {}),
  }),
  categorias: criarCategoriasView({
    api,
    mensagens,
    onDataChanged: () => views.produtos.carregar().catch(() => {}),
  }),
  auditoria: criarAuditoriaView({
    api,
    mensagens,
  }),
};

criarNavegacao({
  onViewChange: (viewName) => {
    viewAtual = viewName;
    views[viewAtual]?.carregar().catch((err) => mensagens.erro(err.message));
  },
});