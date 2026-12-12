export const TIPOS_MOVIMENTACAO = [
  'Compra / Reposição',
  'Devolução de Cliente',
  'Ajuste de Entrada',
  'Venda / Expedição',
  'Avaria / Perda',
  'Ajuste de Saída',
];

export function normalizarValor(raw) {
  if (typeof raw === 'number') return Number.isFinite(raw) ? Number(raw.toFixed(2)) : null;
  if (typeof raw !== 'string' || raw.trim() === '') return null;

  const texto = raw.trim();
  const limpo = texto.includes(',')
    ? texto.replace(/\./g, '').replace(',', '.')
    : texto;

  if (!/^-?\d+(\.\d+)?$/.test(limpo)) return null;
  return Number(Number(limpo).toFixed(2));
}

export function validarCategoria(dados) {
  const erros = {};
  const nome = String(dados.nome ?? '').trim().replace(/\s+/g, ' ');
  const descricao = String(dados.descricao ?? '').trim();

  if (!nome) {
    erros.nome = 'O nome da categoria é obrigatório.';
  } else if (nome.length < 3 || nome.length > 80) {
    erros.nome = 'O nome deve ter entre 3 e 80 caracteres.';
  }

  if (descricao.length > 255) {
    erros.descricao = 'A descrição deve ter no máximo 255 caracteres.';
  }

  return {
    valido: Object.keys(erros).length === 0,
    dados: { nome, descricao },
    erros,
  };
}

export function validarProduto(dados) {
  const erros = {};
  const catStr = String(dados.categoria_id ?? '').trim();
  const categoria_id = /^[1-9]\d*$/.test(catStr) ? Number(catStr) : null;
  const nome = String(dados.nome ?? '').trim().replace(/\s+/g, ' ');
  const descricao = String(dados.descricao ?? '').trim();
  const valor = normalizarValor(dados.valor);
  const estoqueStr = String(dados.estoque ?? '').trim();
  const estoque = /^-?\d+$/.test(estoqueStr) ? Number(estoqueStr) : null;

  if (categoria_id === null) {
    erros.categoria_id = 'Selecione uma categoria válida.';
  }

  if (!nome) {
    erros.nome = 'O nome do produto é obrigatório.';
  } else if (nome.length < 3 || nome.length > 120) {
    erros.nome = 'O nome deve ter entre 3 e 120 caracteres.';
  }

  if (!descricao) {
    erros.descricao = 'A descrição é obrigatória.';
  } else if (descricao.length < 10 || descricao.length > 500) {
    erros.descricao = 'A descrição deve ter entre 10 e 500 caracteres.';
  }

  if (valor === null) {
    erros.valor = 'Informe um valor numérico válido.';
  } else if (valor <= 0 || valor > 9999999.99) {
    erros.valor = 'O valor deve ser maior que zero.';
  }

  if (estoque === null) {
    erros.estoque = 'O estoque deve ser um número inteiro.';
  } else if (estoque < 0 || estoque > 1000000) {
    erros.estoque = 'O estoque não pode ser negativo.';
  }

  return {
    valido: Object.keys(erros).length === 0,
    dados: { categoria_id: categoria_id ?? 0, nome, descricao, valor: valor ?? 0, estoque: estoque ?? 0 },
    erros,
  };
}

export function validarMovimentacao(dados) {
  const erros = {};
  const prodStr = String(dados.produto_id ?? '').trim();
  const produto_id = /^[1-9]\d*$/.test(prodStr) ? Number(prodStr) : null;
  const tipo = String(dados.tipo ?? '').trim();
  const qtdStr = String(dados.quantidade ?? '').trim();
  const quantidade = /^-?\d+$/.test(qtdStr) ? Number(qtdStr) : null;
  const observacao = String(dados.observacao ?? '').trim();

  if (produto_id === null) {
    erros.produto_id = 'Selecione um produto.';
  }

  if (!tipo || !TIPOS_MOVIMENTACAO.includes(tipo)) {
    erros.tipo = 'Selecione um tipo de movimentação válido.';
  }

  if (quantidade === null || quantidade <= 0) {
    erros.quantidade = 'A quantidade deve ser maior que zero.';
  }

  if (observacao.length > 255) {
    erros.observacao = 'A observação deve ter no máximo 255 caracteres.';
  }

  return {
    valido: Object.keys(erros).length === 0,
    dados: { produto_id: produto_id ?? 0, tipo, quantidade: quantidade ?? 0, observacao },
    erros,
  };
}