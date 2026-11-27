<?php
require_once __DIR__ . '/auth.php';

function salvar_endereco(PDO $pdo, int $fornecedorId, ?array $end): void
{
    $pdo->prepare('DELETE FROM fornecedor_enderecos WHERE fornecedor_id = ?')->execute([$fornecedorId]);
    if (!$end) return;
    $stmt = $pdo->prepare(
        'INSERT INTO fornecedor_enderecos
            (fornecedor_id, cep, rua, numero, complemento, bairro, cidade, estado, pais, latitude, longitude)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([
        $fornecedorId,
        $end['cep'] ?? null,
        $end['rua'] ?? null,
        $end['numero'] ?? null,
        $end['complemento'] ?? null,
        $end['bairro'] ?? null,
        $end['cidade'] ?? null,
        $end['estado'] ?? null,
        $end['pais'] ?? 'Brasil',
        $end['latitude'] ?? null,
        $end['longitude'] ?? null,
    ]);
}

function salvar_contatos(PDO $pdo, int $fornecedorId, array $contatos): void
{
    $pdo->prepare('DELETE FROM fornecedor_contatos WHERE fornecedor_id = ?')->execute([$fornecedorId]);
    if (!$contatos) return;
    $stmt = $pdo->prepare(
        'INSERT INTO fornecedor_contatos
            (fornecedor_id, nome, cargo, departamento, celular, whatsapp, telefone, email, observacoes)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    foreach ($contatos as $c) {
        if (empty($c['nome'])) continue;
        $stmt->execute([
            $fornecedorId, $c['nome'], $c['cargo'] ?? null, $c['departamento'] ?? null,
            $c['celular'] ?? null, $c['whatsapp'] ?? null, $c['telefone'] ?? null,
            $c['email'] ?? null, $c['observacoes'] ?? null,
        ]);
    }
}

function salvar_redes_sociais(PDO $pdo, int $fornecedorId, array $redes): void
{
    $pdo->prepare('DELETE FROM fornecedor_redes_sociais WHERE fornecedor_id = ?')->execute([$fornecedorId]);
    if (!$redes) return;
    $tiposValidos = ['Instagram', 'Facebook', 'TikTok', 'LinkedIn', 'YouTube', 'Site', 'Portfolio', 'Google Maps'];
    $stmt = $pdo->prepare('INSERT INTO fornecedor_redes_sociais (fornecedor_id, tipo, url) VALUES (?, ?, ?)');
    foreach ($redes as $r) {
        if (empty($r['url']) || !in_array($r['tipo'] ?? '', $tiposValidos, true)) continue;
        $stmt->execute([$fornecedorId, $r['tipo'], $r['url']]);
    }
}

/** Salva relações N:N (categorias, serviços ou tags) a partir de um array de IDs. */
function salvar_relacao_n_n(PDO $pdo, int $fornecedorId, string $tabela, string $coluna, array $ids): void
{
    $pdo->prepare("DELETE FROM `$tabela` WHERE fornecedor_id = ?")->execute([$fornecedorId]);
    if (!$ids) return;
    $stmt = $pdo->prepare("INSERT IGNORE INTO `$tabela` (fornecedor_id, `$coluna`) VALUES (?, ?)");
    foreach (array_unique(array_map('intval', $ids)) as $id) {
        if ($id > 0) $stmt->execute([$fornecedorId, $id]);
    }
}

/** Monta a ficha completa de um fornecedor (todas as sub-entidades). */
function montar_ficha_completa(PDO $pdo, int $fornecedorId): ?array
{
    $stmt = $pdo->prepare('SELECT * FROM fornecedores WHERE id = ?');
    $stmt->execute([$fornecedorId]);
    $fornecedor = $stmt->fetch();
    if (!$fornecedor) return null;

    $end = $pdo->prepare('SELECT * FROM fornecedor_enderecos WHERE fornecedor_id = ? LIMIT 1');
    $end->execute([$fornecedorId]);
    $fornecedor['endereco'] = $end->fetch() ?: null;

    $contatos = $pdo->prepare('SELECT * FROM fornecedor_contatos WHERE fornecedor_id = ?');
    $contatos->execute([$fornecedorId]);
    $fornecedor['contatos'] = $contatos->fetchAll();

    $redes = $pdo->prepare('SELECT tipo, url FROM fornecedor_redes_sociais WHERE fornecedor_id = ?');
    $redes->execute([$fornecedorId]);
    $fornecedor['redes_sociais'] = $redes->fetchAll();

    $cats = $pdo->prepare(
        'SELECT c.id, c.nome FROM fornecedor_categorias fc JOIN categorias c ON c.id = fc.categoria_id WHERE fc.fornecedor_id = ?'
    );
    $cats->execute([$fornecedorId]);
    $fornecedor['categorias'] = $cats->fetchAll();

    $servs = $pdo->prepare(
        'SELECT s.id, s.nome FROM fornecedor_servicos fs JOIN servicos s ON s.id = fs.servico_id WHERE fs.fornecedor_id = ?'
    );
    $servs->execute([$fornecedorId]);
    $fornecedor['servicos'] = $servs->fetchAll();

    $tags = $pdo->prepare(
        'SELECT t.id, t.nome FROM fornecedor_tags ft JOIN tags t ON t.id = ft.tag_id WHERE ft.fornecedor_id = ?'
    );
    $tags->execute([$fornecedorId]);
    $fornecedor['tags'] = $tags->fetchAll();

    $aval = $pdo->prepare(
        'SELECT ca.nome AS criterio, ROUND(AVG(a.nota), 2) AS media, COUNT(a.id) AS qtd
         FROM fornecedor_avaliacoes a JOIN criterios_avaliacao ca ON ca.id = a.criterio_id
         WHERE a.fornecedor_id = ? GROUP BY ca.id, ca.nome, ca.ordem ORDER BY ca.ordem'
    );
    $aval->execute([$fornecedorId]);
    $fornecedor['avaliacoes_por_criterio'] = $aval->fetchAll();

    $mediaGeral = $pdo->prepare('SELECT ROUND(AVG(nota), 2) AS media FROM fornecedor_avaliacoes WHERE fornecedor_id = ?');
    $mediaGeral->execute([$fornecedorId]);
    $fornecedor['avaliacao_media_geral'] = $mediaGeral->fetch()['media'];

    $hist = $pdo->prepare(
        'SELECT h.*, u.nome AS usuario_nome FROM fornecedor_historico h
         LEFT JOIN usuarios u ON u.id = h.usuario_id
         WHERE h.fornecedor_id = ? ORDER BY h.created_at DESC LIMIT 20'
    );
    $hist->execute([$fornecedorId]);
    $fornecedor['historico'] = $hist->fetchAll();

    $docs = $pdo->prepare('SELECT id, tipo, nome_original, caminho_arquivo, data_vencimento, created_at FROM fornecedor_documentos WHERE fornecedor_id = ?');
    $docs->execute([$fornecedorId]);
    $fornecedor['documentos'] = $docs->fetchAll();

    // Eventos em que este fornecedor está vinculado (visão cruzada com o módulo de Eventos).
    // Protegido com try/catch: se a migração da Fase 2 (schema_fase2_clientes_eventos.sql)
    // ainda não foi importada, a ficha do fornecedor continua funcionando normalmente.
    try {
        $stmtEventos = $pdo->prepare(
            "SELECT e.id, e.nome_evento, e.data_evento, e.status AS status_evento,
                    c.nome AS cliente_nome, ef.servico_prestado, ef.valor_acordado, ef.status AS status_vinculo
             FROM evento_fornecedores ef
             JOIN eventos e ON e.id = ef.evento_id
             JOIN clientes c ON c.id = e.cliente_id
             WHERE ef.fornecedor_id = ?
             ORDER BY e.data_evento DESC"
        );
        $stmtEventos->execute([$fornecedorId]);
        $fornecedor['eventos_vinculados'] = $stmtEventos->fetchAll();
    } catch (Throwable $e) {
        $fornecedor['eventos_vinculados'] = [];
    }

    return $fornecedor;
}
