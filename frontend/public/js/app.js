import { API_BASE_URL } from './config.js';
import { criarProdutosApi, ApiError } from './api.js';
import { validarProduto } from './validador.js';
import { criarUi } from './ui.js';

const api = criarProdutosApi({ baseUrl: API_BASE_URL });
const ui = criarUi();

let produtosCache = [];
let enviando = false;

function aplicarFiltro() {
  const termo = ui.filtroInput.value.trim().toLowerCase();
  const filtrados = termo
    ? produtosCache.filter(
        (p) => p.nome.toLowerCase().includes(termo) || p.categoria.toLowerCase().includes(termo)
      )
    : produtosCache;

  ui.tabela.renderizar(filtrados, {
    onEditar: (produto) => ui.formulario.preencherParaEdicao(produto),
    onExcluir: handleExcluir,
  });
}

async function carregarProdutos() {
  try {
    const res = await api.listar();
    produtosCache = res.data || [];
    aplicarFiltro();
  } catch (e) {
    ui.mensagens.erro(e.message || 'Falha ao carregar produtos.');
  }
}

async function handleSubmit() {
  if (enviando) return;
  const bruto = ui.formulario.lerDados();
  const validacao = validarProduto(bruto);

  if (!validacao.valido) {
    ui.formulario.exibirErros(validacao.erros);
    return;
  }

  enviando = true;
  ui.formulario.definirEnviando(true);
  ui.formulario.limparErros();

  try {
    if (bruto.id) {
      await api.atualizar(bruto.id, validacao.dados);
      ui.mensagens.sucesso('Produto atualizado com sucesso.');
    } else {
      await api.cadastrar(validacao.dados);
      ui.mensagens.sucesso('Produto cadastrado com sucesso.');
    }
    ui.formulario.resetar();
    await carregarProdutos();
  } catch (e) {
    if (e instanceof ApiError && Object.keys(e.fields).length > 0) {
      ui.formulario.exibirErros(e.fields);
    }
    ui.mensagens.erro(e.message);
  } finally {
    enviando = false;
    ui.formulario.definirEnviando(false);
  }
}

async function handleExcluir(produto) {
  if (!confirm(`Deseja realmente excluir "${produto.nome}"?`)) return;
  try {
    await api.remover(produto.id);
    if (ui.formulario.lerDados().id === produto.id) {
      ui.formulario.resetar();
    }
    ui.mensagens.sucesso('Produto removido do inventário.');
    await carregarProdutos();
  } catch (e) {
    ui.mensagens.erro(e.message);
  }
}

ui.formulario.onSubmit(handleSubmit);
ui.formulario.onCancelar(() => ui.formulario.resetar());
ui.filtroInput.addEventListener('input', aplicarFiltro);

carregarProdutos();