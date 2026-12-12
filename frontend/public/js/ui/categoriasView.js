import { ApiError } from '../api.js';
import { validarCategoria } from '../validador.js';

export function criarCategoriasView({ api, mensagens, onDataChanged }) {
  const form = document.querySelector('#categoria-form');
  const idInput = document.querySelector('#cat-id');
  const nomeInput = document.querySelector('#cat-nome');
  const descInput = document.querySelector('#cat-descricao');
  const tituloForm = document.querySelector('#cat-form-titulo');
  const badgeModo = document.querySelector('#cat-modo-badge');
  const btnSalvar = document.querySelector('#btn-cat-salvar');
  const btnCancelar = document.querySelector('#btn-cat-cancelar');
  const tbody = document.querySelector('#tabela-cat-corpo');
  const contadorEl = document.querySelector('#cat-contador');

  let enviando = false;

  function limparErros() {
    for (const c of ['nome', 'descricao']) {
      form.querySelector(`#cat-${c}`).classList.remove('invalido');
      form.querySelector(`#erro-cat-${c}`).textContent = '';
    }
  }

  function exibirErros(erros) {
    limparErros();
    for (const [c, msg] of Object.entries(erros)) {
      const el = form.querySelector(`#cat-${c}`);
      const err = form.querySelector(`#erro-cat-${c}`);
      if (el) el.classList.add('invalido');
      if (err) err.textContent = msg;
    }
  }

  function resetarFormulario() {
    form.reset();
    idInput.value = '';
    limparErros();
    tituloForm.textContent = 'Nova Categoria';
    badgeModo.textContent = 'Cadastro';
    badgeModo.className = 'badge badge-neutral';
    btnSalvar.textContent = 'Salvar Categoria';
    btnCancelar.classList.add('oculto');
  }

  function editarCategoria(c) {
    limparErros();
    idInput.value = String(c.id);
    nomeInput.value = c.nome;
    descInput.value = c.descricao;
    tituloForm.textContent = `Editando #${c.id}`;
    badgeModo.textContent = 'Edição';
    badgeModo.className = 'badge badge-edit';
    btnSalvar.textContent = 'Atualizar Categoria';
    btnCancelar.classList.remove('oculto');
    nomeInput.focus();
  }

  async function carregar() {
    const res = await api.categorias.listar();
    const lista = res.data || [];
    contadorEl.textContent = `${lista.length} ${lista.length === 1 ? 'categoria' : 'categorias'}`;
    tbody.innerHTML = '';

    if (lista.length === 0) {
      const tr = document.createElement('tr');
      const td = document.createElement('td');
      td.colSpan = 4;
      td.className = 'empty-state';
      td.textContent = 'Nenhuma categoria cadastrada.';
      tr.appendChild(td);
      tbody.appendChild(tr);
      return;
    }

    for (const c of lista) {
      const tr = document.createElement('tr');

      const tdNome = document.createElement('td');
      const span = document.createElement('span');
      span.className = 'prod-title';
      span.textContent = c.nome;
      tdNome.appendChild(span);

      const tdDesc = document.createElement('td');
      tdDesc.textContent = c.descricao || '—';

      const tdTotal = document.createElement('td');
      tdTotal.className = 'num';
      const badge = document.createElement('span');
      badge.className = 'cat-tag';
      badge.textContent = `${c.total_produtos} prod.`;
      tdTotal.appendChild(badge);

      const tdAcoes = document.createElement('td');
      tdAcoes.className = 'actions-col';

      const btnEdit = document.createElement('button');
      btnEdit.type = 'button';
      btnEdit.className = 'btn-icon';
      btnEdit.textContent = 'Editar';
      btnEdit.addEventListener('click', () => editarCategoria(c));

      const btnDel = document.createElement('button');
      btnDel.type = 'button';
      btnDel.className = 'btn-icon danger';
      btnDel.textContent = 'Excluir';
      btnDel.addEventListener('click', async () => {
        if (!confirm(`Excluir a categoria "${c.nome}"?`)) return;
        try {
          await api.categorias.remover(c.id);
          if (Number(idInput.value) === c.id) resetarFormulario();
          mensagens.sucesso('Categoria removida com sucesso.');
          await carregar();
          onDataChanged();
        } catch (err) {
          mensagens.erro(err.message);
        }
      });

      tdAcoes.append(btnEdit, btnDel);
      tr.append(tdNome, tdDesc, tdTotal, tdAcoes);
      tbody.appendChild(tr);
    }
  }

  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    if (enviando) return;

    const id = idInput.value ? Number(idInput.value) : null;
    const val = validarCategoria({ nome: nomeInput.value, descricao: descInput.value });
    if (!val.valido) {
      exibirErros(val.erros);
      return;
    }

    enviando = true;
    btnSalvar.disabled = true;
    limparErros();

    try {
      if (id) {
        await api.categorias.atualizar(id, val.dados);
        mensagens.sucesso('Categoria atualizada.');
      } else {
        await api.categorias.cadastrar(val.dados);
        mensagens.sucesso('Categoria cadastrada.');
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

  return { carregar };
}