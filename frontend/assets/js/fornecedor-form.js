Auth.exigirLogin();
renderizarLayout('fornecedores');

const params = new URLSearchParams(window.location.search);
const fornecedorId = params.get('id');
let catalogos = { categorias: [], servicos: [], tags: [], criterios: [] };
let selecionados = { categorias: new Set(), servicos: new Set(), tags: new Set() };

// ---------------- Abas ----------------
document.querySelectorAll('.tab').forEach(tab => {
    tab.addEventListener('click', () => {
        document.querySelectorAll('.tab').forEach(t => t.classList.remove('ativa'));
        document.querySelectorAll('.painel-tab').forEach(p => p.classList.remove('ativa'));
        tab.classList.add('ativa');
        document.querySelector(`.painel-tab[data-painel="${tab.dataset.tab}"]`).classList.add('ativa');
    });
});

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
            <div class="campo"><label>Departamento</label><input type="text" class="ct-departamento" value="${c.departamento || ''}"></div>
            <div class="campo"><label>Celular</label><input type="text" class="ct-celular" value="${c.celular || ''}"></div>
            <div class="campo"><label>WhatsApp</label><input type="text" class="ct-whatsapp" value="${c.whatsapp || ''}"></div>
        </div>
        <div class="linha-form col-2">
            <div class="campo"><label>Telefone fixo</label><input type="text" class="ct-telefone" value="${c.telefone || ''}"></div>
            <div class="campo"><label>E-mail</label><input type="email" class="ct-email" value="${c.email || ''}"></div>
        </div>
        <div class="campo"><label>Observações</label><input type="text" class="ct-observacoes" value="${c.observacoes || ''}"></div>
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
        departamento: b.querySelector('.ct-departamento').value.trim(),
        celular: b.querySelector('.ct-celular').value.trim(),
        whatsapp: b.querySelector('.ct-whatsapp').value.trim(),
        telefone: b.querySelector('.ct-telefone').value.trim(),
        email: b.querySelector('.ct-email').value.trim(),
        observacoes: b.querySelector('.ct-observacoes').value.trim(),
    })).filter(c => c.nome);
}

// ---------------- Blocos repetíveis: redes sociais ----------------
const TIPOS_REDE = ['Instagram', 'Facebook', 'TikTok', 'LinkedIn', 'YouTube', 'Site', 'Portfolio', 'Google Maps'];
function criarBlocoRede(r = {}) {
    const div = document.createElement('div');
    div.className = 'bloco-repetivel';
    div.innerHTML = `
        <button type="button" class="remover">✕</button>
        <div class="linha-form col-2">
            <div class="campo">
                <label>Tipo</label>
                <select class="rd-tipo">${TIPOS_REDE.map(t => `<option value="${t}" ${t === r.tipo ? 'selected' : ''}>${t === 'Portfolio' ? 'Portfólio' : t}</option>`).join('')}</select>
            </div>
            <div class="campo"><label>URL</label><input type="url" class="rd-url" value="${r.url || ''}" placeholder="https://…"></div>
        </div>
    `;
    div.querySelector('.remover').addEventListener('click', () => div.remove());
    return div;
}
document.getElementById('add-rede').addEventListener('click', () => {
    document.getElementById('lista-redes').appendChild(criarBlocoRede());
});
function coletarRedes() {
    return [...document.querySelectorAll('#lista-redes .bloco-repetivel')].map(b => ({
        tipo: b.querySelector('.rd-tipo').value,
        url: b.querySelector('.rd-url').value.trim(),
    })).filter(r => r.url);
}

// ---------------- Chips de categorias / serviços / tags ----------------
function renderizarChips(tipo, alvoId) {
    const alvo = document.getElementById(alvoId);
    alvo.innerHTML = catalogos[tipo].map(item => `
        <div class="chip selecionavel ${selecionados[tipo].has(item.id) ? 'selecionado' : ''}" data-id="${item.id}">${item.nome}</div>
    `).join('');
    alvo.querySelectorAll('.chip').forEach(chip => {
        chip.addEventListener('click', () => {
            const id = Number(chip.dataset.id);
            if (selecionados[tipo].has(id)) selecionados[tipo].delete(id);
            else selecionados[tipo].add(id);
            chip.classList.toggle('selecionado');
        });
    });
}

