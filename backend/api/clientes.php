<?php
require_once __DIR__ . '/../cliente_helpers.php';

$usuario = exigir_autenticacao();
$pdo = db();

// ============================================================
// GET - Listagem com busca e filtros
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $pagina = max(1, (int)($_GET['pagina'] ?? 1));
    $porPagina = min(100, max(1, (int)($_GET['por_pagina'] ?? 20)));
    $offset = ($pagina - 1) * $porPagina;

    $where = [];
    $params = [];

    if (!empty($_GET['q'])) {
        $q = trim($_GET['q']);
        $termoBool = termo_busca_booleano($q);
        $matchSql = $termoBool !== null ? 'MATCH(c.nome, c.nome_fantasia, c.observacoes) AGAINST (? IN BOOLEAN MODE) OR ' : '';
        $where[] = '(' . $matchSql . 'c.nome LIKE ? OR c.cpf_cnpj LIKE ? OR c.email LIKE ? OR c.telefone LIKE ? OR c.whatsapp LIKE ?)';
        $like = "%$q%";
        if ($termoBool !== null) $params[] = $termoBool;
        array_push($params, $like, $like, $like, $like, $like);
    }
    if (!empty($_GET['status'])) {
        $where[] = 'c.status = ?';
        $params[] = $_GET['status'];
    }
    if (!empty($_GET['tipo_pessoa'])) {
        $where[] = 'c.tipo_pessoa = ?';
        $params[] = $_GET['tipo_pessoa'];
    }

    $whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

    $stmtCount = $pdo->prepare("SELECT COUNT(*) AS total FROM clientes c $whereSql");
    $stmtCount->execute($params);
    $total = (int)$stmtCount->fetch()['total'];

    $sql = "SELECT c.id, c.nome, c.nome_fantasia, c.tipo_pessoa, c.status, c.email, c.telefone, c.whatsapp, c.created_at,
                   (SELECT COUNT(*) FROM eventos e WHERE e.cliente_id = c.id) AS qtd_eventos
            FROM clientes c
            $whereSql
            ORDER BY c.created_at DESC
            LIMIT $porPagina OFFSET $offset";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    json_ok([
        'itens' => $stmt->fetchAll(),
        'paginacao' => [
            'pagina' => $pagina, 'por_pagina' => $porPagina, 'total' => $total,
            'total_paginas' => (int)ceil($total / $porPagina),
        ],
    ]);
}

// ============================================================
// POST - Criação de cliente
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!in_array($usuario['perfil'], ['Administrador', 'Gerente', 'Comercial'], true)) {
        json_error('Sem permissão para cadastrar clientes.', 403);
    }

    $d = body();
    $nome = trim($d['nome'] ?? '');
    if ($nome === '') {
        json_error('O campo "nome" é obrigatório.', 422);
    }

    $tipoPessoa = in_array($d['tipo_pessoa'] ?? '', ['Fisica', 'Juridica'], true) ? $d['tipo_pessoa'] : 'Fisica';
    $statusPermitidos = ['Lead', 'Prospect', 'Ativo', 'Inativo'];
    $status = in_array($d['status'] ?? '', $statusPermitidos, true) ? $d['status'] : 'Lead';

    try {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare(
            'INSERT INTO clientes (tipo_pessoa, nome, nome_fantasia, cpf_cnpj, rg_ie, email, telefone, whatsapp,
                                    data_nascimento, origem, status, observacoes, criado_por)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $tipoPessoa, $nome, $d['nome_fantasia'] ?? null, $d['cpf_cnpj'] ?? null, $d['rg_ie'] ?? null,
            $d['email'] ?? null, $d['telefone'] ?? null, $d['whatsapp'] ?? null,
            $d['data_nascimento'] ?: null, $d['origem'] ?? null, $status, $d['observacoes'] ?? null, $usuario['id'],
        ]);
        $clienteId = (int)$pdo->lastInsertId();

        salvar_endereco_cliente($pdo, $clienteId, $d['endereco'] ?? null);
        salvar_contatos_cliente($pdo, $clienteId, $d['contatos'] ?? []);

        registrar_historico_cliente($clienteId, 'cadastro', $usuario['id']);
        registrar_auditoria($usuario['id'], 'criar_cliente', 'cliente', $clienteId);

        $pdo->commit();
        json_ok(['id' => $clienteId, 'mensagem' => 'Cliente cadastrado com sucesso.'], 201);
    } catch (Throwable $e) {
        $pdo->rollBack();
        json_error('Erro ao cadastrar cliente: ' . $e->getMessage(), 500);
    }
}

json_error('Método não permitido.', 405);
