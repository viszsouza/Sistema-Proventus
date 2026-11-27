<?php
require_once __DIR__ . '/../auth.php';

$usuario = exigir_autenticacao(['Administrador', 'Gerente']);
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    json_error('Método não permitido.', 405);
}

$pagina = max(1, (int)($_GET['pagina'] ?? 1));
$porPagina = min(200, max(1, (int)($_GET['por_pagina'] ?? 40)));
$offset = ($pagina - 1) * $porPagina;

$where = [];
$params = [];

if (!empty($_GET['usuario_id'])) {
    $where[] = 'a.usuario_id = ?';
    $params[] = (int)$_GET['usuario_id'];
}
if (!empty($_GET['entidade'])) {
    $where[] = 'a.entidade = ?';
    $params[] = $_GET['entidade'];
}
if (!empty($_GET['acao'])) {
    $where[] = 'a.acao LIKE ?';
    $params[] = '%' . $_GET['acao'] . '%';
}
if (!empty($_GET['data_inicio'])) {
    $where[] = 'a.created_at >= ?';
    $params[] = $_GET['data_inicio'] . ' 00:00:00';
}
if (!empty($_GET['data_fim'])) {
    $where[] = 'a.created_at <= ?';
    $params[] = $_GET['data_fim'] . ' 23:59:59';
}

$whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

$stmtCount = $pdo->prepare("SELECT COUNT(*) AS total FROM auditoria_log a $whereSql");
$stmtCount->execute($params);
$total = (int)$stmtCount->fetch()['total'];

$sql = "SELECT a.id, a.acao, a.entidade, a.entidade_id, a.ip, a.created_at, u.nome AS usuario_nome, u.perfil AS usuario_perfil
        FROM auditoria_log a
        LEFT JOIN usuarios u ON u.id = a.usuario_id
        $whereSql
        ORDER BY a.created_at DESC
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
