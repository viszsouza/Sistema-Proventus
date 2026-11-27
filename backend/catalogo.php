<?php
require_once __DIR__ . '/auth.php';

/**
 * Endpoint genérico de catálogo (categorias, servicos, tags).
 * GET  -> lista todos (qualquer usuário autenticado)
 * POST -> cria um novo item (somente Administrador e Gerente)
 */
function tratar_catalogo(string $tabela): void
{
    $usuario = exigir_autenticacao();
    $pdo = db();

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $stmt = $pdo->query("SELECT id, nome FROM `$tabela` ORDER BY nome ASC");
        json_ok(['itens' => $stmt->fetchAll()]);
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!in_array($usuario['perfil'], ['Administrador', 'Gerente'], true)) {
            json_error('Sem permissão para criar itens neste catálogo.', 403);
        }
        $dados = body();
        $nome = trim($dados['nome'] ?? '');
        if ($nome === '') {
            json_error('O campo "nome" é obrigatório.', 422);
        }
        try {
            $stmt = $pdo->prepare("INSERT INTO `$tabela` (nome) VALUES (?)");
            $stmt->execute([$nome]);
            json_ok(['id' => (int)$pdo->lastInsertId(), 'nome' => $nome], 201);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                json_error('Já existe um item com esse nome.', 409);
            }
            json_error('Erro ao criar item.', 500);
        }
    }

    json_error('Método não permitido.', 405);
}
