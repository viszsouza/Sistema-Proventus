<?php
require_once __DIR__ . '/../auth.php';

$usuario = exigir_autenticacao();
$token = token_da_requisicao();

db()->prepare('DELETE FROM auth_tokens WHERE token = ?')->execute([$token]);
registrar_auditoria((int)$usuario['id'], 'logout');

json_ok(['mensagem' => 'Sessão encerrada.']);
