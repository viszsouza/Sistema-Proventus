<?php
require_once __DIR__ . '/../auth.php';

exigir_autenticacao();
$pdo = db();

// ---- Indicadores (cards) ----
$totais = $pdo->query(
    "SELECT
        COUNT(*) AS total,
        SUM(status = 'Ativo') AS ativos,
        SUM(status = 'Inativo') AS inativos,
        SUM(status = 'Em negociacao') AS pendentes,
        SUM(favorito = 1) AS favoritos,
        SUM(MONTH(created_at) = MONTH(CURDATE()) AND YEAR(created_at) = YEAR(CURDATE())) AS novos_no_mes
     FROM fornecedores"
)->fetch();

// ---- Fornecedores por categoria (gráfico) ----
$porCategoria = $pdo->query(
    "SELECT c.nome AS categoria, COUNT(*) AS total
     FROM fornecedor_categorias fc
     JOIN categorias c ON c.id = fc.categoria_id
     GROUP BY c.nome
     ORDER BY total DESC"
)->fetchAll();

// ---- Fornecedores por cidade ----
$porCidade = $pdo->query(
    "SELECT COALESCE(e.cidade, 'Não informado') AS cidade, COUNT(*) AS total
     FROM fornecedores f
     LEFT JOIN fornecedor_enderecos e ON e.fornecedor_id = f.id
     GROUP BY e.cidade
     ORDER BY total DESC
     LIMIT 10"
)->fetchAll();

// ---- Fornecedores por estado (região) ----
$porEstado = $pdo->query(
    "SELECT COALESCE(e.estado, 'Não informado') AS estado, COUNT(*) AS total
     FROM fornecedores f
     LEFT JOIN fornecedor_enderecos e ON e.fornecedor_id = f.id
     GROUP BY e.estado
     ORDER BY total DESC"
)->fetchAll();

// ---- Crescimento de cadastros (últimos 12 meses) ----
$crescimento = $pdo->query(
    "SELECT DATE_FORMAT(created_at, '%Y-%m') AS mes, COUNT(*) AS total
     FROM fornecedores
     WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
     GROUP BY mes
     ORDER BY mes ASC"
)->fetchAll();

// ---- Avaliação média geral por fornecedor + ranking (top 10 mais bem avaliados) ----
$ranking = $pdo->query(
    "SELECT f.id, f.nome_fantasia, ROUND(AVG(a.nota), 2) AS media, COUNT(a.id) AS qtd_avaliacoes
     FROM fornecedores f
     JOIN fornecedor_avaliacoes a ON a.fornecedor_id = f.id
     GROUP BY f.id, f.nome_fantasia
     ORDER BY media DESC, qtd_avaliacoes DESC
     LIMIT 10"
)->fetchAll();

// ---- Avaliação média geral (todos os fornecedores, para o card de gráfico) ----
$avaliacaoMedia = $pdo->query("SELECT ROUND(AVG(nota), 2) AS media FROM fornecedor_avaliacoes")->fetch();

// ---- Últimos cadastros ----
$ultimosCadastros = $pdo->query(
    "SELECT id, nome_fantasia, status, created_at
     FROM fornecedores
     ORDER BY created_at DESC
     LIMIT 8"
)->fetchAll();

