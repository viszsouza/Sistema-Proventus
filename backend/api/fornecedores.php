<?php
require_once __DIR__ . '/../fornecedor_helpers.php';

$usuario = exigir_autenticacao();
$pdo = db();

// ============================================================
// GET - Listagem com busca inteligente + filtros avançados + paginação
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $pagina = max(1, (int)($_GET['pagina'] ?? 1));
    $porPagina = min(100, max(1, (int)($_GET['por_pagina'] ?? 20)));
    $offset = ($pagina - 1) * $porPagina;

    $where = [];
    $params = [];

    // Busca livre: nome, razão social, observações (FULLTEXT exigindo todas as palavras), CNPJ, contatos,
    // cidade/bairro, categorias, serviços e tags.
    if (!empty($_GET['q'])) {
        $q = trim($_GET['q']);
        $termoBool = termo_busca_booleano($q);
        $matchSql = $termoBool !== null
            ? 'MATCH(f.nome_fantasia, f.razao_social, f.observacoes) AGAINST (? IN BOOLEAN MODE) OR ' : '';
        $where[] = '(' . $matchSql . 'f.nome_fantasia LIKE ?
                      OR f.razao_social LIKE ?
                      OR f.cpf_cnpj LIKE ?
                      OR EXISTS (SELECT 1 FROM fornecedor_contatos fc WHERE fc.fornecedor_id = f.id
                                 AND (fc.nome LIKE ? OR fc.telefone LIKE ? OR fc.whatsapp LIKE ? OR fc.email LIKE ?))
                      OR EXISTS (SELECT 1 FROM fornecedor_enderecos en WHERE en.fornecedor_id = f.id
                                 AND (en.cidade LIKE ? OR en.bairro LIKE ?))
                      OR EXISTS (SELECT 1 FROM fornecedor_categorias fcat JOIN categorias cat ON cat.id = fcat.categoria_id
                                 WHERE fcat.fornecedor_id = f.id AND cat.nome LIKE ?)
                      OR EXISTS (SELECT 1 FROM fornecedor_servicos fsv JOIN servicos sv ON sv.id = fsv.servico_id
                                 WHERE fsv.fornecedor_id = f.id AND sv.nome LIKE ?)
                      OR EXISTS (SELECT 1 FROM fornecedor_tags ftg JOIN tags tg ON tg.id = ftg.tag_id
                                 WHERE ftg.fornecedor_id = f.id AND tg.nome LIKE ?))';
        $like = "%$q%";
        if ($termoBool !== null) $params[] = $termoBool;
        array_push($params, $like, $like, $like, $like, $like, $like, $like, $like, $like, $like, $like, $like);
    }

    if (!empty($_GET['status'])) {
        $where[] = 'f.status = ?';
        $params[] = str_replace('_', ' ', $_GET['status']);
    }

    if (!empty($_GET['favorito'])) {
        $where[] = 'f.favorito = 1';
    }

    if (!empty($_GET['cidade'])) {
        $where[] = 'EXISTS (SELECT 1 FROM fornecedor_enderecos e WHERE e.fornecedor_id = f.id AND e.cidade = ?)';
        $params[] = $_GET['cidade'];
    }

    if (!empty($_GET['estado'])) {
        $where[] = 'EXISTS (SELECT 1 FROM fornecedor_enderecos e WHERE e.fornecedor_id = f.id AND e.estado = ?)';
        $params[] = $_GET['estado'];
    }

    if (!empty($_GET['categoria_id'])) {
        $where[] = 'EXISTS (SELECT 1 FROM fornecedor_categorias fc WHERE fc.fornecedor_id = f.id AND fc.categoria_id = ?)';
        $params[] = (int)$_GET['categoria_id'];
    }

    if (!empty($_GET['servico_id'])) {
        $where[] = 'EXISTS (SELECT 1 FROM fornecedor_servicos fs WHERE fs.fornecedor_id = f.id AND fs.servico_id = ?)';
        $params[] = (int)$_GET['servico_id'];
    }

    if (!empty($_GET['tag_id'])) {
        $where[] = 'EXISTS (SELECT 1 FROM fornecedor_tags ft WHERE ft.fornecedor_id = f.id AND ft.tag_id = ?)';
        $params[] = (int)$_GET['tag_id'];
    }

    if (!empty($_GET['preco_min'])) {
        $where[] = 'f.valor_medio >= ?';
        $params[] = (float)$_GET['preco_min'];
    }
    if (!empty($_GET['preco_max'])) {
        $where[] = 'f.valor_medio <= ?';
        $params[] = (float)$_GET['preco_max'];
    }

    if (!empty($_GET['avaliacao_min'])) {
        $where[] = '(SELECT AVG(nota) FROM fornecedor_avaliacoes a WHERE a.fornecedor_id = f.id) >= ?';
        $params[] = (float)$_GET['avaliacao_min'];
    }

    $whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

    $ordenarPor = in_array($_GET['ordenar_por'] ?? '', ['nome_fantasia', 'created_at', 'status'], true)
        ? $_GET['ordenar_por'] : 'created_at';
    $direcao = strtoupper($_GET['direcao'] ?? 'DESC') === 'ASC' ? 'ASC' : 'DESC';

    // Total para paginação
    $stmtCount = $pdo->prepare("SELECT COUNT(DISTINCT f.id) AS total FROM fornecedores f $whereSql");
    $stmtCount->execute($params);
    $total = (int)$stmtCount->fetch()['total'];

    $sql = "SELECT f.id, f.nome_fantasia, f.razao_social, f.status, f.favorito,
                   f.valor_medio, f.forma_cobranca, f.created_at,
                   e.cidade, e.estado,
                   (SELECT ROUND(AVG(nota), 2) FROM fornecedor_avaliacoes a WHERE a.fornecedor_id = f.id) AS avaliacao_media,
                   (SELECT GROUP_CONCAT(c.nome SEPARATOR ', ')
                      FROM fornecedor_categorias fc JOIN categorias c ON c.id = fc.categoria_id
                      WHERE fc.fornecedor_id = f.id) AS categorias
            FROM fornecedores f
            LEFT JOIN fornecedor_enderecos e ON e.fornecedor_id = f.id
            $whereSql
            GROUP BY f.id
            ORDER BY f.$ordenarPor $direcao
            LIMIT $porPagina OFFSET $offset";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $itens = $stmt->fetchAll();

    json_ok([
        'itens' => $itens,
        'paginacao' => [
            'pagina' => $pagina,
            'por_pagina' => $porPagina,
            'total' => $total,
            'total_paginas' => (int)ceil($total / $porPagina),
        ],
    ]);
}

