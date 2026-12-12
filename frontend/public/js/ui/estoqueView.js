import { ApiError } from '../api.js';
import { validarMovimentacao } from '../validador.js';

export function criarEstoqueView({ api, mensagens, onDataChanged }) {
  const form = document.querySelector('#mov-form');
  const prodSelect = document.querySelector('#mov-produto');
  const tipoSelect = document.querySelector('#mov-tipo');
  const qtdInput = document.querySelector('#mov-quantidade');
  const obsInput = document.querySelector('#mov-observacao');
  const btnSalvar = document.querySelector('#btn-mov-salvar');
  const filtroDirecao = document.querySelector('#filtro-mov-direcao');
  const tbody = document.querySelector('#tabela-mov-corpo');

  let enviando = false;

  function limparErros() {
    for (const c of ['produto_id', 'tipo', 'quantidade', 'observacao']) {
      const el = form.querySelector(`#mov-${c === 'produto_id' ? 'produto' : c}`);
      const err = form.querySelector(`#erro-mov-${c}`);
      if (el) el.classList.remove('invalido');
      if (err) err.textContent = '';
    }
  }

  function exibirErros(erros) {
    limparErros();
    for (const [c, msg] of Object.entries(erros)) {
      const el = form.querySelector(`#mov-${c === 'produto_id' ? 'produto' : c}`);
      const err = form.querySelector(`#erro-mov-${c}`);
      if (el) el.classList.add('invalido');
      if (err) err.textContent = msg;
    }
  }

  function formatarData(iso) {
    if (!iso) return '-';
    return new Date(iso).toLocaleString('pt-BR', { dateStyle: 'short', timeStyle: 'short' });
  }

  async function carregar() {
    const [resProds, resMovs] = await Promise.all([
      api.produtos.listar({}),
      api.estoque.listar({ direcao: filtroDirecao.value }),
    ]);

    const selecionado = prodSelect.value;
    prodSelect.innerHTML = '<option value="">Selecione um produto...</option>';
    for (const p of resProds.data || []) {
      const opt = document.createElement('option');
      opt.value = String(p.id);
      opt.textContent = `${p.nome} (${p.categoria}) — Saldo: ${p.estoque} un.`;
      prodSelect.appendChild(opt);
    }
    if (selecionado) prodSelect.value = selecionado;

    tbody.innerHTML = '';
    const lista = resMovs.data || [];
    if (lista.length === 0) {
      const tr = document.createElement('tr');
      const td = document.createElement('td');
      td.colSpan = 5;
      td.className = 'empty-state';
      td.textContent = 'Nenhuma movimentação de estoque registrada.';
      tr.appendChild(td);
      tbody.appendChild(tr);
      return;
    }

    for (const m of lista) {
      const tr = document.createElement('tr');

      const tdData = document.createElement('td');
      tdData.textContent = formatarData(m.criado_em);

      const tdProd = document.createElement('td');
      const spanNome = document.createElement('span');
      spanNome.className = 'prod-title';
      spanNome.textContent = m.produto;
      const spanObs = document.createElement('span');
      spanObs.className = 'prod-desc';
      spanObs.textContent = m.observacao || m.categoria;
      tdProd.append(spanNome, spanObs);

      const tdTipo = document.createElement('td');
      const tag = document.createElement('span');
      tag.className = m.direcao === 'ENTRADA' ? 'stock-badge stock-ok' : 'stock-badge stock-zero';
      tag.textContent = `${m.direcao === 'ENTRADA' ? '+' : '-'} ${m.tipo}`;
      tdTipo.appendChild(tag);

      const tdQtd = document.createElement('td');
      tdQtd.className = 'num';
      tdQtd.textContent = `${m.direcao === 'ENTRADA' ? '+' : '-'}${m.quantidade}`;

      const tdSaldo = document.createElement('td');
      tdSaldo.className = 'num';
      tdSaldo.textContent = `${m.saldo_anterior} → ${m.saldo_posterior} un.`;

      tr.append(tdData, tdProd, tdTipo, tdQtd, tdSaldo);
      tbody.appendChild(tr);
    }
  }

  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    if (enviando) return;

    const val = validarMovimentacao({
      produto_id: prodSelect.value,
      tipo: tipoSelect.value,
      quantidade: qtdInput.value,
      observacao: obsInput.value,
    });

    if (!val.valido) {
      exibirErros(val.erros);
      return;
    }

    enviando = true;
    btnSalvar.disabled = true;
    limparErros();

    try {
      await api.estoque.movimentar(val.dados);
      form.reset();
      mensagens.sucesso('Movimentação registrada e saldo atualizado!');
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

  filtroDirecao.addEventListener('change', () => carregar().catch((e) => mensagens.erro(e.message)));

  return { carregar };
}