Auth.exigirLogin();
renderizarLayout('clientes');

const params = new URLSearchParams(window.location.search);
const clienteId = params.get('id');

// ---------------- Abas ----------------
document.querySelectorAll('.tab').forEach(tab => {
    tab.addEventListener('click', () => {
        document.querySelectorAll('.tab').forEach(t => t.classList.remove('ativa'));
        document.querySelectorAll('.painel-tab').forEach(p => p.classList.remove('ativa'));
        tab.classList.add('ativa');
        document.querySelector(`.painel-tab[data-painel="${tab.dataset.tab}"]`).classList.add('ativa');
    });
});

// ---------------- Alterna rótulos conforme tipo de pessoa ----------------
function aplicarTipoPessoa() {
    const pj = document.getElementById('tipo_pessoa').value === 'Juridica';
    document.getElementById('rotulo-nome').textContent = pj ? 'Razão social *' : 'Nome completo *';
    document.getElementById('campo-fantasia').style.display = pj ? 'block' : 'none';
    document.getElementById('rotulo-doc').textContent = pj ? 'CNPJ' : 'CPF';
    document.getElementById('rotulo-doc-secundario').textContent = pj ? 'Inscrição estadual' : 'RG';
}
document.getElementById('tipo_pessoa').addEventListener('change', aplicarTipoPessoa);

// ---------------- Blocos repetíveis: contatos ----------------
function criarBlocoContato(c = {}) {
    const div = document.createElement('div');
    div.className = 'bloco-repetivel';
    div.innerHTML = `
        <button type="button" class="remover">✕</button>
        <div class="linha-form col-2">
            <div class="campo"><label>Nome *</label><input type="text" class="ct-nome" value="${c.nome || ''}"></div>
            <div class="campo"><label>Cargo</label><input type="text" class="ct-cargo" value="${c.cargo || ''}"></div>
        </div>
        <div class="linha-form col-3">
            <div class="campo"><label>Celular</label><input type="text" class="ct-celular" value="${c.celular || ''}"></div>
            <div class="campo"><label>WhatsApp</label><input type="text" class="ct-whatsapp" value="${c.whatsapp || ''}"></div>
            <div class="campo"><label>E-mail</label><input type="email" class="ct-email" value="${c.email || ''}"></div>
        </div>
    `;
    div.querySelector('.remover').addEventListener('click', () => div.remove());
    return div;
}
document.getElementById('add-contato').addEventListener('click', () => {
    document.getElementById('lista-contatos').appendChild(criarBlocoContato());
});
function coletarContatos() {
    return [...document.querySelectorAll('#lista-contatos .bloco-repetivel')].map(b => ({
        nome: b.querySelector('.ct-nome').value.trim(),
        cargo: b.querySelector('.ct-cargo').value.trim(),
        celular: b.querySelector('.ct-celular').value.trim(),
        whatsapp: b.querySelector('.ct-whatsapp').value.trim(),
        email: b.querySelector('.ct-email').value.trim(),
    })).filter(c => c.nome);
}

// ---------------- Eventos vinculados ao cliente ----------------
function montarCardEvento(ev) {
    return `
    <a href="evento-form.html?id=${ev.id}" class="card" style="display:block; margin-bottom:12px; text-decoration:none; color:var(--text);">
        <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:12px;">
            <div>
                <div style="font-weight:700; font-size:15px;">${ev.nome_evento}</div>
                <div style="color:var(--text-muted); font-size:12.5px; margin-top:3px;">
                    ${ev.tipo_evento || 'Evento'} ${ev.data_evento ? '· ' + formatarData(ev.data_evento) : ''} · Vendedor: ${ev.vendedor_nome || 'não definido'}
                </div>
            </div>
            <span class="badge ${BADGE_EVENTO[ev.status] || ''}">${ev.status}</span>
        </div>
        <div style="display:flex; gap:20px; margin-top:12px; font-size:13px;">
            <div><span style="color:var(--text-muted);">Valor total:</span> <span class="mono">${formatarMoeda(ev.valor_total)}</span></div>
            <div><span style="color:var(--text-muted);">Fornecedores vinculados:</span> <span class="mono">${ev.qtd_fornecedores}</span></div>
        </div>
    </a>`;
}

