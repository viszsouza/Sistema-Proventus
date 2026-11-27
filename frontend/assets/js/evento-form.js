Auth.exigirLogin();
renderizarLayout('eventos');

const params = new URLSearchParams(window.location.search);
const eventoId = params.get('id');
let clienteSelecionadoId = params.get('cliente_id') ? Number(params.get('cliente_id')) : null;
let listaFornecedoresCatalogo = [];
let listaServicosCatalogo = [];

// ---------------- Abas ----------------
document.querySelectorAll('.tab').forEach(tab => {
    tab.addEventListener('click', () => {
        document.querySelectorAll('.tab').forEach(t => t.classList.remove('ativa'));
        document.querySelectorAll('.painel-tab').forEach(p => p.classList.remove('ativa'));
        tab.classList.add('ativa');
        document.querySelector(`.painel-tab[data-painel="${tab.dataset.tab}"]`).classList.add('ativa');
    });
});

// ---------------- Seleção de cliente (busca com autocomplete) ----------------
function mostrarClienteSelecionado(cliente) {
    clienteSelecionadoId = cliente.id;
    document.getElementById('area-cliente').style.display = 'none';
    document.getElementById('cliente-selecionado-box').style.display = 'block';
    document.getElementById('cliente-selecionado-nome').textContent = cliente.nome;
    document.getElementById('cliente-selecionado-contato').textContent = [cliente.whatsapp, cliente.email].filter(Boolean).join(' · ') || 'Sem contato cadastrado';
}
document.getElementById('btn-trocar-cliente').addEventListener('click', () => {
    clienteSelecionadoId = null;
    document.getElementById('area-cliente').style.display = 'block';
    document.getElementById('cliente-selecionado-box').style.display = 'none';
    document.getElementById('busca-cliente').value = '';
    document.getElementById('busca-cliente').focus();
});

let debounceClienteBusca;
document.getElementById('busca-cliente').addEventListener('input', (e) => {
    clearTimeout(debounceClienteBusca);
    const termo = e.target.value.trim();
    const caixa = document.getElementById('resultado-busca-cliente');
    if (!termo) { caixa.style.display = 'none'; return; }
    debounceClienteBusca = setTimeout(async () => {
        try {
            const resp = await Api.listarClientes({ q: termo, por_pagina: 8 });
            if (!resp.itens.length) {
                caixa.innerHTML = `<div class="selecao-cliente-item" style="color:var(--text-muted);">Nenhum cliente encontrado. <a href="clientes.html" style="color:var(--accent);">Cadastrar novo cliente</a></div>`;
            } else {
                caixa.innerHTML = resp.itens.map(c => `
                    <div class="selecao-cliente-item" data-id="${c.id}" data-nome="${c.nome}" data-contato="${c.whatsapp || c.email || ''}">
                        <strong>${c.nome}</strong> ${c.nome_fantasia ? '— ' + c.nome_fantasia : ''}
                    </div>`).join('');
                caixa.querySelectorAll('.selecao-cliente-item[data-id]').forEach(el => {
                    el.addEventListener('click', () => {
                        mostrarClienteSelecionado({ id: Number(el.dataset.id), nome: el.dataset.nome, whatsapp: el.dataset.contato });
                        caixa.style.display = 'none';
                    });
                });
            }
            caixa.style.display = 'block';
        } catch (err) { toast(err.message, 'erro'); }
    }, 300);
});

