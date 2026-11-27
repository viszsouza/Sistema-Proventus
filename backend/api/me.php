<?php
require_once __DIR__ . '/../auth.php';

$usuario = exigir_autenticacao();
json_ok(['usuario' => $usuario]);
