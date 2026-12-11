export const CATEGORIAS_PERMITIDAS = [
  'Eletrônicos',
  'Periféricos',
  'Mobiliário',
  'Áudio & Vídeo',
  'Armazenamento',
  'Redes',
  'Acessórios',
];

export function normalizarValor(raw) {
  if (typeof raw === 'number') return Number.isFinite(raw) ? Number(raw.toFixed(2)) : null;
  if (typeof raw !== 'string' || raw.trim() === '') return null;
  const limpo = raw.trim().replace(/\./g, '').replace(',', '.');
  if (!/^-?\d+(\.\d+)?$/.test(limpo)) return null;
  return Number(Number(limpo).toFixed(2));
}

export function validarProduto(dados) {
  const erros = {};
  const categoria = String(dados.categoria ?? '').trim();
  const nome = String(dados.nome ?? '').trim().replace(/\s+/g, ' ');
  const descricao = String(dados.descricao ?? '').trim();
  const valor = normalizarValor(dados.valor);
  const estoqueStr = String(dados.estoque ?? '').trim();
  const estoque = /^-?\d+$/.test(estoqueStr) ? Number(estoqueStr) : null;

  if (!categoria) {
    erros.categoria = 'A categoria é obrigatória.';
  } else if (!CATEGORIAS_PERMITIDAS.includes(categoria)) {
    erros.categoria = 'Selecione uma categoria válida.';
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
    dados: { categoria, nome, descricao, valor: valor ?? 0, estoque: estoque ?? 0 },
    erros,
  };
}