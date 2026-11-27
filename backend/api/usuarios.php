<?php
require_once __DIR__ . '/../auth.php';

$usuario = exigir_autenticacao();
$pdo = db();
$perfisValidos = ['Administrador', 'Gerente', 'Financeiro', 'Producao', 'Comercial', 'Operacional', 'Visualizador'];
$ehAdmin = $usuario['perfil'] === 'Administrador';

// ============================================================
// GET
//  - sem parâmetros: lista simples (id, nome, perfil) para seletores como "vendedor"
//  - ?completo=1: lista completa com e-mail e status (somente Administrador)
//  - ?id=X: dados de um usuário (somente Administrador)
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $id = (int)($_GET['id'] ?? 0);

    if ($id > 0 || !empty($_GET['completo'])) {
        if (!$ehAdmin) {
            json_error('Somente administradores podem consultar os dados completos de usuários.', 403);
        }
    }

    if ($id > 0) {
        $stmt = $pdo->prepare('SELECT id, nome, email, perfil, status, ultimo_login, created_at FROM usuarios WHERE id = ?');
        $stmt->execute([$id]);
        $u = $stmt->fetch();
        if (!$u) json_error('Usuário não encontrado.', 404);
        json_ok(['usuario' => $u]);
    }

    if (!empty($_GET['completo'])) {
        $stmt = $pdo->query('SELECT id, nome, email, perfil, status, ultimo_login FROM usuarios ORDER BY nome ASC');
        json_ok(['itens' => $stmt->fetchAll()]);
    }

    $stmt = $pdo->query("SELECT id, nome, perfil FROM usuarios WHERE status = 'Ativo' ORDER BY nome ASC");
    json_ok(['itens' => $stmt->fetchAll()]);
}

// ============================================================
// POST - Cria um novo usuário. Somente Administrador.
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$ehAdmin) {
        json_error('Somente administradores podem cadastrar novos usuários.', 403);
    }

    $d = body();
    $nome = trim($d['nome'] ?? '');
    $email = trim($d['email'] ?? '');
    $senha = (string)($d['senha'] ?? '');
    $perfil = in_array($d['perfil'] ?? '', $perfisValidos, true) ? $d['perfil'] : 'Visualizador';

    if ($nome === '' || $email === '' || $senha === '') {
        json_error('Preencha nome, e-mail e senha.', 422);
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        json_error('Informe um e-mail válido.', 422);
    }
    if (strlen($senha) < 8) {
        json_error('A senha precisa ter pelo menos 8 caracteres.', 422);
    }

    $existe = $pdo->prepare('SELECT id FROM usuarios WHERE email = ?');
    $existe->execute([$email]);
    if ($existe->fetch()) {
        json_error('Já existe um usuário cadastrado com esse e-mail.', 409);
    }

    $hash = password_hash($senha, PASSWORD_BCRYPT);
    $stmt = $pdo->prepare('INSERT INTO usuarios (nome, email, senha_hash, perfil, status) VALUES (?, ?, ?, ?, ?)');
    $stmt->execute([$nome, $email, $hash, $perfil, 'Ativo']);
    $novoId = (int)$pdo->lastInsertId();

    registrar_auditoria($usuario['id'], substr('criar_usuario:' . $email, 0, 100), 'usuario', $novoId);

    json_ok(['id' => $novoId, 'mensagem' => 'Usuário cadastrado com sucesso.'], 201);
}

// ============================================================
// PUT ?id=X - Edita um usuário (nome, e-mail, perfil, status e,
// opcionalmente, senha). Somente Administrador.
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'PUT') {
    if (!$ehAdmin) {
        json_error('Somente administradores podem editar usuários.', 403);
    }

    $id = (int)($_GET['id'] ?? 0);
    if ($id <= 0) json_error('Informe o ID do usuário (?id=).', 422);

    $stmt = $pdo->prepare('SELECT * FROM usuarios WHERE id = ?');
    $stmt->execute([$id]);
    $atual = $stmt->fetch();
    if (!$atual) json_error('Usuário não encontrado.', 404);

    $d = body();
    $nome = trim($d['nome'] ?? $atual['nome']);
    $email = trim($d['email'] ?? $atual['email']);
    $perfil = in_array($d['perfil'] ?? '', $perfisValidos, true) ? $d['perfil'] : $atual['perfil'];
    $status = in_array($d['status'] ?? '', ['Ativo', 'Inativo'], true) ? $d['status'] : $atual['status'];
    $novaSenha = (string)($d['senha'] ?? '');

    if ($nome === '' || $email === '') {
        json_error('Nome e e-mail são obrigatórios.', 422);
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        json_error('Informe um e-mail válido.', 422);
    }
    if ($novaSenha !== '' && strlen($novaSenha) < 8) {
        json_error('A nova senha precisa ter pelo menos 8 caracteres.', 422);
    }

    // Evita que o administrador se bloqueie fora do próprio sistema
    $editandoASiMesmo = ($id === (int)$usuario['id']);
    if ($editandoASiMesmo && ($perfil !== 'Administrador' || $status !== 'Ativo')) {
        json_error('Você não pode rebaixar nem desativar a sua própria conta.', 422);
    }

    $dup = $pdo->prepare('SELECT id FROM usuarios WHERE email = ? AND id <> ?');
    $dup->execute([$email, $id]);
    if ($dup->fetch()) {
        json_error('Já existe outro usuário com esse e-mail.', 409);
    }

    if ($novaSenha !== '') {
        $stmt = $pdo->prepare('UPDATE usuarios SET nome=?, email=?, perfil=?, status=?, senha_hash=? WHERE id=?');
        $stmt->execute([$nome, $email, $perfil, $status, password_hash($novaSenha, PASSWORD_BCRYPT), $id]);
    } else {
        $stmt = $pdo->prepare('UPDATE usuarios SET nome=?, email=?, perfil=?, status=? WHERE id=?');
        $stmt->execute([$nome, $email, $perfil, $status, $id]);
    }

    // Senha trocada, usuário desativado ou perfil alterado: derruba as sessões abertas dele
    // (se for a própria conta do admin, mantém a sessão atual para ele não ser deslogado).
    if ($novaSenha !== '' || $status === 'Inativo' || $perfil !== $atual['perfil']) {
        $tokenAtual = $editandoASiMesmo ? (token_da_requisicao() ?? '') : '';
        $pdo->prepare('DELETE FROM auth_tokens WHERE usuario_id = ? AND token <> ?')->execute([$id, $tokenAtual]);
    }

    $acao = 'editar_usuario:' . $email . ($novaSenha !== '' ? ' (senha alterada)' : '');
    registrar_auditoria($usuario['id'], substr($acao, 0, 100), 'usuario', $id);

    json_ok([
        'mensagem' => 'Usuário atualizado com sucesso.',
        'senha_alterada' => $novaSenha !== '',
    ]);
}

json_error('Método não permitido.', 405);
