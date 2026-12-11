import { criarMensagens } from './ui/mensagens.js';
import { criarFormulario } from './ui/formulario.js';
import { criarTabela } from './ui/tabela.js';

export function criarUi() {
  return {
    mensagens: criarMensagens(document.querySelector('#feedback-banner')),
    formulario: criarFormulario(document.querySelector('#produto-form')),
    tabela: criarTabela(
      document.querySelector('#tabela-corpo'),
      document.querySelector('#contador-produtos')
    ),
    filtroInput: document.querySelector('#filtro-busca'),
  };
}