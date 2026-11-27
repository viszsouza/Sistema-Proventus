<?php
require_once __DIR__ . '/../cliente_helpers.php';

$usuario = exigir_autenticacao();
$pdo = db();

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    json_error('Informe um ID de cliente válido (?id=).', 422);
}

// ============================================================
// GET - Ficha completa (endereço, contatos, eventos/serviços, histórico)
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $cliente = montar_ficha_completa_cliente($pdo, $id);
    if (!$cliente) json_error('Cliente não encontrado.', 404);
    json_ok(['cliente' => $cliente]);
}

// ============================================================
// PUT - Atualização
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'PUT') {
    if (!in_array($usuario['perfil'], ['Administrador', 'Gerente', 'Comercial'], true)) {
        json_error('Sem permissão para editar clientes.', 403);
    }

    $stmt = $pdo->prepare('SELECT * FROM clientes WHERE id = ?');
    $stmt->execute([$id]);
    $atual = $stmt->fetch();
    if (!$atual) json_error('Cliente não encontrado.', 404);

    $d = body();
    $nome = trim($d['nome'] ?? $atual['nome']);
    if ($nome === '') json_error('O campo "nome" é obrigatório.', 422);

    $tipoPessoa = in_array($d['tipo_pessoa'] ?? '', ['Fisica', 'Juridica'], true) ? $d['tipo_pessoa'] : $atual['tipo_pessoa'];
    $statusPermitidos = ['Lead', 'Prospect', 'Ativo', 'Inativo'];
    $status = in_array($d['status'] ?? '', $statusPermitidos, true) ? $d['status'] : $atual['status'];

    try {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare(
            'UPDATE clientes SET tipo_pessoa=?, nome=?, nome_fantasia=?, cpf_cnpj=?, rg_ie=?, email=?, telefone=?,
                whatsapp=?, data_nascimento=?, origem=?, status=?, observacoes=? WHERE id=?'
        );
        $stmt->execute([
            $tipoPessoa, $nome,
            $d['nome_fantasia'] ?? $atual['nome_fantasia'],
            $d['cpf_cnpj'] ?? $atual['cpf_cnpj'],
            $d['rg_ie'] ?? $atual['rg_ie'],
            $d['email'] ?? $atual['email'],
            $d['telefone'] ?? $atual['telefone'],
            $d['whatsapp'] ?? $atual['whatsapp'],
            $d['data_nascimento'] ?? $atual['data_nascimento'] ?: null,
            $d['origem'] ?? $atual['origem'],
            $status,
            $d['observacoes'] ?? $atual['observacoes'],
            $id,
        ]);

        if ($status !== $atual['status']) {
            registrar_historico_cliente($id, 'mudanca_status', $usuario['id'], 'status', $atual['status'], $status);
        }
        if (array_key_exists('endereco', $d)) salvar_endereco_cliente($pdo, $id, $d['endereco']);
        if (array_key_exists('contatos', $d)) salvar_contatos_cliente($pdo, $id, $d['contatos']);

        registrar_historico_cliente($id, 'atualizacao', $usuario['id']);
        registrar_auditoria($usuario['id'], 'editar_cliente', 'cliente', $id);

        $pdo->commit();
        json_ok(['mensagem' => 'Cliente atualizado com sucesso.']);
    } catch (Throwable $e) {
        $pdo->rollBack();
        json_error('Erro ao atualizar cliente: ' . $e->getMessage(), 500);
    }
}

// ============================================================
// DELETE - somente Administrador
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
    if ($usuario['perfil'] !== 'Administrador') {
        json_error('Somente administradores podem excluir clientes.', 403);
    }
    $stmt = $pdo->prepare('SELECT id, nome FROM clientes WHERE id = ?');
    $stmt->execute([$id]);
    $existe = $stmt->fetch();
    if (!$existe) json_error('Cliente não encontrado.', 404);

    registrar_auditoria($usuario['id'], 'excluir_cliente:' . $existe['nome'], 'cliente', $id);
    $pdo->prepare('DELETE FROM clientes WHERE id = ?')->execute([$id]);
    json_ok(['mensagem' => 'Cliente excluído com sucesso.']);
}

json_error('Método não permitido.', 405);
