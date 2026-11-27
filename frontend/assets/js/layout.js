/**
 * Renderiza a sidebar e a topbar em qualquer página que tenha
 * <div id="layout-sidebar"></div> e <div id="layout-topbar"></div>.
 */
function renderizarLayout(paginaAtiva) {
    const usuario = Auth.usuario;

    const itens = [
        { id: 'dashboard', href: 'dashboard.html', label: 'Dashboard', icone: 'M3 13h4v7H3zM10 4h4v16h-4zM17 9h4v11h-4z' },
        { id: 'fornecedores', href: 'fornecedores.html', label: 'Fornecedores', icone: 'M3 7l9-4 9 4-9 4-9-4zm0 5l9 4 9-4M3 17l9 4 9-4' },
        { id: 'clientes', href: 'clientes.html', label: 'Clientes', icone: 'M16 11c1.7 0 3-1.3 3-3s-1.3-3-3-3-3 1.3-3 3 1.3 3 3 3zM8 11c1.7 0 3-1.3 3-3S9.7 5 8 5 5 6.3 5 8s1.3 3 3 3zM8 13c-2.7 0-8 1.3-8 4v3h10M16 13c-.5 0-1 0-1.6.1 1.6 1 2.6 2.4 2.6 3.9v3h6v-3c0-2.7-5.3-4-7-4z' },
        { id: 'eventos', href: 'eventos.html', label: 'Eventos', icone: 'M8 2v4M16 2v4M3 9h18M5 5h14a2 2 0 012 2v12a2 2 0 01-2 2H5a2 2 0 01-2-2V7a2 2 0 012-2z' },
        { id: 'favoritos', href: 'fornecedores.html?favorito=1', label: 'Favoritos', icone: 'M12 17.3l-6.2 3.7 1.6-7L2 9.2l7.1-.6L12 2l2.9 6.6 7.1.6-5.4 4.8 1.6 7z' },
        { id: 'logs', href: 'logs.html', label: 'Logs de auditoria', icone: 'M9 12h6M9 16h6M9 8h6M5 21V5a2 2 0 012-2h7l5 5v13a2 2 0 01-2 2H7a2 2 0 01-2-2z', restrito: ['Administrador', 'Gerente'] },
    ].filter(i => !i.restrito || i.restrito.includes(usuario?.perfil));

    const sidebar = document.getElementById('layout-sidebar');
    if (sidebar) {
        sidebar.outerHTML = `
        <aside class="sidebar" id="sidebar">
            <div class="marca">
                <div class="marca-selo">P</div>
                <div class="marca-texto">Proventus<small>Gestão de Fornecedores</small></div>
            </div>
            <nav class="nav-grupo">
                <div class="nav-grupo-titulo">Principal</div>
                ${itens.map(i => `
                    <a href="${i.href}" class="nav-item ${paginaAtiva === i.id ? 'ativo' : ''}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="${i.icone}"/></svg>
                        <span class="rotulo-nav">${i.label}</span>
                    </a>`).join('')}
            </nav>
            <div class="sidebar-rodape">
                <a href="#" class="nav-item" id="btn-recolher">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 6l-6 6 6 6M20 6l-6 6 6 6"/></svg>
                    <span class="rotulo-nav">Recolher menu</span>
                </a>
                <a href="#" class="nav-item" id="btn-sair">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4M16 17l5-5-5-5M21 12H9"/></svg>
                    <span class="rotulo-nav">Sair</span>
                </a>
            </div>
        </aside>`;
    }

    const topbar = document.getElementById('layout-topbar');
    if (topbar) {
        topbar.outerHTML = `
        <header class="topbar">
            <button class="btn btn-fantasma" id="btn-menu-mobile" style="display:none">
                <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
            </button>
            <div class="topbar-busca">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="7"/><path d="M21 21l-4.3-4.3"/></svg>
                <input type="search" id="busca-global" placeholder="Buscar fornecedor, cidade, serviço, tag…" autocomplete="off">
            </div>
            <div style="display:flex; align-items:center; gap:14px;">
                <button class="btn btn-fantasma" id="btn-tema" title="Alternar tema">
                    <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>
                </button>
                <div style="display:flex; align-items:center; gap:10px; padding-left:14px; border-left:1px solid var(--border);">
                    <div style="width:32px;height:32px;border-radius:50%;background:var(--accent-soft);color:var(--accent);display:flex;align-items:center;justify-content:center;font-weight:700;font-size:12px;">${iniciaisNome(usuario?.nome)}</div>
                    <div style="line-height:1.2;">
                        <div style="font-weight:600; font-size:13px;">${usuario?.nome || ''}</div>
                        <div style="font-size:11px; color:var(--text-muted);">${usuario?.perfil || ''}</div>
                    </div>
                </div>
            </div>
        </header>`;
    }

    document.getElementById('btn-sair')?.addEventListener('click', (e) => {
        e.preventDefault();
        Api.logout().catch(() => {}).finally(() => Auth.logout());
    });

    document.getElementById('btn-recolher')?.addEventListener('click', (e) => {
        e.preventDefault();
        document.getElementById('sidebar').classList.toggle('recolhida');
    });

    document.getElementById('btn-tema')?.addEventListener('click', window.__alternarTema);

    document.getElementById('busca-global')?.addEventListener('keydown', (e) => {
        if (e.key === 'Enter' && e.target.value.trim()) {
            window.location.href = `fornecedores.html?q=${encodeURIComponent(e.target.value.trim())}`;
        }
    });
}