// ---------------- Preenchimento / envio ----------------
function preencherFormulario(c) {
    document.getElementById('tipo_pessoa').value = c.tipo_pessoa || 'Fisica';
    aplicarTipoPessoa();
    document.getElementById('status').value = c.status || 'Lead';
    document.getElementById('nome').value = c.nome || '';
    document.getElementById('nome_fantasia').value = c.nome_fantasia || '';
    document.getElementById('cpf_cnpj').value = c.cpf_cnpj || '';
    document.getElementById('rg_ie').value = c.rg_ie || '';
    document.getElementById('data_nascimento').value = c.data_nascimento || '';
    document.getElementById('email').value = c.email || '';
    document.getElementById('telefone').value = c.telefone || '';
    document.getElementById('whatsapp').value = c.whatsapp || '';
    document.getElementById('origem').value = c.origem || '';
    document.getElementById('observacoes').value = c.observacoes || '';

    const e = c.endereco || {};
    document.getElementById('cep').value = e.cep || '';
    document.getElementById('rua').value = e.rua || '';
    document.getElementById('numero').value = e.numero || '';
    document.getElementById('complemento').value = e.complemento || '';
    document.getElementById('bairro').value = e.bairro || '';
    document.getElementById('cidade').value = e.cidade || '';
    document.getElementById('estado').value = e.estado || '';
    document.getElementById('pais').value = e.pais || 'Brasil';

    document.getElementById('lista-contatos').innerHTML = '';
    (c.contatos || []).forEach(ct => document.getElementById('lista-contatos').appendChild(criarBlocoContato(ct)));

    document.getElementById('aviso-salvar-antes-evento').style.display = 'none';
    document.getElementById('bloco-eventos').style.display = 'block';
    document.getElementById('link-novo-evento').href = `evento-form.html?cliente_id=${clienteId}`;
    document.getElementById('lista-eventos-cliente').innerHTML = (c.eventos || []).length
        ? c.eventos.map(montarCardEvento).join('')
        : '<div class="vazio card">Nenhum evento/serviço cadastrado para este cliente ainda.</div>';

    if (c.historico && c.historico.length) {
        document.getElementById('lista-historico').innerHTML = c.historico.map(h => `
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
    const mapa = { cadastro: 'Cadastro criado', atualizacao: 'Ficha atualizada', mudanca_status: 'Status alterado', novo_evento: 'Novo evento/serviço' };
    return mapa[tipo] || tipo;
}

function coletarPayload() {
    return {
        tipo_pessoa: document.getElementById('tipo_pessoa').value,
        status: document.getElementById('status').value,
        nome: document.getElementById('nome').value.trim(),
        nome_fantasia: document.getElementById('nome_fantasia').value.trim(),
        cpf_cnpj: document.getElementById('cpf_cnpj').value.trim(),
        rg_ie: document.getElementById('rg_ie').value.trim(),
        data_nascimento: document.getElementById('data_nascimento').value,
        email: document.getElementById('email').value.trim(),
        telefone: document.getElementById('telefone').value.trim(),
        whatsapp: document.getElementById('whatsapp').value.trim(),
        origem: document.getElementById('origem').value.trim(),
        observacoes: document.getElementById('observacoes').value.trim(),
        endereco: {
            cep: document.getElementById('cep').value.trim(),
            rua: document.getElementById('rua').value.trim(),
            numero: document.getElementById('numero').value.trim(),
            complemento: document.getElementById('complemento').value.trim(),
            bairro: document.getElementById('bairro').value.trim(),
            cidade: document.getElementById('cidade').value.trim(),
            estado: document.getElementById('estado').value,
            pais: document.getElementById('pais').value.trim() || 'Brasil',
        },
        contatos: coletarContatos(),
    };
}

document.getElementById('form-cliente').addEventListener('submit', (e) => e.preventDefault());

document.getElementById('btn-salvar').addEventListener('click', async () => {
    const payload = coletarPayload();
    if (!payload.nome) {
        toast('Informe o nome do cliente.', 'erro');
        document.querySelector('.tab[data-tab="basicos"]').click();
        return;
    }
    const btn = document.getElementById('btn-salvar');
    btn.disabled = true;
    btn.textContent = 'Salvando…';
    try {
        if (clienteId) {
            await Api.atualizarCliente(clienteId, payload);
            toast('Cliente atualizado com sucesso.');
            carregarFicha(clienteId);
        } else {
            const resp = await Api.criarCliente(payload);
            toast('Cliente cadastrado com sucesso.');
            window.location.href = `cliente-form.html?id=${resp.id}`;
        }
    } catch (err) {
        toast(err.message, 'erro');
    } finally {
        btn.disabled = false;
        btn.textContent = 'Salvar cliente';
    }
});

document.getElementById('btn-excluir').addEventListener('click', async () => {
    if (!confirm('Tem certeza que deseja excluir este cliente? Essa ação não pode ser desfeita.')) return;
    try {
        await Api.excluirCliente(clienteId);
        toast('Cliente excluído.');
        window.location.href = 'clientes.html';
    } catch (err) { toast(err.message, 'erro'); }
});

async function carregarFicha(id) {
    try {
        const resp = await Api.obterCliente(id);
        preencherFormulario(resp.cliente);
        document.getElementById('titulo-form').textContent = resp.cliente.nome;
        document.getElementById('titulo-pagina').textContent = `${resp.cliente.nome} — Proventus`;
        document.getElementById('btn-excluir').style.display = 'inline-flex';
    } catch (err) { toast(err.message, 'erro'); }
}

(function iniciar() {
    aplicarTipoPessoa();
    if (clienteId) {
        carregarFicha(clienteId);
    } else {
        document.getElementById('lista-contatos').appendChild(criarBlocoContato());
    }
})();
