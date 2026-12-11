export function afirmar(condicao, mensagem = 'Falha na asserção.') {
  if (!condicao) throw new Error(mensagem);
}

export function afirmarIgual(esperado, atual, mensagem = '') {
  if (esperado !== atual) {
    throw new Error(`${mensagem} Esperado: ${JSON.stringify(esperado)} | Atual: ${JSON.stringify(atual)}`.trim());
  }
}