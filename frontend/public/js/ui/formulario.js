const CAMPOS = ['categoria', 'nome', 'valor', 'estoque', 'descricao'];

export function criarFormulario(formEl) {
  const idInput = formEl.querySelector('#produto-id');
  const tituloEl = document.querySelector('#form-titulo');
  const badgeEl = document.querySelector('#modo-badge');
  const btnSalvar = formEl.querySelector('#btn-salvar');
  const btnCancelar = formEl.querySelector('#btn-cancelar');

  function limparErros() {
    for (const campo of CAMPOS) {
      const input = formEl.querySelector(`#${campo}`);
      const erro = formEl.querySelector(`#erro-${campo}`);
      input.classList.remove('invalido');
      erro.textContent = '';
    }
  }

  function exibirErros(erros) {
    limparErros();
    for (const [campo, mensagem] of Object.entries(erros)) {
      const input = formEl.querySelector(`#${campo}`);
      const erro = formEl.querySelector(`#erro-${campo}`);
      if (input && erro) {
        input.classList.add('invalido');
        erro.textContent = mensagem;
      }
    }
  }

  function lerDados() {
    return {
      id: idInput.value ? Number(idInput.value) : null,
      categoria: formEl.querySelector('#categoria').value,
      nome: formEl.querySelector('#nome').value,
      valor: formEl.querySelector('#valor').value,
      estoque: formEl.querySelector('#estoque').value,
      descricao: formEl.querySelector('#descricao').value,
    };
  }

  function preencherParaEdicao(produto) {
    limparErros();
    idInput.value = String(produto.id);
    formEl.querySelector('#categoria').value = produto.categoria;
    formEl.querySelector('#nome').value = produto.nome;
    formEl.querySelector('#valor').value = Number(produto.valor).toFixed(2).replace('.', ',');
    formEl.querySelector('#estoque').value = String(produto.estoque);
    formEl.querySelector('#descricao').value = produto.descricao;

    tituloEl.textContent = `Editando #${produto.id}`;
    badgeEl.textContent = 'Edição';
    badgeEl.className = 'badge badge-edit';
    btnSalvar.textContent = 'Salvar Alterações';
    btnCancelar.classList.remove('oculto');
    formEl.querySelector('#nome').focus();
  }

  function resetar() {
    formEl.reset();
    idInput.value = '';
    limparErros();
    tituloEl.textContent = 'Novo Produto';
    badgeEl.textContent = 'Cadastro';
    badgeEl.className = 'badge badge-neutral';
    btnSalvar.textContent = 'Cadastrar Produto';
    btnCancelar.classList.add('oculto');
  }

  function definirEnviando(enviando) {
    btnSalvar.disabled = enviando;
  }

  return {
    lerDados,
    limparErros,
    exibirErros,
    preencherParaEdicao,
    resetar,
    definirEnviando,
    onCancelar: (cb) => btnCancelar.addEventListener('click', cb),
    onSubmit: (cb) => formEl.addEventListener('submit', (e) => {
      e.preventDefault();
      cb();
    }),
  };
}