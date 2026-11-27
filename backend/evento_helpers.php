<?php
require_once __DIR__ . '/auth.php';

function registrar_historico_evento(int $eventoId, string $tipo, ?int $usuarioId, ?string $campo = null, ?string $valorAnterior = null, ?string $valorNovo = null): void
{
    $stmt = db()->prepare(
        'INSERT INTO evento_historico (evento_id, tipo_alteracao, campo, valor_anterior, valor_novo, usuario_id)
         VALUES (?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([$eventoId, $tipo, $campo, $valorAnterior, $valorNovo, $usuarioId]);
}

/** Substitui a lista de fornecedores vinculados a um evento. */
function salvar_fornecedores_evento(PDO $pdo, int $eventoId, array $fornecedores): void
{
    $pdo->prepare('DELETE FROM evento_fornecedores WHERE evento_id = ?')->execute([$eventoId]);
    if (!$fornecedores) return;
    $stmt = $pdo->prepare(
        'INSERT INTO evento_fornecedores (evento_id, fornecedor_id, servico_id, servico_prestado, valor_acordado, status, observacoes)
         VALUES (?, ?, ?, ?, ?, ?, ?)'
    );
    $statusValidos = ['Pendente', 'Confirmado', 'Cancelado'];
    foreach ($fornecedores as $f) {
        if (empty($f['fornecedor_id'])) continue;
        $status = in_array($f['status'] ?? '', $statusValidos, true) ? $f['status'] : 'Pendente';
        $stmt->execute([
            $eventoId,
            (int)$f['fornecedor_id'],
            !empty($f['servico_id']) ? (int)$f['servico_id'] : null,
            $f['servico_prestado'] ?? null,
            $f['valor_acordado'] ?? null,
            $status,
            $f['observacoes'] ?? null,
        ]);
    }
}

/** Monta a ficha completa de um evento: cliente, vendedor e todos os fornecedores vinculados com o serviço de cada um. */
function montar_ficha_completa_evento(PDO $pdo, int $eventoId): ?array
{
    $stmt = $pdo->prepare(
        'SELECT e.*, c.nome AS cliente_nome, c.telefone AS cliente_telefone, c.whatsapp AS cliente_whatsapp,
                u.nome AS vendedor_nome
         FROM eventos e
         JOIN clientes c ON c.id = e.cliente_id
         LEFT JOIN usuarios u ON u.id = e.vendedor_id
         WHERE e.id = ?'
    );
    $stmt->execute([$eventoId]);
    $evento = $stmt->fetch();
    if (!$evento) return null;

    $forn = $pdo->prepare(
        'SELECT ef.id AS vinculo_id, ef.fornecedor_id, ef.servico_id, ef.servico_prestado, ef.valor_acordado,
                ef.status, ef.observacoes, f.nome_fantasia AS fornecedor_nome, s.nome AS servico_catalogo_nome
         FROM evento_fornecedores ef
         JOIN fornecedores f ON f.id = ef.fornecedor_id
         LEFT JOIN servicos s ON s.id = ef.servico_id
         WHERE ef.evento_id = ?
         ORDER BY ef.id ASC'
    );
    $forn->execute([$eventoId]);
    $evento['fornecedores'] = $forn->fetchAll();

    $hist = $pdo->prepare(
        'SELECT h.*, u.nome AS usuario_nome FROM evento_historico h
         LEFT JOIN usuarios u ON u.id = h.usuario_id
         WHERE h.evento_id = ? ORDER BY h.created_at DESC LIMIT 20'
    );
    $hist->execute([$eventoId]);
    $evento['historico'] = $hist->fetchAll();

    return $evento;
}