// ============================================================
// POST - Criação de fornecedor (ficha completa)
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!in_array($usuario['perfil'], ['Administrador', 'Gerente', 'Comercial', 'Operacional'], true)) {
        json_error('Sem permissão para cadastrar fornecedores.', 403);
    }

    $d = body();
    $nomeFantasia = trim($d['nome_fantasia'] ?? '');
    if ($nomeFantasia === '') {
        json_error('O campo "nome_fantasia" é obrigatório.', 422);
    }

    $statusPermitidos = ['Ativo', 'Inativo', 'Suspenso', 'Em negociacao', 'Parceiro Oficial', 'Fornecedor Premium'];
    $status = in_array($d['status'] ?? '', $statusPermitidos, true) ? $d['status'] : 'Em negociacao';

    $formaCobrancaPermitida = ['Hora', 'Diaria', 'Evento', 'Mensal', 'Outro'];
    $formaCobranca = in_array($d['forma_cobranca'] ?? '', $formaCobrancaPermitida, true) ? $d['forma_cobranca'] : null;

    try {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare(
            'INSERT INTO fornecedores
                (nome_fantasia, razao_social, cpf_cnpj, inscricao_estadual, inscricao_municipal, status, favorito,
                 tempo_mercado, qtd_funcionarios, capacidade_atendimento, area_atuacao, regiao_atendida,
                 raio_atendimento_km, valor_minimo, valor_medio, valor_maximo, forma_cobranca, observacoes, criado_por)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $nomeFantasia,
            $d['razao_social'] ?? null,
            $d['cpf_cnpj'] ?? null,
            $d['inscricao_estadual'] ?? null,
            $d['inscricao_municipal'] ?? null,
            $status,
            !empty($d['favorito']) ? 1 : 0,
            $d['tempo_mercado'] ?? null,
            $d['qtd_funcionarios'] ?? null,
            $d['capacidade_atendimento'] ?? null,
            $d['area_atuacao'] ?? null,
            $d['regiao_atendida'] ?? null,
            $d['raio_atendimento_km'] ?? null,
            $d['valor_minimo'] ?? null,
            $d['valor_medio'] ?? null,
            $d['valor_maximo'] ?? null,
            $formaCobranca,
            $d['observacoes'] ?? null,
            $usuario['id'],
        ]);

        $fornecedorId = (int)$pdo->lastInsertId();

        salvar_endereco($pdo, $fornecedorId, $d['endereco'] ?? null);
        salvar_contatos($pdo, $fornecedorId, $d['contatos'] ?? []);
        salvar_redes_sociais($pdo, $fornecedorId, $d['redes_sociais'] ?? []);
        salvar_relacao_n_n($pdo, $fornecedorId, 'fornecedor_categorias', 'categoria_id', $d['categorias'] ?? []);
        salvar_relacao_n_n($pdo, $fornecedorId, 'fornecedor_servicos', 'servico_id', $d['servicos'] ?? []);
        salvar_relacao_n_n($pdo, $fornecedorId, 'fornecedor_tags', 'tag_id', $d['tags'] ?? []);

        registrar_historico_fornecedor($fornecedorId, 'cadastro', $usuario['id']);
        registrar_auditoria($usuario['id'], 'criar_fornecedor', 'fornecedor', $fornecedorId);

        $pdo->commit();
        json_ok(['id' => $fornecedorId, 'mensagem' => 'Fornecedor cadastrado com sucesso.'], 201);
    } catch (Throwable $e) {
        $pdo->rollBack();
        json_error('Erro ao cadastrar fornecedor: ' . $e->getMessage(), 500);
    }
}

json_error('Método não permitido.', 405);
