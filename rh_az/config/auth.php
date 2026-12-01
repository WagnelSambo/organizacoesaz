<?php
require_once __DIR__ . '/database.php';

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
    session_start();
}

require_once __DIR__ . '/../includes/funcoes.php';

/** Restringe o acesso a utilizadores internos (Administrador/Recrutador) */
function exigirLoginInterno(): void
{
    if (empty($_SESSION['utilizador_id'])) {
        header('Location: ' . BASE_URL . 'admin/login.php');
        exit;
    }
}

/** Restringe o acesso apenas ao perfil Administrador */
function exigirAdministrador(): void
{
    exigirLoginInterno();
    if (($_SESSION['utilizador_perfil'] ?? '') !== 'Administrador') {
        http_response_code(403);
        die('Acesso restrito ao Administrador.');
    }
}

/** Restringe o acesso a candidatos autenticados */
function exigirLoginCandidato(): void
{
    if (empty($_SESSION['candidato_id'])) {
        header('Location: ' . BASE_URL . 'candidato/login.php');
        exit;
    }
}

function registarLog(string $tipo, int $idReferencia, string $acao): void
{
    $pdo = getConexao();
    $stmt = $pdo->prepare(
        'INSERT INTO logs_acesso (tipo_utilizador, id_referencia, endereco_ip, acao)
         VALUES (:tipo, :id, :ip, :acao)'
    );
    $stmt->execute([
        ':tipo' => $tipo,
        ':id'   => $idReferencia,
        ':ip'   => $_SERVER['REMOTE_ADDR'] ?? null,
        ':acao' => $acao,
    ]);
}

/**
 * Normaliza texto vindo de formulários. O escape HTML faz-se SEMPRE na saída (e() / htmlspecialchars),
 * por isso aqui só se remove o espaço em excesso — evita a dupla codificação (&amp;amp;).
 */
function limpar(string $valor): string
{
    return trim($valor);
}
