<?php
require_once __DIR__ . '/../evento_helpers.php';

$usuario = exigir_autenticacao();
$pdo = db();

// ============================================================
// GET - Listagem de eventos (pipeline geral, ou filtrado por cliente)
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $pagina = max(1, (int)($_GET['pagina'] ?? 1));
    $porPagina = min(100, max(1, (int)($_GET['por_pagina'] ?? 20)));
    $offset = ($pagina - 1) * $porPagina;

    $where = [];
    $params = [];

    if (!empty($_GET['cliente_id'])) {
        $where[] = 'e.cliente_id = ?';
        $params[] = (int)$_GET['cliente_id'];
    }
    if (!empty($_GET['vendedor_id'])) {
        $where[] = 'e.vendedor_id = ?';
        $params[] = (int)$_GET['vendedor_id'];
    }
    if (!empty($_GET['status'])) {
        $where[] = 'e.status = ?';
        $params[] = str_replace('_', ' ', $_GET['status']);
    }
    if (!empty($_GET['fornecedor_id'])) {
        $where[] = 'EXISTS (SELECT 1 FROM evento_fornecedores ef WHERE ef.evento_id = e.id AND ef.fornecedor_id = ?)';
        $params[] = (int)$_GET['fornecedor_id'];
    }
    if (!empty($_GET['q'])) {
        $q = trim($_GET['q']);
        $termoBool = termo_busca_booleano($q);
        $matchSql = $termoBool !== null ? 'MATCH(e.nome_evento, e.descricao) AGAINST (? IN BOOLEAN MODE) OR ' : '';
        $where[] = '(' . $matchSql . 'e.nome_evento LIKE ?)';
        if ($termoBool !== null) $params[] = $termoBool;
        $params[] = "%$q%";
    }

    $whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

    $stmtCount = $pdo->prepare("SELECT COUNT(*) AS total FROM eventos e $whereSql");
    $stmtCount->execute($params);
    $total = (int)$stmtCount->fetch()['total'];

    $sql = "SELECT e.id, e.nome_evento, e.tipo_evento, e.data_evento, e.status, e.valor_total, e.valor_pago,
                   c.id AS cliente_id, c.nome AS cliente_nome, u.nome AS vendedor_nome,
                   (SELECT COUNT(*) FROM evento_fornecedores ef WHERE ef.evento_id = e.id) AS qtd_fornecedores
            FROM eventos e
            JOIN clientes c ON c.id = e.cliente_id
            LEFT JOIN usuarios u ON u.id = e.vendedor_id
            $whereSql
            ORDER BY e.data_evento DESC, e.created_at DESC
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
// POST - Criação de evento (com vendedor e fornecedores já vinculados, se enviados)
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!in_array($usuario['perfil'], ['Administrador', 'Gerente', 'Comercial'], true)) {
        json_error('Sem permissão para cadastrar eventos.', 403);
    }

    $d = body();
    $clienteId = (int)($d['cliente_id'] ?? 0);
    $nomeEvento = trim($d['nome_evento'] ?? '');
    if ($clienteId <= 0 || $nomeEvento === '') {
        json_error('Informe "cliente_id" e "nome_evento".', 422);
    }

    $stmt = $pdo->prepare('SELECT id FROM clientes WHERE id = ?');
    $stmt->execute([$clienteId]);
    if (!$stmt->fetch()) json_error('Cliente informado não existe.', 404);

    $statusPermitidos = ['Orcamento', 'Confirmado', 'Em andamento', 'Concluido', 'Cancelado'];
    $status = in_array($d['status'] ?? '', $statusPermitidos, true) ? $d['status'] : 'Orcamento';

    try {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare(
            'INSERT INTO eventos (cliente_id, vendedor_id, nome_evento, tipo_evento, descricao, data_evento,
                hora_inicio, hora_fim, local_evento, cidade, estado, qtd_convidados, status, valor_total,
                valor_pago, observacoes, criado_por)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $clienteId,
            !empty($d['vendedor_id']) ? (int)$d['vendedor_id'] : null,
            $nomeEvento,
            $d['tipo_evento'] ?? null,
            $d['descricao'] ?? null,
            $d['data_evento'] ?: null,
            $d['hora_inicio'] ?: null,
            $d['hora_fim'] ?: null,
            $d['local_evento'] ?? null,
            $d['cidade'] ?? null,
            $d['estado'] ?? null,
            $d['qtd_convidados'] ?: null,
            $status,
            $d['valor_total'] ?: null,
            $d['valor_pago'] ?: 0,
            $d['observacoes'] ?? null,
            $usuario['id'],
        ]);
        $eventoId = (int)$pdo->lastInsertId();

        salvar_fornecedores_evento($pdo, $eventoId, $d['fornecedores'] ?? []);

        registrar_historico_evento($eventoId, 'cadastro', $usuario['id']);
        registrar_historico_cliente_se_existir($clienteId, $eventoId, $nomeEvento, $usuario['id']);
        registrar_auditoria($usuario['id'], 'criar_evento', 'evento', $eventoId);

        $pdo->commit();
        json_ok(['id' => $eventoId, 'mensagem' => 'Evento cadastrado com sucesso.'], 201);
    } catch (Throwable $e) {
        $pdo->rollBack();
        json_error('Erro ao cadastrar evento: ' . $e->getMessage(), 500);
    }
}

json_error('Método não permitido.', 405);

/** Deixa um rastro no histórico do cliente também, para fácil consulta a partir da ficha dele. */
function registrar_historico_cliente_se_existir(int $clienteId, int $eventoId, string $nomeEvento, ?int $usuarioId): void
{
    if (!function_exists('registrar_historico_cliente')) {
        require_once __DIR__ . '/../cliente_helpers.php';
    }
    registrar_historico_cliente($clienteId, 'novo_evento', $usuarioId, 'evento', null, "#$eventoId — $nomeEvento");
}
