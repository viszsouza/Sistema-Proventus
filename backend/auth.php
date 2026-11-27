<?php
require_once __DIR__ . '/config.php';

const TOKEN_TTL_HORAS = 12;

/** Gera um token de sessão seguro e salva no banco. */
function gerar_token(int $usuarioId): string
{
    $token = bin2hex(random_bytes(32));
    $stmt = db()->prepare(
        'INSERT INTO auth_tokens (usuario_id, token, expira_em) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL ? HOUR))'
    );
    $stmt->execute([$usuarioId, $token, TOKEN_TTL_HORAS]);
    return $token;
}

/** Extrai o token do header Authorization: Bearer <token>. */
function token_da_requisicao(): ?string
{
    $headers = function_exists('getallheaders') ? getallheaders() : [];
    $authHeader = $headers['Authorization']
        ?? $headers['authorization']
        ?? ($_SERVER['HTTP_AUTHORIZATION'] ?? null);

    if (!$authHeader) return null;
    if (preg_match('/Bearer\s+(\S+)/i', $authHeader, $m)) {
        return $m[1];
    }
    return null;
}

/**
 * Exige autenticação válida. Retorna os dados do usuário logado
 * (id, nome, email, perfil) ou encerra a requisição com 401.
 *
 * @param string[] $perfisPermitidos Se informado, restringe o acesso a esses perfis.
 */
function exigir_autenticacao(array $perfisPermitidos = []): array
{
    $token = token_da_requisicao();
    if (!$token) {
        json_error('Token de autenticação ausente.', 401);
    }

    $stmt = db()->prepare(
        'SELECT u.id, u.nome, u.email, u.perfil, u.status
         FROM auth_tokens t
         JOIN usuarios u ON u.id = t.usuario_id
         WHERE t.token = ? AND t.expira_em > NOW()'
    );
    $stmt->execute([$token]);
    $usuario = $stmt->fetch();

    if (!$usuario) {
        json_error('Sessão inválida ou expirada. Faça login novamente.', 401);
    }
    if ($usuario['status'] !== 'Ativo') {
        json_error('Usuário inativo. Contate o administrador.', 403);
    }
    if ($perfisPermitidos && !in_array($usuario['perfil'], $perfisPermitidos, true)) {
        json_error('Você não tem permissão para executar esta ação.', 403);
    }

    return $usuario;
}

/** Registra uma ação no log de auditoria geral. */
function registrar_auditoria(?int $usuarioId, string $acao, ?string $entidade = null, ?int $entidadeId = null): void
{
    $stmt = db()->prepare(
        'INSERT INTO auditoria_log (usuario_id, acao, entidade, entidade_id, ip, user_agent)
         VALUES (?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([
        $usuarioId,
        $acao,
        $entidade,
        $entidadeId,
        $_SERVER['REMOTE_ADDR'] ?? null,
        substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255),
    ]);
}

/** Registra uma alteração no histórico específico de um fornecedor. */
function registrar_historico_fornecedor(
    int $fornecedorId,
    string $tipoAlteracao,
    ?int $usuarioId,
    ?string $campo = null,
    ?string $valorAnterior = null,
    ?string $valorNovo = null
): void {
    $stmt = db()->prepare(
        'INSERT INTO fornecedor_historico (fornecedor_id, tipo_alteracao, campo, valor_anterior, valor_novo, usuario_id)
         VALUES (?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([$fornecedorId, $tipoAlteracao, $campo, $valorAnterior, $valorNovo, $usuarioId]);
}
