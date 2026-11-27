<?php
/**
 * Configuração de conexão com o banco de dados.
 *
 * IMPORTANTE: em produção, mova essas credenciais para variáveis de
 * ambiente (getenv) ou para um arquivo .env fora da pasta pública.
 */

// ---- Credenciais do banco ----
define('DB_HOST', getenv('DB_HOST') ?: '127.0.0.1');
define('DB_NAME', getenv('DB_NAME') ?: 'proventus_fornecedores');
define('DB_USER', getenv('DB_USER') ?: 'proventus_app');
define('DB_PASS', getenv('DB_PASS') ?: 'ProvApp2026!Secure');
define('DB_PORT', getenv('DB_PORT') ?: '3306');

// ---- CORS: ajuste para o domínio real do frontend em produção ----
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        try {
            $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4';
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
        } catch (PDOException $e) {
            json_error('Falha na conexão com o banco de dados.', 500);
        }
    }
    return $pdo;
}

/** Envia resposta JSON de erro e encerra a execução. */
function json_error(string $message, int $statusCode = 400, array $extra = []): void
{
    http_response_code($statusCode);
    echo json_encode(array_merge(['erro' => $message], $extra), JSON_UNESCAPED_UNICODE);
    exit;
}

/** Envia resposta JSON de sucesso. */
function json_ok($data, int $statusCode = 200): void
{
    http_response_code($statusCode);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

/** Lê o corpo JSON da requisição como array associativo. */
function body(): array
{
    $raw = file_get_contents('php://input');
    if (!$raw) return [];
    $data = json_decode($raw, true);
    return is_array($data) ? $data : [];
}