async function carregarCatalogos() {
    const [cats, servs, tags, criterios] = await Promise.all([
        Api.categorias(), Api.servicos(), Api.tags(), Api.criterios(),
    ]);
    catalogos.categorias = cats.itens;
    catalogos.servicos = servs.itens;
    catalogos.tags = tags.itens;
    catalogos.criterios = criterios.itens;
    renderizarChips('categorias', 'chips-categorias');
    renderizarChips('servicos', 'chips-servicos');
    renderizarChips('tags', 'chips-tags');

    document.getElementById('lista-criterios').innerHTML = catalogos.criterios.map(c => `
        <div style="display:flex; align-items:center; justify-content:space-between; padding:8px 0; border-bottom:1px solid var(--border);">
            <span style="font-size:13.5px;">${c.nome}</span>
            <div class="estrelas" data-criterio="${c.id}">
                ${[1,2,3,4,5].map(n => `<span class="estrela clicavel" data-valor="${n}">★</span>`).join('')}
            </div>
        </div>
    `).join('');
    document.querySelectorAll('#lista-criterios .estrelas').forEach(grupo => {
        grupo.addEventListener('click', (e) => {
            if (!e.target.classList.contains('estrela')) return;
            const valor = Number(e.target.dataset.valor);
            grupo.dataset.notaAtual = valor;
            [...grupo.children].forEach((el, i) => el.classList.toggle('marcada', i < valor));
        });
    });
}

async function adicionarAoCatalogo(tipo, inputId, criarFn, alvoId) {
    const input = document.getElementById(inputId);
    const nome = input.value.trim();
    if (!nome) return;
    try {
        const novo = await criarFn(nome);
        catalogos[tipo].push({ id: novo.id, nome: novo.nome });
        selecionados[tipo].add(novo.id);
        renderizarChips(tipo, alvoId);
        input.value = '';
        toast(`"${nome}" adicionado ao catálogo.`);
    } catch (err) { toast(err.message, 'erro'); }
}
document.getElementById('add-categoria').addEventListener('click', () => adicionarAoCatalogo('categorias', 'nova-categoria', Api.criarCategoria, 'chips-categorias'));
document.getElementById('add-servico').addEventListener('click', () => adicionarAoCatalogo('servicos', 'novo-servico', Api.criarServico, 'chips-servicos'));
document.getElementById('add-tag').addEventListener('click', () => adicionarAoCatalogo('tags', 'nova-tag', Api.criarTag, 'chips-tags'));

// ---------------- Avaliação ----------------
document.getElementById('btn-avaliar').addEventListener('click', async () => {
    const notas = {};
    document.querySelectorAll('#lista-criterios .estrelas').forEach(grupo => {
        if (grupo.dataset.notaAtual) notas[grupo.dataset.criterio] = Number(grupo.dataset.notaAtual);
    });
    if (!Object.keys(notas).length) { toast('Marque ao menos uma nota antes de salvar.', 'erro'); return; }
    try {
        await Api.avaliar(fornecedorId, notas);
        toast('Avaliação registrada com sucesso.');
        carregarFicha(fornecedorId);
    } catch (err) { toast(err.message, 'erro'); }
});

