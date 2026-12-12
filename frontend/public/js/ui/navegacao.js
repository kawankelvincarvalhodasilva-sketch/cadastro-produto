const TITULOS_VIEWS = {
  produtos: {
    titulo: 'Produtos & Inventário',
    subtitulo: 'Gerencie o catálogo, preços e níveis de estoque',
  },
  estoque: {
    titulo: 'Entrada & Saída de Estoque',
    subtitulo: 'Registre movimentações transacionais com atualização automática de saldo',
  },
  categorias: {
    titulo: 'Categorias de Produtos',
    subtitulo: 'Organize os grupos de classificação do inventário',
  },
  auditoria: {
    titulo: 'Histórico & Auditoria',
    subtitulo: 'Trilha imutável de alterações registradas no banco de dados',
  },
};

export function criarNavegacao({ onViewChange }) {
  const welcomeScreen = document.querySelector('#welcome-screen');
  const appLayout = document.querySelector('#app-layout');
  const sidebar = document.querySelector('#sidebar');
  const overlay = document.querySelector('#sidebar-overlay');
  const pageTitle = document.querySelector('#page-title');
  const pageSubtitle = document.querySelector('#page-subtitle');
  const navButtons = Array.from(document.querySelectorAll('.nav-item[data-view]'));
  const viewSections = Array.from(document.querySelectorAll('.view-section'));

  function entrarNoSistema() {
    welcomeScreen.classList.add('oculto');
    appLayout.classList.remove('oculto');
    selecionarView('produtos');
  }

  function voltarTelaInicial() {
    appLayout.classList.add('oculto');
    welcomeScreen.classList.remove('oculto');
  }

  function fecharMobileSidebar() {
    sidebar.classList.remove('mobile-open');
    overlay.classList.add('oculto');
  }

  function selecionarView(viewName) {
    navButtons.forEach((btn) => {
      btn.classList.toggle('active', btn.dataset.view === viewName);
    });

    viewSections.forEach((sec) => {
      sec.classList.toggle('oculto', sec.id !== `view-${viewName}`);
    });

    const meta = TITULOS_VIEWS[viewName] || TITULOS_VIEWS.produtos;
    pageTitle.textContent = meta.titulo;
    pageSubtitle.textContent = meta.subtitulo;

    fecharMobileSidebar();
    onViewChange(viewName);
  }

  document.querySelector('#btn-entrar-sistema').addEventListener('click', entrarNoSistema);
  document.querySelector('#btn-sair-tela').addEventListener('click', voltarTelaInicial);

  document.querySelector('#btn-toggle-sidebar').addEventListener('click', () => {
    sidebar.classList.toggle('collapsed');
  });

  document.querySelector('#btn-mobile-menu').addEventListener('click', () => {
    sidebar.classList.add('mobile-open');
    overlay.classList.remove('oculto');
  });

  overlay.addEventListener('click', fecharMobileSidebar);

  navButtons.forEach((btn) => {
    btn.addEventListener('click', () => selecionarView(btn.dataset.view));
  });

  return { selecionarView };
}