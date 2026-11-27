<?php
require_once __DIR__ . '/../evento_helpers.php';

$usuario = exigir_autenticacao();
$pdo = db();

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    json_error('Informe um ID de evento válido (?id=).', 422);
}

// ============================================================
// GET - Ficha completa (cliente, vendedor, fornecedores vinculados, histórico)
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $evento = montar_ficha_completa_evento($pdo, $id);
    if (!$evento) json_error('Evento não encontrado.', 404);
    json_ok(['evento' => $evento]);
}

// ============================================================
// PUT - Atualização (dados do evento + fornecedores vinculados)
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'PUT') {
    if (!in_array($usuario['perfil'], ['Administrador', 'Gerente', 'Comercial'], true)) {
        json_error('Sem permissão para editar eventos.', 403);
    }

    $stmt = $pdo->prepare('SELECT * FROM eventos WHERE id = ?');
    $stmt->execute([$id]);
    $atual = $stmt->fetch();
    if (!$atual) json_error('Evento não encontrado.', 404);

    $d = body();
    $nomeEvento = trim($d['nome_evento'] ?? $atual['nome_evento']);
    if ($nomeEvento === '') json_error('O campo "nome_evento" é obrigatório.', 422);

    $statusPermitidos = ['Orcamento', 'Confirmado', 'Em andamento', 'Concluido', 'Cancelado'];
    $status = in_array($d['status'] ?? '', $statusPermitidos, true) ? $d['status'] : $atual['status'];

    try {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare(
            'UPDATE eventos SET vendedor_id=?, nome_evento=?, tipo_evento=?, descricao=?, data_evento=?,
                hora_inicio=?, hora_fim=?, local_evento=?, cidade=?, estado=?, qtd_convidados=?, status=?,
                valor_total=?, valor_pago=?, observacoes=? WHERE id=?'
        );
        $stmt->execute([
            array_key_exists('vendedor_id', $d) ? (!empty($d['vendedor_id']) ? (int)$d['vendedor_id'] : null) : $atual['vendedor_id'],
            $nomeEvento,
            $d['tipo_evento'] ?? $atual['tipo_evento'],
            $d['descricao'] ?? $atual['descricao'],
            $d['data_evento'] ?? $atual['data_evento'] ?: null,
            $d['hora_inicio'] ?? $atual['hora_inicio'] ?: null,
            $d['hora_fim'] ?? $atual['hora_fim'] ?: null,
            $d['local_evento'] ?? $atual['local_evento'],
            $d['cidade'] ?? $atual['cidade'],
            $d['estado'] ?? $atual['estado'],
            $d['qtd_convidados'] ?? $atual['qtd_convidados'] ?: null,
            $status,
            $d['valor_total'] ?? $atual['valor_total'] ?: null,
            array_key_exists('valor_pago', $d) ? ($d['valor_pago'] ?: 0) : $atual['valor_pago'],
            $d['observacoes'] ?? $atual['observacoes'],
            $id,
        ]);

        if ($status !== $atual['status']) {
            registrar_historico_evento($id, 'mudanca_status', $usuario['id'], 'status', $atual['status'], $status);
        }
        if (array_key_exists('fornecedores', $d)) {
            salvar_fornecedores_evento($pdo, $id, $d['fornecedores']);
        }

        registrar_historico_evento($id, 'atualizacao', $usuario['id']);
        registrar_auditoria($usuario['id'], 'editar_evento', 'evento', $id);

        $pdo->commit();
        json_ok(['mensagem' => 'Evento atualizado com sucesso.']);
    } catch (Throwable $e) {
        $pdo->rollBack();
        json_error('Erro ao atualizar evento: ' . $e->getMessage(), 500);
    }
}

// ============================================================
// DELETE - somente Administrador e Gerente
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
    if (!in_array($usuario['perfil'], ['Administrador', 'Gerente'], true)) {
        json_error('Sem permissão para excluir eventos.', 403);
    }
    $stmt = $pdo->prepare('SELECT id, nome_evento FROM eventos WHERE id = ?');
    $stmt->execute([$id]);
    $existe = $stmt->fetch();
    if (!$existe) json_error('Evento não encontrado.', 404);

    registrar_auditoria($usuario['id'], 'excluir_evento:' . $existe['nome_evento'], 'evento', $id);
    $pdo->prepare('DELETE FROM eventos WHERE id = ?')->execute([$id]);
    json_ok(['mensagem' => 'Evento excluído com sucesso.']);
}

json_error('Método não permitido.', 405);
