/**
 * Camada de acesso à API + utilitários compartilhados.
 * Ajuste API_BASE para o caminho real do backend em produção.
 */
const API_BASE = (() => {
    // Assume que a pasta /backend está ao lado da pasta /frontend na hospedagem
    // (ex: /public_html/frontend/ e /public_html/backend/). Resolve de forma
    // relativa à página atual, então funciona em qualquer subpasta/domínio.
    if (window.API_BASE_OVERRIDE) return window.API_BASE_OVERRIDE;
    return new URL('../backend/api/', window.location.href).href.replace(/\/$/, '');
})();

const Auth = {
    get token() { return localStorage.getItem('pf_token'); },
    set token(v) { v ? localStorage.setItem('pf_token', v) : localStorage.removeItem('pf_token'); },
    get usuario() {
        try { return JSON.parse(localStorage.getItem('pf_usuario') || 'null'); } catch { return null; }
    },
    set usuario(v) { v ? localStorage.setItem('pf_usuario', JSON.stringify(v)) : localStorage.removeItem('pf_usuario'); },
    logout() {
        this.token = null;
        this.usuario = null;
        window.location.href = 'index.html';
    },
    exigirLogin() {
        if (!this.token) window.location.href = 'index.html';
    },
};

async function api(caminho, opcoes = {}) {
    const headers = { 'Content-Type': 'application/json', ...(opcoes.headers || {}) };
    if (Auth.token) headers['Authorization'] = `Bearer ${Auth.token}`;

    let resposta;
    try {
        resposta = await fetch(`${API_BASE}/${caminho}`, { ...opcoes, headers });
    } catch (e) {
        throw new Error('Não foi possível conectar ao servidor. Verifique sua conexão.');
    }

    let dados = null;
    try { dados = await resposta.json(); } catch { /* corpo vazio */ }

    if (resposta.status === 401) {
        Auth.logout();
        throw new Error('Sessão expirada. Faça login novamente.');
    }
    if (!resposta.ok) {
        throw new Error(dados?.erro || `Erro na requisição (${resposta.status}).`);
    }
    return dados;
}

const Api = {
    login: (email, senha) => api('login.php', { method: 'POST', body: JSON.stringify({ email, senha }) }),
    logout: () => api('logout.php', { method: 'POST' }),
    me: () => api('me.php'),
    dashboard: () => api('dashboard.php'),
    categorias: () => api('categorias.php'),
    servicos: () => api('servicos.php'),
    tags: () => api('tags.php'),
    criterios: () => api('criterios.php'),
    criarCategoria: (nome) => api('categorias.php', { method: 'POST', body: JSON.stringify({ nome }) }),
    criarServico: (nome) => api('servicos.php', { method: 'POST', body: JSON.stringify({ nome }) }),
    criarTag: (nome) => api('tags.php', { method: 'POST', body: JSON.stringify({ nome }) }),
    listarFornecedores: (params) => api(`fornecedores.php?${new URLSearchParams(params)}`),
    obterFornecedor: (id) => api(`fornecedor.php?id=${id}`),
    criarFornecedor: (dados) => api('fornecedores.php', { method: 'POST', body: JSON.stringify(dados) }),
    atualizarFornecedor: (id, dados) => api(`fornecedor.php?id=${id}`, { method: 'PUT', body: JSON.stringify(dados) }),
    excluirFornecedor: (id) => api(`fornecedor.php?id=${id}`, { method: 'DELETE' }),
    favoritar: (id, favorito) => api(`fornecedor.php?id=${id}&acao=favoritar`, { method: 'PATCH', body: JSON.stringify({ favorito }) }),
    avaliar: (fornecedorId, notas, comentario) => api('avaliacoes.php', { method: 'POST', body: JSON.stringify({ fornecedor_id: fornecedorId, notas, comentario }) }),

    // --- Clientes ---
    listarClientes: (params) => api(`clientes.php?${new URLSearchParams(params)}`),
    obterCliente: (id) => api(`cliente.php?id=${id}`),
    criarCliente: (dados) => api('clientes.php', { method: 'POST', body: JSON.stringify(dados) }),
    atualizarCliente: (id, dados) => api(`cliente.php?id=${id}`, { method: 'PUT', body: JSON.stringify(dados) }),
    excluirCliente: (id) => api(`cliente.php?id=${id}`, { method: 'DELETE' }),

    // --- Eventos ---
    listarEventos: (params) => api(`eventos.php?${new URLSearchParams(params)}`),
    obterEvento: (id) => api(`evento.php?id=${id}`),
    criarEvento: (dados) => api('eventos.php', { method: 'POST', body: JSON.stringify(dados) }),
    atualizarEvento: (id, dados) => api(`evento.php?id=${id}`, { method: 'PUT', body: JSON.stringify(dados) }),
    excluirEvento: (id) => api(`evento.php?id=${id}`, { method: 'DELETE' }),

    // --- Usuários (seletor de vendedor) e Logs ---
    usuarios: () => api('usuarios.php'),
    criarUsuario: (dados) => api('usuarios.php', { method: 'POST', body: JSON.stringify(dados) }),
    listarUsuariosAdmin: () => api('usuarios.php?completo=1'),
    obterUsuario: (id) => api(`usuarios.php?id=${id}`),
    atualizarUsuario: (id, dados) => api(`usuarios.php?id=${id}`, { method: 'PUT', body: JSON.stringify(dados) }),
    logs: (params) => api(`logs.php?${new URLSearchParams(params)}`),
};

