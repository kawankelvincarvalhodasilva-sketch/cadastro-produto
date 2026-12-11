export function criarMensagens(bannerEl) {
  let timer = null;

  function mostrar(texto, tipo = 'sucesso') {
    clearTimeout(timer);
    bannerEl.textContent = texto;
    bannerEl.className = `banner ${tipo}`;
    timer = setTimeout(() => {
      bannerEl.className = 'banner oculto';
    }, 5000);
  }

  return {
    sucesso: (msg) => mostrar(msg, 'sucesso'),
    erro: (msg) => mostrar(msg, 'erro'),
  };
}