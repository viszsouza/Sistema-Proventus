<?php
/**
 * Configuração de conexão com o banco de dados.
 *
 * IMPORTANTE: em produção, mova essas credenciais para variáveis de
 * ambiente (getenv) ou para um arquivo .env fora da pasta pública.
 */

// ---- Credenciais do banco ----
define('DB_HOST', getenv('DB_HOST') ?: 'srv717.hstgr.io');
define('DB_NAME', getenv('DB_NAME') ?: 'u355860880_Sistema');
define('DB_USER', getenv('DB_USER') ?: 'u355860880_Proventus');
define('DB_PASS', getenv('DB_PASS') ?: 'Proventus@2026');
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

/**
 * Converte o texto digitado na busca em uma expressão FULLTEXT (modo booleano) que exige TODAS as palavras
 * ("Som Luz" => "+Som* +Luz*"). Remove operadores especiais digitados pelo usuário e ignora palavras com
 * menos de 3 letras (o índice FULLTEXT não as indexa). Retorna null se não sobrar nenhuma palavra útil.
 */
function termo_busca_booleano(string $q): ?string
{
    $limpo = preg_replace('/[^\p{L}\p{N}\s]+/u', ' ', $q);
    $palavras = array_filter(preg_split('/\s+/u', trim((string)$limpo)), fn($w) => preg_match('/^.{3,}$/su', $w) === 1);
    if (!$palavras) return null;
    return implode(' ', array_map(fn($w) => '+' . $w . '*', $palavras));
}
