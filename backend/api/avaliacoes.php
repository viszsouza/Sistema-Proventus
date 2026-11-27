<?php
require_once __DIR__ . '/../fornecedor_helpers.php';

$usuario = exigir_autenticacao();
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_error('Método não permitido.', 405);
}

$d = body();
$fornecedorId = (int)($d['fornecedor_id'] ?? 0);
$notas = $d['notas'] ?? []; // formato: { "criterio_id": nota, ... }

if ($fornecedorId <= 0 || !$notas || !is_array($notas)) {
    json_error('Informe fornecedor_id e um objeto "notas" com {criterio_id: nota}.', 422);
}

$stmt = $pdo->prepare('SELECT id FROM fornecedores WHERE id = ?');
$stmt->execute([$fornecedorId]);
if (!$stmt->fetch()) {
    json_error('Fornecedor não encontrado.', 404);
}

try {
    $pdo->beginTransaction();
    $insert = $pdo->prepare(
        'INSERT INTO fornecedor_avaliacoes (fornecedor_id, criterio_id, nota, avaliado_por, comentario)
         VALUES (?, ?, ?, ?, ?)'
    );
    foreach ($notas as $criterioId => $nota) {
        $nota = (int)$nota;
        if ($nota < 1 || $nota > 5) continue;
        $insert->execute([$fornecedorId, (int)$criterioId, $nota, $usuario['id'], $d['comentario'] ?? null]);
    }
    registrar_historico_fornecedor($fornecedorId, 'avaliacao', $usuario['id']);
    registrar_auditoria($usuario['id'], 'avaliar_fornecedor', 'fornecedor', $fornecedorId);
    $pdo->commit();
    json_ok(['mensagem' => 'Avaliação registrada com sucesso.'], 201);
} catch (Throwable $e) {
    $pdo->rollBack();
    json_error('Erro ao registrar avaliação: ' . $e->getMessage(), 500);
}
