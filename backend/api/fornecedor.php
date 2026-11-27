<?php
require_once __DIR__ . '/../fornecedor_helpers.php';

$usuario = exigir_autenticacao();
$pdo = db();

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    json_error('Informe um ID de fornecedor válido (?id=).', 422);
}

// ============================================================
// GET - Ficha completa do fornecedor
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $fornecedor = montar_ficha_completa($pdo, $id);
    if (!$fornecedor) {
        json_error('Fornecedor não encontrado.', 404);
    }
    json_ok(['fornecedor' => $fornecedor]);
}

// ============================================================
// PUT - Atualização da ficha completa (com registro de histórico nos campos-chave)
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'PUT') {
    if (!in_array($usuario['perfil'], ['Administrador', 'Gerente', 'Comercial', 'Operacional'], true)) {
        json_error('Sem permissão para editar fornecedores.', 403);
    }

    $stmt = $pdo->prepare('SELECT * FROM fornecedores WHERE id = ?');
    $stmt->execute([$id]);
    $atual = $stmt->fetch();
    if (!$atual) {
        json_error('Fornecedor não encontrado.', 404);
    }

    $d = body();
    $nomeFantasia = trim($d['nome_fantasia'] ?? $atual['nome_fantasia']);
    if ($nomeFantasia === '') {
        json_error('O campo "nome_fantasia" é obrigatório.', 422);
    }

    $statusPermitidos = ['Ativo', 'Inativo', 'Suspenso', 'Em negociacao', 'Parceiro Oficial', 'Fornecedor Premium'];
    $status = in_array($d['status'] ?? '', $statusPermitidos, true) ? $d['status'] : $atual['status'];

    $formaCobrancaPermitida = ['Hora', 'Diaria', 'Evento', 'Mensal', 'Outro'];
    $formaCobranca = in_array($d['forma_cobranca'] ?? '', $formaCobrancaPermitida, true)
        ? $d['forma_cobranca'] : $atual['forma_cobranca'];

    try {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare(
            'UPDATE fornecedores SET
                nome_fantasia = ?, razao_social = ?, cpf_cnpj = ?, inscricao_estadual = ?, inscricao_municipal = ?,
                status = ?, favorito = ?, tempo_mercado = ?, qtd_funcionarios = ?, capacidade_atendimento = ?,
                area_atuacao = ?, regiao_atendida = ?, raio_atendimento_km = ?, valor_minimo = ?, valor_medio = ?,
                valor_maximo = ?, forma_cobranca = ?, observacoes = ?
             WHERE id = ?'
        );
        $stmt->execute([
            $nomeFantasia,
            $d['razao_social'] ?? $atual['razao_social'],
            $d['cpf_cnpj'] ?? $atual['cpf_cnpj'],
            $d['inscricao_estadual'] ?? $atual['inscricao_estadual'],
            $d['inscricao_municipal'] ?? $atual['inscricao_municipal'],
            $status,
            array_key_exists('favorito', $d) ? (!empty($d['favorito']) ? 1 : 0) : $atual['favorito'],
            $d['tempo_mercado'] ?? $atual['tempo_mercado'],
            $d['qtd_funcionarios'] ?? $atual['qtd_funcionarios'],
            $d['capacidade_atendimento'] ?? $atual['capacidade_atendimento'],
            $d['area_atuacao'] ?? $atual['area_atuacao'],
            $d['regiao_atendida'] ?? $atual['regiao_atendida'],
            $d['raio_atendimento_km'] ?? $atual['raio_atendimento_km'],
            $d['valor_minimo'] ?? $atual['valor_minimo'],
            $d['valor_medio'] ?? $atual['valor_medio'],
            $d['valor_maximo'] ?? $atual['valor_maximo'],
            $formaCobranca,
            $d['observacoes'] ?? $atual['observacoes'],
            $id,
        ]);

        // Registra no histórico as mudanças de status (evento relevante do briefing)
        if ($status !== $atual['status']) {
            registrar_historico_fornecedor($id, 'mudanca_status', $usuario['id'], 'status', $atual['status'], $status);
        }

        if (array_key_exists('endereco', $d)) salvar_endereco($pdo, $id, $d['endereco']);
        if (array_key_exists('contatos', $d)) salvar_contatos($pdo, $id, $d['contatos']);
        if (array_key_exists('redes_sociais', $d)) salvar_redes_sociais($pdo, $id, $d['redes_sociais']);
        if (array_key_exists('categorias', $d)) salvar_relacao_n_n($pdo, $id, 'fornecedor_categorias', 'categoria_id', $d['categorias']);
        if (array_key_exists('servicos', $d)) salvar_relacao_n_n($pdo, $id, 'fornecedor_servicos', 'servico_id', $d['servicos']);
        if (array_key_exists('tags', $d)) salvar_relacao_n_n($pdo, $id, 'fornecedor_tags', 'tag_id', $d['tags']);

        registrar_historico_fornecedor($id, 'atualizacao', $usuario['id']);
        registrar_auditoria($usuario['id'], 'editar_fornecedor', 'fornecedor', $id);

        $pdo->commit();
        json_ok(['mensagem' => 'Fornecedor atualizado com sucesso.']);
    } catch (Throwable $e) {
        $pdo->rollBack();
        json_error('Erro ao atualizar fornecedor: ' . $e->getMessage(), 500);
    }
}

// ============================================================
// DELETE - Exclusão do fornecedor (somente Administrador)
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
    if ($usuario['perfil'] !== 'Administrador') {
        json_error('Somente administradores podem excluir fornecedores.', 403);
    }
    $stmt = $pdo->prepare('SELECT id, nome_fantasia FROM fornecedores WHERE id = ?');
    $stmt->execute([$id]);
    $existe = $stmt->fetch();
    if (!$existe) {
        json_error('Fornecedor não encontrado.', 404);
    }

    registrar_auditoria($usuario['id'], 'excluir_fornecedor:' . $existe['nome_fantasia'], 'fornecedor', $id);
    $pdo->prepare('DELETE FROM fornecedores WHERE id = ?')->execute([$id]);
    json_ok(['mensagem' => 'Fornecedor excluído com sucesso.']);
}

// ============================================================
// PATCH /?id=X&acao=favoritar - atalho para marcar/desmarcar favorito
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'PATCH' && ($_GET['acao'] ?? '') === 'favoritar') {
    $d = body();
    $favorito = !empty($d['favorito']) ? 1 : 0;
    $pdo->prepare('UPDATE fornecedores SET favorito = ? WHERE id = ?')->execute([$favorito, $id]);
    json_ok(['id' => $id, 'favorito' => (bool)$favorito]);
}

json_error('Método não permitido.', 405);
