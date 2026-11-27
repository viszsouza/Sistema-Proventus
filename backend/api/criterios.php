<?php
require_once __DIR__ . '/../auth.php';

// Critérios de avaliação: catálogo fixo, somente leitura via API (gerenciado via seed/admin direto no banco).
exigir_autenticacao();
$stmt = db()->query('SELECT id, nome FROM criterios_avaliacao ORDER BY ordem ASC');
json_ok(['itens' => $stmt->fetchAll()]);