// ---------------- Fornecedores vinculados (blocos repetíveis) ----------------
function criarBlocoFornecedorEvento(f = {}) {
    const div = document.createElement('div');
    div.className = 'bloco-repetivel';
    const opcoesFornecedor = listaFornecedoresCatalogo.map(fo =>
        `<option value="${fo.id}" ${fo.id === f.fornecedor_id ? 'selected' : ''}>${fo.nome_fantasia}</option>`
    ).join('');
    const opcoesServico = listaServicosCatalogo.map(s =>
        `<option value="${s.id}" ${s.id === f.servico_id ? 'selected' : ''}>${s.nome}</option>`
    ).join('');
    div.innerHTML = `
        <button type="button" class="remover">✕</button>
        <div class="linha-form col-2">
            <div class="campo">
                <label>Fornecedor *</label>
                <select class="fe-fornecedor">
                    <option value="">Selecione…</option>
                    ${opcoesFornecedor}
                </select>
            </div>
            <div class="campo">
                <label>Categoria de serviço (catálogo)</label>
                <select class="fe-servico-id">
                    <option value="">—</option>
                    ${opcoesServico}
                </select>
            </div>
        </div>
        <div class="campo">
            <label>O que esse fornecedor vai fazer neste evento</label>
            <input type="text" class="fe-servico-prestado" value="${f.servico_prestado || ''}" placeholder="Ex: Buffet completo para 200 convidados, com estação de sobremesas">
        </div>
        <div class="linha-form col-2">
            <div class="campo"><label>Valor acordado (R$)</label><input type="number" step="0.01" min="0" class="fe-valor" value="${f.valor_acordado || ''}"></div>
            <div class="campo">
                <label>Status</label>
                <select class="fe-status">
                    <option value="Pendente" ${f.status === 'Pendente' || !f.status ? 'selected' : ''}>Pendente</option>
                    <option value="Confirmado" ${f.status === 'Confirmado' ? 'selected' : ''}>Confirmado</option>
                    <option value="Cancelado" ${f.status === 'Cancelado' ? 'selected' : ''}>Cancelado</option>
                </select>
            </div>
        </div>
        <div class="campo"><label>Observações</label><input type="text" class="fe-observacoes" value="${f.observacoes || ''}"></div>
    `;
    div.querySelector('.remover').addEventListener('click', () => div.remove());
    return div;
}
document.getElementById('add-fornecedor-evento').addEventListener('click', () => {
    if (!listaFornecedoresCatalogo.length) { toast('Nenhum fornecedor cadastrado ainda. Cadastre fornecedores primeiro.', 'erro'); return; }
    document.getElementById('lista-fornecedores-evento').appendChild(criarBlocoFornecedorEvento());
});
function coletarFornecedoresEvento() {
    return [...document.querySelectorAll('#lista-fornecedores-evento .bloco-repetivel')].map(b => ({
        fornecedor_id: Number(b.querySelector('.fe-fornecedor').value) || null,
        servico_id: Number(b.querySelector('.fe-servico-id').value) || null,
        servico_prestado: b.querySelector('.fe-servico-prestado').value.trim(),
        valor_acordado: b.querySelector('.fe-valor').value || null,
        status: b.querySelector('.fe-status').value,
        observacoes: b.querySelector('.fe-observacoes').value.trim(),
    })).filter(f => f.fornecedor_id);
}

// ---------------- Carrega catálogos auxiliares ----------------
async function carregarCatalogosAuxiliares() {
    const [vendedores, fornecedores, servicos] = await Promise.all([
        Api.usuarios(),
        Api.listarFornecedores({ por_pagina: 100, ordenar_por: 'nome_fantasia', direcao: 'ASC' }),
        Api.servicos(),
    ]);
    document.getElementById('vendedor_id').innerHTML += vendedores.itens.map(u => `<option value="${u.id}">${u.nome} (${u.perfil})</option>`).join('');
    listaFornecedoresCatalogo = fornecedores.itens;
    listaServicosCatalogo = servicos.itens;
}

// ---------------- Preenchimento / envio ----------------
function preencherFormulario(ev) {
    mostrarClienteSelecionado({ id: ev.cliente_id, nome: ev.cliente_nome, whatsapp: ev.cliente_whatsapp, email: null });
    document.getElementById('nome_evento').value = ev.nome_evento || '';
    document.getElementById('tipo_evento').value = ev.tipo_evento || '';
    document.getElementById('vendedor_id').value = ev.vendedor_id || '';
    document.getElementById('status').value = ev.status || 'Orcamento';
    document.getElementById('data_evento').value = ev.data_evento || '';
    document.getElementById('hora_inicio').value = ev.hora_inicio || '';
    document.getElementById('hora_fim').value = ev.hora_fim || '';
    document.getElementById('local_evento').value = ev.local_evento || '';
    document.getElementById('qtd_convidados').value = ev.qtd_convidados || '';
    document.getElementById('cidade').value = ev.cidade || '';
    document.getElementById('estado').value = ev.estado || '';
    document.getElementById('valor_total').value = ev.valor_total || '';
    document.getElementById('valor_pago').value = ev.valor_pago || '';
    document.getElementById('descricao').value = ev.descricao || '';

    document.getElementById('lista-fornecedores-evento').innerHTML = '';
    (ev.fornecedores || []).forEach(f => {
        document.getElementById('lista-fornecedores-evento').appendChild(criarBlocoFornecedorEvento({
            fornecedor_id: f.fornecedor_id, servico_id: f.servico_id, servico_prestado: f.servico_prestado,
            valor_acordado: f.valor_acordado, status: f.status, observacoes: f.observacoes,
        }));
    });

    if (ev.historico && ev.historico.length) {
        document.getElementById('lista-historico').innerHTML = ev.historico.map(h => `
            <div style="display:flex; justify-content:space-between; padding:9px 0; border-bottom:1px solid var(--border); font-size:13px;">
                <div>
                    <strong>${rotularHistorico(h.tipo_alteracao)}</strong>
                    ${h.campo ? `<span style="color:var(--text-muted);"> — ${h.campo}: ${h.valor_anterior || '—'} → ${h.valor_novo || '—'}</span>` : ''}
                </div>
                <div style="color:var(--text-muted); text-align:right; white-space:nowrap;">${h.usuario_nome || 'Sistema'}<br>${formatarData(h.created_at)}</div>
            </div>`).join('');
    }
}

