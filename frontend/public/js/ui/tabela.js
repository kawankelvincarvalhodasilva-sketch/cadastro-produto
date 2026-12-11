const formatadorBRL = new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' });

export function criarTabela(tbodyEl, contadorEl) {
  function classeEstoque(qtd) {
    if (qtd === 0) return 'stock-zero';
    if (qtd <= 5) return 'stock-low';
    return 'stock-ok';
  }

  function renderizar(produtos, { onEditar, onExcluir }) {
    contadorEl.textContent = `${produtos.length} ${produtos.length === 1 ? 'produto' : 'produtos'}`;
    tbodyEl.innerHTML = '';

    if (produtos.length === 0) {
      const tr = document.createElement('tr');
      const td = document.createElement('td');
      td.colSpan = 5;
      td.className = 'empty-state';
      td.textContent = 'Nenhum produto encontrado no inventário.';
      tr.appendChild(td);
      tbodyEl.appendChild(tr);
      return;
    }

    for (const p of produtos) {
      const tr = document.createElement('tr');

      const tdInfo = document.createElement('td');
      const spanNome = document.createElement('span');
      spanNome.className = 'prod-title';
      spanNome.textContent = p.nome;
      const spanDesc = document.createElement('span');
      spanDesc.className = 'prod-desc';
      spanDesc.textContent = p.descricao;
      tdInfo.append(spanNome, spanDesc);

      const tdCat = document.createElement('td');
      const tag = document.createElement('span');
      tag.className = 'cat-tag';
      tag.textContent = p.categoria;
      tdCat.appendChild(tag);

      const tdValor = document.createElement('td');
      tdValor.className = 'num';
      tdValor.textContent = formatadorBRL.format(p.valor);

      const tdEstoque = document.createElement('td');
      tdEstoque.className = 'num';
      const badge = document.createElement('span');
      badge.className = `stock-badge ${classeEstoque(p.estoque)}`;
      badge.textContent = `${p.estoque} un.`;
      tdEstoque.appendChild(badge);

      const tdAcoes = document.createElement('td');
      tdAcoes.className = 'actions-col';

      const btnEditar = document.createElement('button');
      btnEditar.type = 'button';
      btnEditar.className = 'btn-icon';
      btnEditar.textContent = 'Editar';
      btnEditar.addEventListener('click', () => onEditar(p));

      const btnExcluir = document.createElement('button');
      btnExcluir.type = 'button';
      btnExcluir.className = 'btn-icon danger';
      btnExcluir.textContent = 'Excluir';
      btnExcluir.addEventListener('click', () => onExcluir(p));

      tdAcoes.append(btnEditar, btnExcluir);
      tr.append(tdInfo, tdCat, tdValor, tdEstoque, tdAcoes);
      tbodyEl.appendChild(tr);
    }
  }

  return { renderizar };
}