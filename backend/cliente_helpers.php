<?php
require_once __DIR__ . '/auth.php';

function salvar_endereco_cliente(PDO $pdo, int $clienteId, ?array $end): void
{
    $pdo->prepare('DELETE FROM cliente_enderecos WHERE cliente_id = ?')->execute([$clienteId]);
    if (!$end) return;
    $stmt = $pdo->prepare(
        'INSERT INTO cliente_enderecos (cliente_id, cep, rua, numero, complemento, bairro, cidade, estado, pais)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([
        $clienteId,
        $end['cep'] ?? null, $end['rua'] ?? null, $end['numero'] ?? null, $end['complemento'] ?? null,
        $end['bairro'] ?? null, $end['cidade'] ?? null, $end['estado'] ?? null, $end['pais'] ?? 'Brasil',
    ]);
}

function salvar_contatos_cliente(PDO $pdo, int $clienteId, array $contatos): void
{
    $pdo->prepare('DELETE FROM cliente_contatos WHERE cliente_id = ?')->execute([$clienteId]);
    if (!$contatos) return;
    $stmt = $pdo->prepare(
        'INSERT INTO cliente_contatos (cliente_id, nome, cargo, celular, whatsapp, email, observacoes)
         VALUES (?, ?, ?, ?, ?, ?, ?)'
    );
    foreach ($contatos as $c) {
        if (empty($c['nome'])) continue;
        $stmt->execute([
            $clienteId, $c['nome'], $c['cargo'] ?? null, $c['celular'] ?? null,
            $c['whatsapp'] ?? null, $c['email'] ?? null, $c['observacoes'] ?? null,
        ]);
    }
}

function registrar_historico_cliente(int $clienteId, string $tipo, ?int $usuarioId, ?string $campo = null, ?string $valorAnterior = null, ?string $valorNovo = null): void
{
    $stmt = db()->prepare(
        'INSERT INTO cliente_historico (cliente_id, tipo_alteracao, campo, valor_anterior, valor_novo, usuario_id)
         VALUES (?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([$clienteId, $tipo, $campo, $valorAnterior, $valorNovo, $usuarioId]);
}

/** Monta a ficha completa do cliente, incluindo o resumo dos eventos/serviços já realizados. */
function montar_ficha_completa_cliente(PDO $pdo, int $clienteId): ?array
{
    $stmt = $pdo->prepare('SELECT * FROM clientes WHERE id = ?');
    $stmt->execute([$clienteId]);
    $cliente = $stmt->fetch();
    if (!$cliente) return null;

    $end = $pdo->prepare('SELECT * FROM cliente_enderecos WHERE cliente_id = ? LIMIT 1');
    $end->execute([$clienteId]);
    $cliente['endereco'] = $end->fetch() ?: null;

    $contatos = $pdo->prepare('SELECT * FROM cliente_contatos WHERE cliente_id = ?');
    $contatos->execute([$clienteId]);
    $cliente['contatos'] = $contatos->fetchAll();

    // Eventos/serviços do cliente, já com nome do vendedor e contagem de fornecedores vinculados
    $eventos = $pdo->prepare(
        'SELECT e.id, e.nome_evento, e.tipo_evento, e.data_evento, e.status, e.valor_total, e.valor_pago,
                u.nome AS vendedor_nome,
                (SELECT COUNT(*) FROM evento_fornecedores ef WHERE ef.evento_id = e.id) AS qtd_fornecedores
         FROM eventos e
         LEFT JOIN usuarios u ON u.id = e.vendedor_id
         WHERE e.cliente_id = ?
         ORDER BY e.data_evento DESC, e.created_at DESC'
    );
    $eventos->execute([$clienteId]);
    $cliente['eventos'] = $eventos->fetchAll();

    $hist = $pdo->prepare(
        'SELECT h.*, u.nome AS usuario_nome FROM cliente_historico h
         LEFT JOIN usuarios u ON u.id = h.usuario_id
         WHERE h.cliente_id = ? ORDER BY h.created_at DESC LIMIT 20'
    );
    $hist->execute([$clienteId]);
    $cliente['historico'] = $hist->fetchAll();

    return $cliente;
}
