export function criarAuditoriaView({ api, mensagens }) {
  const filtroEntidade = document.querySelector('#filtro-aud-entidade');
  const filtroAcao = document.querySelector('#filtro-aud-acao');
  const tbody = document.querySelector('#tabela-aud-corpo');

  function formatarData(iso) {
    if (!iso) return '-';
    return new Date(iso).toLocaleString('pt-BR', { dateStyle: 'short', timeStyle: 'medium' });
  }

  function formatarPayload(antes, depois) {
    if (!antes && depois) {
      return `Criado: ${JSON.stringify(depois)}`;
    }
    if (antes && !depois) {
      return `Removido: ${JSON.stringify(antes)}`;
    }
    if (antes && depois) {
      return `Antes: ${JSON.stringify(antes)}\nDepois: ${JSON.stringify(depois)}`;
    }
    return '—';
  }

  async function carregar() {
    const res = await api.auditoria.listar({
      entidade: filtroEntidade.value,
      acao: filtroAcao.value,
    });

    const logs = res.data || [];
    tbody.innerHTML = '';

    if (logs.length === 0) {
      const tr = document.createElement('tr');
      const td = document.createElement('td');
      td.colSpan = 5;
      td.className = 'empty-state';
      td.textContent = 'Nenhum registro de auditoria encontrado.';
      tr.appendChild(td);
      tbody.appendChild(tr);
      return;
    }

    for (const log of logs) {
      const tr = document.createElement('tr');

      const tdData = document.createElement('td');
      tdData.textContent = formatarData(log.criado_em);

      const tdEnt = document.createElement('td');
      const tag = document.createElement('span');
      tag.className = 'cat-tag';
      tag.textContent = `${log.entidade} #${log.entidade_id}`;
      tdEnt.appendChild(tag);

      const tdAcao = document.createElement('td');
      const badge = document.createElement('span');
      const cls = log.acao.includes('EXCLUSAO') || log.acao.includes('SAIDA')
        ? 'stock-zero'
        : log.acao.includes('EDICAO')
          ? 'stock-low'
          : 'stock-ok';
      badge.className = `stock-badge ${cls}`;
      badge.textContent = log.acao;
      tdAcao.appendChild(badge);

      const tdIp = document.createElement('td');
      tdIp.className = 'num';
      tdIp.textContent = log.ip_origem;

      const tdDiff = document.createElement('td');
      const pre = document.createElement('pre');
      pre.className = 'audit-diff';
      pre.textContent = formatarPayload(log.dados_anteriores, log.dados_novos);
      tdDiff.appendChild(pre);

      tr.append(tdData, tdEnt, tdAcao, tdIp, tdDiff);
      tbody.appendChild(tr);
    }
  }

  filtroEntidade.addEventListener('change', () => carregar().catch((e) => mensagens.erro(e.message)));
  filtroAcao.addEventListener('change', () => carregar().catch((e) => mensagens.erro(e.message)));

  return { carregar };
}