// ============================================================
// Indicadores de negócio: Clientes e Eventos (Fase 2)
// Protegido com try/catch: se a migração da Fase 2 ainda não foi
// importada, o dashboard continua funcionando só com fornecedores.
// ============================================================
$negocio = null;
try {
    $totaisClientes = $pdo->query(
        "SELECT COUNT(*) AS total,
                SUM(status = 'Ativo') AS ativos,
                SUM(MONTH(created_at) = MONTH(CURDATE()) AND YEAR(created_at) = YEAR(CURDATE())) AS novos_no_mes
         FROM clientes"
    )->fetch();

    $totaisEventos = $pdo->query(
        "SELECT
            COUNT(*) AS total,
            SUM(status IN ('Orcamento','Confirmado','Em andamento')) AS ativos,
            SUM(status IN ('Confirmado','Em andamento','Concluido')) AS vendidos,
            SUM(CASE WHEN status IN ('Confirmado','Em andamento','Concluido') THEN valor_total ELSE 0 END) AS faturamento,
            SUM(CASE WHEN status IN ('Confirmado','Em andamento','Concluido') THEN valor_pago ELSE 0 END) AS total_recebido
         FROM eventos"
    )->fetch();

    $qtdVendidos = (int)($totaisEventos['vendidos'] ?? 0);
    $faturamento = (float)($totaisEventos['faturamento'] ?? 0);
    $ticketMedio = $qtdVendidos > 0 ? round($faturamento / $qtdVendidos, 2) : null;

    // Funil de eventos por status
    $funilEventos = $pdo->query(
        "SELECT status, COUNT(*) AS total FROM eventos GROUP BY status
         ORDER BY FIELD(status, 'Orcamento','Confirmado','Em andamento','Concluido','Cancelado')"
    )->fetchAll();

    // Próximos eventos confirmados (agenda rápida)
    $proximosEventos = $pdo->query(
        "SELECT e.id, e.nome_evento, e.data_evento, e.status, c.nome AS cliente_nome
         FROM eventos e JOIN clientes c ON c.id = e.cliente_id
         WHERE e.data_evento >= CURDATE() AND e.status NOT IN ('Cancelado','Concluido')
         ORDER BY e.data_evento ASC
         LIMIT 6"
    )->fetchAll();

    // Ranking de vendedores por faturamento (eventos confirmados/em andamento/concluídos)
    $rankingVendedores = $pdo->query(
        "SELECT u.nome, COUNT(e.id) AS qtd_eventos, SUM(e.valor_total) AS total_vendido
         FROM eventos e
         JOIN usuarios u ON u.id = e.vendedor_id
         WHERE e.status IN ('Confirmado','Em andamento','Concluido')
         GROUP BY u.id, u.nome
         ORDER BY total_vendido DESC
         LIMIT 6"
    )->fetchAll();

    $negocio = [
        'indicadores' => [
            'total_clientes' => (int)$totaisClientes['total'],
            'clientes_ativos' => (int)$totaisClientes['ativos'],
            'novos_clientes_no_mes' => (int)$totaisClientes['novos_no_mes'],
            'total_eventos' => (int)$totaisEventos['total'],
            'eventos_ativos' => (int)($totaisEventos['ativos'] ?? 0),
            'faturamento_confirmado' => $faturamento,
            'total_recebido' => (float)($totaisEventos['total_recebido'] ?? 0),
            'ticket_medio' => $ticketMedio,
        ],
        'funil_eventos' => $funilEventos,
        'proximos_eventos' => $proximosEventos,
        'ranking_vendedores' => $rankingVendedores,
    ];
} catch (Throwable $e) {
    $negocio = null; // Fase 2 ainda não instalada — segue sem essa seção
}

json_ok([
    'indicadores' => [
        'total' => (int)$totais['total'],
        'ativos' => (int)$totais['ativos'],
        'inativos' => (int)$totais['inativos'],
        'pendentes' => (int)$totais['pendentes'],
        'favoritos' => (int)$totais['favoritos'],
        'novos_no_mes' => (int)$totais['novos_no_mes'],
        'avaliacao_media_geral' => $avaliacaoMedia['media'] !== null ? (float)$avaliacaoMedia['media'] : null,
    ],
    'graficos' => [
        'por_categoria' => $porCategoria,
        'por_cidade' => $porCidade,
        'por_estado' => $porEstado,
        'crescimento_cadastros' => $crescimento,
    ],
    'ranking_mais_bem_avaliados' => $ranking,
    'ultimos_cadastros' => $ultimosCadastros,
    'negocio' => $negocio,
]);
