import { ApiError } from '../api.js';
import { validarProduto } from '../validador.js';

const brl = new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' });

export function criarProdutosView({ api, mensagens, onDataChanged }) {
  const form = document.querySelector('#produto-form');
  const idInput = document.querySelector('#prod-id');
  const catSelect = document.querySelector('#prod-categoria');
  const nomeInput = document.querySelector('#prod-nome');
  const valorInput = document.querySelector('#prod-valor');
  const estoqueInput = document.querySelector('#prod-estoque');
  const descInput = document.querySelector('#prod-descricao');
  const tituloForm = document.querySelector('#prod-form-titulo');
  const badgeModo = document.querySelector('#prod-modo-badge');
  const btnSalvar = document.querySelector('#btn-prod-salvar');
  const btnCancelar = document.querySelector('#btn-prod-cancelar');

  const filtroBusca = document.querySelector('#filtro-prod-busca');
  const filtroCat = document.querySelector('#filtro-prod-categoria');
  const filtroEstoque = document.querySelector('#filtro-prod-estoque');
  const btnLimparFiltros = document.querySelector('#btn-limpar-filtros');

  const tbody = document.querySelector('#tabela-produtos-corpo');
  const contadorEl = document.querySelector('#prod-contador');

  let enviando = false;

  function limparErros() {
    for (const campo of ['categoria_id', 'nome', 'valor', 'estoque', 'descricao']) {
      const el = form.querySelector(`#prod-${campo === 'categoria_id' ? 'categoria' : campo}`);
      const err = form.querySelector(`#erro-prod-${campo}`);
      if (el) el.classList.remove('invalido');
      if (err) err.textContent = '';
    }
  }

  function exibirErros(erros) {
    limparErros();
    for (const [campo, msg] of Object.entries(erros)) {
      const el = form.querySelector(`#prod-${campo === 'categoria_id' ? 'categoria' : campo}`);
      const err = form.querySelector(`#erro-prod-${campo}`);
      if (el) el.classList.add('invalido');
      if (err) err.textContent = msg;
    }
  }

  function resetarFormulario() {
    form.reset();
    idInput.value = '';
    limparErros();
    tituloForm.textContent = 'Novo Produto';
    badgeModo.textContent = 'Cadastro';
    badgeModo.className = 'badge badge-neutral';
    btnSalvar.textContent = 'Cadastrar Produto';
    btnCancelar.classList.add('oculto');
  }

  function editarProduto(p) {
    limparErros();
    idInput.value = String(p.id);
    catSelect.value = String(p.categoria_id);
    nomeInput.value = p.nome;
    valorInput.value = Number(p.valor).toFixed(2).replace('.', ',');
    estoqueInput.value = String(p.estoque);
    descInput.value = p.descricao;

    tituloForm.textContent = `Editando #${p.id}`;
    badgeModo.textContent = 'Edição';
    badgeModo.className = 'badge badge-edit';
    btnSalvar.textContent = 'Salvar Alterações';
    btnCancelar.classList.remove('oculto');
    nomeInput.focus();
  }

  function atualizarCategoriasSelect(categorias) {
    const valForm = catSelect.value;
    const valFiltro = filtroCat.value;

    catSelect.innerHTML = '<option value="">Selecione uma categoria...</option>';
    filtroCat.innerHTML = '<option value="">Todas as categorias</option>';

    for (const c of categorias) {
      const opt1 = document.createElement('option');
      opt1.value = String(c.id);
      opt1.textContent = c.nome;
      catSelect.appendChild(opt1);

      const opt2 = document.createElement('option');
      opt2.value = String(c.id);
      opt2.textContent = c.nome;
      filtroCat.appendChild(opt2);
    }

    if (valForm) catSelect.value = valForm;
    if (valFiltro) filtroCat.value = valFiltro;
  }

  function atualizarKpis(todosProdutos, totalCategorias) {
    document.querySelector('#kpi-total-produtos').textContent = String(todosProdutos.length);
    document.querySelector('#kpi-total-categorias').textContent = String(totalCategorias);

    const criticos = todosProdutos.filter((p) => p.estoque <= 5).length;
    document.querySelector('#kpi-estoque-critico').textContent = String(criticos);

    const patrimonio = todosProdutos.reduce((acc, p) => acc + Number(p.valor) * Number(p.estoque), 0);
    document.querySelector('#kpi-valor-total').textContent = brl.format(patrimonio);
  }

  function renderizarTabela(produtos) {
    contadorEl.textContent = `${produtos.length} ${produtos.length === 1 ? 'item' : 'itens'}`;
    tbody.innerHTML = '';

    if (produtos.length === 0) {
      const tr = document.createElement('tr');
      const td = document.createElement('td');
      td.colSpan = 5;
      td.className = 'empty-state';
      td.textContent = 'Nenhum produto encontrado com os filtros atuais.';
      tr.appendChild(td);
      tbody.appendChild(tr);
      return;
    }

    for (const p of produtos) {
      const tr = document.createElement('tr');

      const tdInfo = document.createElement('td');
      const title = document.createElement('span');
      title.className = 'prod-title';
      title.textContent = p.nome;
      const desc = document.createElement('span');
      desc.className = 'prod-desc';
      desc.textContent = p.descricao;
      tdInfo.append(title, desc);

      const tdCat = document.createElement('td');
      const tag = document.createElement('span');
      tag.className = 'cat-tag';
      tag.textContent = p.categoria;
      tdCat.appendChild(tag);

      const tdVal = document.createElement('td');
      tdVal.className = 'num';
      tdVal.textContent = brl.format(p.valor);

      const tdEst = document.createElement('td');
      tdEst.className = 'num';
      const badge = document.createElement('span');
      const cls = p.estoque === 0 ? 'stock-zero' : p.estoque <= 5 ? 'stock-low' : 'stock-ok';
      badge.className = `stock-badge ${cls}`;
      badge.textContent = `${p.estoque} un.`;
      tdEst.appendChild(badge);

      const tdAcoes = document.createElement('td');
      tdAcoes.className = 'actions-col';

      const btnEdit = document.createElement('button');
      btnEdit.type = 'button';
      btnEdit.className = 'btn-icon';
      btnEdit.textContent = 'Editar';
      btnEdit.addEventListener('click', () => editarProduto(p));

      const btnDel = document.createElement('button');
      btnDel.type = 'button';
      btnDel.className = 'btn-icon danger';
      btnDel.textContent = 'Excluir';
      btnDel.addEventListener('click', () => excluirProduto(p));

      tdAcoes.append(btnEdit, btnDel);
      tr.append(tdInfo, tdCat, tdVal, tdEst, tdAcoes);
      tbody.appendChild(tr);
    }
  }

  async function carregar() {
    const filtros = {
      busca: filtroBusca.value,
      categoria_id: filtroCat.value,
      status_estoque: filtroEstoque.value,
    };

    const [resFiltrados, resTodos, resCats] = await Promise.all([
      api.produtos.listar(filtros),
      api.produtos.listar({}),
      api.categorias.listar(),
    ]);

    atualizarCategoriasSelect(resCats.data || []);
    atualizarKpis(resTodos.data || [], (resCats.data || []).length);
    renderizarTabela(resFiltrados.data || []);
  }

  async function excluirProduto(p) {
    if (!confirm(`Deseja realmente excluir "${p.nome}"?`)) return;
    try {
      await api.produtos.remover(p.id);
      if (Number(idInput.value) === p.id) resetarFormulario();
      mensagens.sucesso('Produto excluído com sucesso.');
      await carregar();
      onDataChanged();
    } catch (e) {
      mensagens.erro(e.message);
    }
  }

  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    if (enviando) return;

    const bruto = {
      id: idInput.value ? Number(idInput.value) : null,
      categoria_id: catSelect.value,
      nome: nomeInput.value,
      valor: valorInput.value,
      estoque: estoqueInput.value,
      descricao: descInput.value,
    };

    const val = validarProduto(bruto);
    if (!val.valido) {
      exibirErros(val.erros);
      return;
    }

    enviando = true;
    btnSalvar.disabled = true;
    limparErros();

    try {
      if (bruto.id) {
        await api.produtos.atualizar(bruto.id, val.dados);
        mensagens.sucesso('Produto atualizado com sucesso.');
      } else {
        await api.produtos.cadastrar(val.dados);
        mensagens.sucesso('Produto cadastrado no inventário.');
      }
      resetarFormulario();
      await carregar();
      onDataChanged();
    } catch (err) {
      if (err instanceof ApiError && Object.keys(err.fields).length > 0) {
        exibirErros(err.fields);
      }
      mensagens.erro(err.message);
    } finally {
      enviando = false;
      btnSalvar.disabled = false;
    }
  });

  btnCancelar.addEventListener('click', resetarFormulario);

  filtroBusca.addEventListener('input', () => carregar().catch((e) => mensagens.erro(e.message)));
  filtroCat.addEventListener('change', () => carregar().catch((e) => mensagens.erro(e.message)));
  filtroEstoque.addEventListener('change', () => carregar().catch((e) => mensagens.erro(e.message)));
  btnLimparFiltros.addEventListener('click', () => {
    filtroBusca.value = '';
    filtroCat.value = '';
    filtroEstoque.value = '';
    carregar().catch((e) => mensagens.erro(e.message));
  });

  return { carregar };
}