function toast(mensagem, tipo = 'ok') {
    let container = document.querySelector('.toast-container');
    if (!container) {
        container = document.createElement('div');
        container.className = 'toast-container';
        document.body.appendChild(container);
    }
    const el = document.createElement('div');
    el.className = `toast${tipo === 'erro' ? ' erro' : ''}`;
    el.textContent = mensagem;
    container.appendChild(el);
    setTimeout(() => el.remove(), 4200);
}

function formatarMoeda(valor) {
    if (valor === null || valor === undefined || valor === '') return '—';
    return Number(valor).toLocaleString('pt-BR', { style: 'currency', currency: 'BRL' });
}

function formatarData(dataStr) {
    if (!dataStr) return '—';
    const d = new Date(dataStr.replace(' ', 'T'));
    return d.toLocaleDateString('pt-BR');
}

function iniciaisNome(nome) {
    return (nome || '?').split(' ').filter(Boolean).slice(0, 2).map(p => p[0].toUpperCase()).join('');
}

const BADGE_CLASSE = {
    'Ativo': 'badge-ativo',
    'Inativo': 'badge-inativo',
    'Suspenso': 'badge-suspenso',
    'Em negociacao': 'badge-negociacao',
    'Parceiro Oficial': 'badge-parceiro',
    'Fornecedor Premium': 'badge-premium',
};

const BADGE_CLIENTE = {
    'Lead': 'badge-negociacao',
    'Prospect': 'badge-parceiro',
    'Ativo': 'badge-ativo',
    'Inativo': 'badge-inativo',
};

const BADGE_EVENTO = {
    'Orcamento': 'badge-negociacao',
    'Confirmado': 'badge-parceiro',
    'Em andamento': 'badge-premium',
    'Concluido': 'badge-ativo',
    'Cancelado': 'badge-suspenso',
};

/** Aplica o tema salvo (claro/escuro) e devolve função para alternar. */
function iniciarTema() {
    const salvo = localStorage.getItem('pf_tema') || 'dark';
    if (salvo === 'light') document.documentElement.setAttribute('data-theme', 'light');
    return function alternarTema() {
        const atual = document.documentElement.getAttribute('data-theme') === 'light' ? 'light' : 'dark';
        const novo = atual === 'light' ? 'dark' : 'light';
        if (novo === 'light') document.documentElement.setAttribute('data-theme', 'light');
        else document.documentElement.removeAttribute('data-theme');
        localStorage.setItem('pf_tema', novo);
    };
}
window.__alternarTema = iniciarTema();