// ---------------- Preenchimento / envio do formulário ----------------
function preencherFormulario(f) {
    document.getElementById('nome_fantasia').value = f.nome_fantasia || '';
    document.getElementById('razao_social').value = f.razao_social || '';
    document.getElementById('cpf_cnpj').value = f.cpf_cnpj || '';
    document.getElementById('inscricao_estadual').value = f.inscricao_estadual || '';
    document.getElementById('inscricao_municipal').value = f.inscricao_municipal || '';
    document.getElementById('status').value = f.status || 'Em negociacao';
    document.getElementById('favorito').checked = !!Number(f.favorito);
    document.getElementById('observacoes').value = f.observacoes || '';

    const e = f.endereco || {};
    document.getElementById('cep').value = e.cep || '';
    document.getElementById('rua').value = e.rua || '';
    document.getElementById('numero').value = e.numero || '';
    document.getElementById('complemento').value = e.complemento || '';
    document.getElementById('bairro').value = e.bairro || '';
    document.getElementById('cidade').value = e.cidade || '';
    document.getElementById('estado').value = e.estado || '';
    document.getElementById('pais').value = e.pais || 'Brasil';

    document.getElementById('tempo_mercado').value = f.tempo_mercado || '';
    document.getElementById('qtd_funcionarios').value = f.qtd_funcionarios || '';
    document.getElementById('capacidade_atendimento').value = f.capacidade_atendimento || '';
    document.getElementById('area_atuacao').value = f.area_atuacao || '';
    document.getElementById('regiao_atendida').value = f.regiao_atendida || '';
    document.getElementById('raio_atendimento_km').value = f.raio_atendimento_km || '';
    document.getElementById('valor_minimo').value = f.valor_minimo || '';
    document.getElementById('valor_medio').value = f.valor_medio || '';
    document.getElementById('valor_maximo').value = f.valor_maximo || '';
    document.getElementById('forma_cobranca').value = f.forma_cobranca || '';

    document.getElementById('lista-contatos').innerHTML = '';
    (f.contatos || []).forEach(c => document.getElementById('lista-contatos').appendChild(criarBlocoContato(c)));

    document.getElementById('lista-redes').innerHTML = '';
    (f.redes_sociais || []).forEach(r => document.getElementById('lista-redes').appendChild(criarBlocoRede(r)));

    selecionados.categorias = new Set((f.categorias || []).map(c => c.id));
    selecionados.servicos = new Set((f.servicos || []).map(s => s.id));
    selecionados.tags = new Set((f.tags || []).map(t => t.id));
    renderizarChips('categorias', 'chips-categorias');
    renderizarChips('servicos', 'chips-servicos');
    renderizarChips('tags', 'chips-tags');

    // Médias por critério
    if (f.avaliacoes_por_criterio && f.avaliacoes_por_criterio.length) {
        document.getElementById('card-media-criterios').style.display = 'block';
        document.getElementById('lista-medias').innerHTML = f.avaliacoes_por_criterio.map(a => `
            <div style="display:flex; justify-content:space-between; padding:7px 0; border-bottom:1px solid var(--border); font-size:13px;">
                <span>${a.criterio}</span>
                <span class="mono" style="color:var(--accent); font-weight:600;">★ ${a.media} <span style="color:var(--text-muted); font-weight:400;">(${a.qtd})</span></span>
            </div>`).join('');
    }

    // Histórico
    if (f.historico && f.historico.length) {
        document.getElementById('lista-historico').innerHTML = f.historico.map(h => `
            <div style="display:flex; justify-content:space-between; padding:9px 0; border-bottom:1px solid var(--border); font-size:13px;">
                <div>
                    <strong>${rotularHistorico(h.tipo_alteracao)}</strong>
                    ${h.campo ? `<span style="color:var(--text-muted);"> — ${h.campo}: ${h.valor_anterior || '—'} → ${h.valor_novo || '—'}</span>` : ''}
                </div>
                <div style="color:var(--text-muted); text-align:right; white-space:nowrap;">${h.usuario_nome || 'Sistema'}<br>${formatarData(h.created_at)}</div>
            </div>`).join('');
    }

    // Eventos vinculados
    if (f.eventos_vinculados && f.eventos_vinculados.length) {
        document.getElementById('lista-eventos-fornecedor').innerHTML = f.eventos_vinculados.map(ev => `
            <a href="evento-form.html?id=${ev.id}" class="card" style="display:block; margin-bottom:10px; text-decoration:none; color:var(--text);">
                <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:12px;">
                    <div>
                        <div style="font-weight:700; font-size:14px;">${ev.nome_evento}</div>
                        <div style="color:var(--text-muted); font-size:12px; margin-top:2px;">Cliente: ${ev.cliente_nome} ${ev.data_evento ? '· ' + formatarData(ev.data_evento) : ''}</div>
                        <div style="color:var(--text-muted); font-size:12.5px; margin-top:6px;">${ev.servico_prestado || 'Serviço não detalhado'}</div>
                    </div>
                    <span class="badge ${BADGE_EVENTO[ev.status_vinculo] || ''}">${ev.status_vinculo}</span>
                </div>
            </a>`).join('');
    }
}