function rotularHistorico(tipo) {
    const mapa = { cadastro: 'Evento criado', atualizacao: 'Ficha atualizada', mudanca_status: 'Status alterado' };
    return mapa[tipo] || tipo;
}

function coletarPayload() {
    return {
        cliente_id: clienteSelecionadoId,
        vendedor_id: document.getElementById('vendedor_id').value || null,
        nome_evento: document.getElementById('nome_evento').value.trim(),
        tipo_evento: document.getElementById('tipo_evento').value.trim(),
        status: document.getElementById('status').value,
        data_evento: document.getElementById('data_evento').value,
        hora_inicio: document.getElementById('hora_inicio').value,
        hora_fim: document.getElementById('hora_fim').value,
        local_evento: document.getElementById('local_evento').value.trim(),
        qtd_convidados: document.getElementById('qtd_convidados').value || null,
        cidade: document.getElementById('cidade').value.trim(),
        estado: document.getElementById('estado').value,
        valor_total: document.getElementById('valor_total').value || null,
        valor_pago: document.getElementById('valor_pago').value || 0,
        descricao: document.getElementById('descricao').value.trim(),
        fornecedores: coletarFornecedoresEvento(),
    };
}

document.getElementById('form-evento').addEventListener('submit', (e) => e.preventDefault());

document.getElementById('btn-salvar').addEventListener('click', async () => {
    if (!clienteSelecionadoId) {
        toast('Selecione o cliente deste evento.', 'erro');
        document.querySelector('.tab[data-tab="basicos"]').click();
        return;
    }
    const payload = coletarPayload();
    if (!payload.nome_evento) {
        toast('Informe o nome do evento.', 'erro');
        document.querySelector('.tab[data-tab="basicos"]').click();
        return;
    }
    const btn = document.getElementById('btn-salvar');
    btn.disabled = true;
    btn.textContent = 'Salvando…';
    try {
        if (eventoId) {
            await Api.atualizarEvento(eventoId, payload);
            toast('Evento atualizado com sucesso.');
            carregarFicha(eventoId);
        } else {
            const resp = await Api.criarEvento(payload);
            toast('Evento cadastrado com sucesso.');
            window.location.href = `evento-form.html?id=${resp.id}`;
        }
    } catch (err) {
        toast(err.message, 'erro');
    } finally {
        btn.disabled = false;
        btn.textContent = 'Salvar evento';
    }
});

document.getElementById('btn-excluir').addEventListener('click', async () => {
    if (!confirm('Tem certeza que deseja excluir este evento? Essa ação não pode ser desfeita.')) return;
    try {
        await Api.excluirEvento(eventoId);
        toast('Evento excluído.');
        window.location.href = 'eventos.html';
    } catch (err) { toast(err.message, 'erro'); }
});

async function carregarFicha(id) {
    try {
        const resp = await Api.obterEvento(id);
        preencherFormulario(resp.evento);
        document.getElementById('titulo-form').textContent = resp.evento.nome_evento;
        document.getElementById('titulo-pagina').textContent = `${resp.evento.nome_evento} — Proventus`;
        document.getElementById('btn-excluir').style.display = 'inline-flex';
    } catch (err) { toast(err.message, 'erro'); }
}

async function preSelecionarClienteDaUrl() {
    if (!clienteSelecionadoId) return;
    try {
        const resp = await Api.obterCliente(clienteSelecionadoId);
        mostrarClienteSelecionado(resp.cliente);
    } catch (err) { /* segue sem pré-seleção se falhar */ }
}

(async function iniciar() {
    await carregarCatalogosAuxiliares();
    if (eventoId) {
        await carregarFicha(eventoId);
    } else {
        await preSelecionarClienteDaUrl();
    }
})();
