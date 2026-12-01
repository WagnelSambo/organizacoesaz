<?php
// Entrega segura de ficheiros enviados (documentos, CV, fotografia).
// t = doc | cv | foto ; id = identificador correspondente
require_once __DIR__ . '/config/auth.php';

$interno   = !empty($_SESSION['utilizador_id']);
$idCandSes = (int)($_SESSION['candidato_id'] ?? 0);
if (!$interno && !$idCandSes) {
    http_response_code(403);
    exit('Acesso negado.');
}

$tipo = $_GET['t'] ?? '';
$id   = (int)($_GET['id'] ?? 0);
$pdo  = getConexao();
$caminho = $nomeDownload = $mime = null;

if ($tipo === 'doc') {
    $s = $pdo->prepare('SELECT * FROM documentos_candidatura WHERE id_documento = :id');
    $s->execute([':id' => $id]);
    $d = $s->fetch();
    if ($d && ($interno || (int)$d['id_candidato'] === $idCandSes)) {
        $caminho = UPLOAD_DOC_DIR . basename($d['ficheiro']);
        $nomeDownload = $d['nome_original'];
        $mime = $d['mime'];
    }
} elseif ($tipo === 'cv' || $tipo === 'foto') {
    $coluna = $tipo === 'cv' ? 'curriculo_pdf' : 'foto';
    $s = $pdo->prepare("SELECT $coluna AS f FROM candidatos WHERE id_candidato = :id");
    $s->execute([':id' => $id]);
    $f = $s->fetchColumn();
    if ($f && ($interno || $id === $idCandSes)) {
        $caminho = ($tipo === 'cv' ? UPLOAD_CV_DIR : UPLOAD_FOTO_DIR) . basename($f);
        $nomeDownload = $f;
        $ext = strtolower(pathinfo($f, PATHINFO_EXTENSION));
        $mime = ['pdf' => 'application/pdf', 'png' => 'image/png', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg'][$ext] ?? 'application/octet-stream';
    }
}

if (!$caminho || !is_file($caminho)) {
    http_response_code(404);
    exit('Ficheiro não encontrado.');
}

$inline = in_array($mime, ['application/pdf', 'image/png', 'image/jpeg'], true);
header('Content-Type: ' . $mime);
header('Content-Length: ' . filesize($caminho));
header('Content-Disposition: ' . ($inline ? 'inline' : 'attachment') . '; filename="' . rawurlencode($nomeDownload) . '"');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, max-age=0, no-cache');
readfile($caminho);
exit;