function rotularHistorico(tipo) {
    const mapa = { cadastro: 'Cadastro criado', atualizacao: 'Ficha atualizada', mudanca_status: 'Status alterado', avaliacao: 'Avaliação registrada' };
    return mapa[tipo] || tipo;
}

function coletarPayload() {
    return {
        nome_fantasia: document.getElementById('nome_fantasia').value.trim(),
        razao_social: document.getElementById('razao_social').value.trim(),
        cpf_cnpj: document.getElementById('cpf_cnpj').value.trim(),
        inscricao_estadual: document.getElementById('inscricao_estadual').value.trim(),
        inscricao_municipal: document.getElementById('inscricao_municipal').value.trim(),
        status: document.getElementById('status').value,
        favorito: document.getElementById('favorito').checked,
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
        tempo_mercado: document.getElementById('tempo_mercado').value.trim(),
        qtd_funcionarios: document.getElementById('qtd_funcionarios').value || null,
        capacidade_atendimento: document.getElementById('capacidade_atendimento').value.trim(),
        area_atuacao: document.getElementById('area_atuacao').value.trim(),
        regiao_atendida: document.getElementById('regiao_atendida').value.trim(),
        raio_atendimento_km: document.getElementById('raio_atendimento_km').value || null,
        valor_minimo: document.getElementById('valor_minimo').value || null,
        valor_medio: document.getElementById('valor_medio').value || null,
        valor_maximo: document.getElementById('valor_maximo').value || null,
        forma_cobranca: document.getElementById('forma_cobranca').value,
        contatos: coletarContatos(),
        redes_sociais: coletarRedes(),
        categorias: [...selecionados.categorias],
        servicos: [...selecionados.servicos],
        tags: [...selecionados.tags],
    };
}

document.getElementById('form-fornecedor').addEventListener('submit', (e) => e.preventDefault());

document.getElementById('btn-salvar').addEventListener('click', async () => {
    const payload = coletarPayload();
    if (!payload.nome_fantasia) {
        toast('Informe o nome fantasia do fornecedor.', 'erro');
        document.querySelector('.tab[data-tab="basicos"]').click();
        return;
    }
    const btn = document.getElementById('btn-salvar');
    btn.disabled = true;
    btn.textContent = 'Salvando…';
    try {
        if (fornecedorId) {
            await Api.atualizarFornecedor(fornecedorId, payload);
            toast('Fornecedor atualizado com sucesso.');
            carregarFicha(fornecedorId);
        } else {
            const resp = await Api.criarFornecedor(payload);
            toast('Fornecedor cadastrado com sucesso.');
            window.location.href = `fornecedor-form.html?id=${resp.id}`;
        }
    } catch (err) {
        toast(err.message, 'erro');
    } finally {
        btn.disabled = false;
        btn.textContent = 'Salvar fornecedor';
    }
});

document.getElementById('btn-excluir').addEventListener('click', async () => {
    if (!confirm('Tem certeza que deseja excluir este fornecedor? Essa ação não pode ser desfeita.')) return;
    try {
        await Api.excluirFornecedor(fornecedorId);
        toast('Fornecedor excluído.');
        window.location.href = 'fornecedores.html';
    } catch (err) { toast(err.message, 'erro'); }
});

async function carregarFicha(id) {
    try {
        const resp = await Api.obterFornecedor(id);
        preencherFormulario(resp.fornecedor);
        document.getElementById('titulo-form').textContent = resp.fornecedor.nome_fantasia;
        document.getElementById('titulo-pagina').textContent = `${resp.fornecedor.nome_fantasia} — Proventus`;
        document.getElementById('btn-excluir').style.display = 'inline-flex';
        document.getElementById('aviso-salvar-antes').style.display = 'none';
        document.getElementById('bloco-avaliacoes').style.display = 'block';
    } catch (err) { toast(err.message, 'erro'); }
}

(async function iniciar() {
    await carregarCatalogos();
    if (fornecedorId) {
        await carregarFicha(fornecedorId);
    } else {
        document.getElementById('lista-contatos').appendChild(criarBlocoContato());
    }
})();
