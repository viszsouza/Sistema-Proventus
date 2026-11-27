<?php
require_once __DIR__ . '/../auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_error('Método não permitido.', 405);
}

$dados = body();
$email = trim($dados['email'] ?? '');
$senha = (string)($dados['senha'] ?? '');

if ($email === '' || $senha === '') {
    json_error('Informe e-mail e senha.', 422);
}

$stmt = db()->prepare('SELECT * FROM usuarios WHERE email = ? LIMIT 1');
$stmt->execute([$email]);
$usuario = $stmt->fetch();

if (!$usuario || !password_verify($senha, $usuario['senha_hash'])) {
    registrar_auditoria(null, 'login_falhou:' . $email);
    json_error('E-mail ou senha inválidos.', 401);
}

if ($usuario['status'] !== 'Ativo') {
    json_error('Usuário inativo. Contate o administrador.', 403);
}

$token = gerar_token((int)$usuario['id']);

db()->prepare('UPDATE usuarios SET ultimo_login = NOW() WHERE id = ?')->execute([$usuario['id']]);
registrar_auditoria((int)$usuario['id'], 'login');

json_ok([
    'token' => $token,
    'usuario' => [
        'id' => (int)$usuario['id'],
        'nome' => $usuario['nome'],
        'email' => $usuario['email'],
        'perfil' => $usuario['perfil'],
    ],
]);
