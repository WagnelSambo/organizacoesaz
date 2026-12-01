<?php
require_once __DIR__ . '/../config/auth.php';
exigirLoginCandidato();
$pdo = getConexao();
$idCandidato = (int)$_SESSION['candidato_id'];
$idCandidatura = (int)($_GET['id'] ?? 0);

$s = $pdo->prepare(
    'SELECT c.*, v.titulo, v.documentos_obrigatorios FROM candidaturas c
     JOIN vagas v ON v.id_vaga = c.id_vaga
     WHERE c.id_candidatura = :id AND c.id_candidato = :cd'
);
$s->execute([':id' => $idCandidatura, ':cd' => $idCandidato]);
$cand = $s->fetch();
if (!$cand) { http_response_code(404); die('Candidatura não encontrada.'); }

$editavel = !in_array($cand['estado'], ESTADOS_FINAIS, true);
$obrigatorios = documentosObrigatorios($cand['documentos_obrigatorios']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (postExcedeuLimite()) {
        flash('erro', 'O ficheiro excede o limite do servidor (máx. 5 MB).');
        redirecionar('candidatura_docs.php?id=' . $idCandidatura);
    }
    csrf_validar();
    if (!$editavel) {
        flash('erro', 'Esta candidatura já foi concluída; não é possível alterar documentos.');
        redirecionar('candidatura_docs.php?id=' . $idCandidatura);
    }
    $acao = $_POST['acao'] ?? '';

    if ($acao === 'enviar') {
        $tipo = $_POST['tipo'] ?? 'outro';
        if (!is_string($tipo) || !isset(DOC_TIPOS[$tipo])) $tipo = 'outro';
        $f = $_FILES['ficheiro'] ?? null;
        if (uploadSemFicheiro($f)) {
            flash('erro', 'Selecione um ficheiro para enviar.');
        } else {
            $up = processarUpload($f, UPLOAD_DOC_DIR);
            if (!$up['ok']) {
                flash('erro', $up['erro']);
            } else {
                // Um novo envio substitui documentos do mesmo tipo que tenham sido rejeitados
                $rej = $pdo->prepare("SELECT id_documento, ficheiro FROM documentos_candidatura
                                      WHERE id_candidatura=:c AND tipo=:t AND estado_validacao='rejeitado'");
                $rej->execute([':c' => $idCandidatura, ':t' => $tipo]);
                foreach ($rej->fetchAll() as $antigo) {
                    $pdo->prepare('DELETE FROM documentos_candidatura WHERE id_documento=:id')->execute([':id' => $antigo['id_documento']]);
                    apagarFicheiro(UPLOAD_DOC_DIR, $antigo['ficheiro']);
                }
                $desc = $_POST['descricao'] ?? '';
                inserirDocumento($pdo, $idCandidatura, $idCandidato, $tipo, is_string($desc) ? texto($desc) : '', $up);
                notificarEquipa($pdo, 'Novo documento recebido',
                    $_SESSION['candidato_nome'] . ' enviou "' . rotuloDoc($tipo) . '" (vaga: ' . $cand['titulo'] . ').',
                    'admin/candidatura_ver.php?id=' . $idCandidatura);
                flash('sucesso', 'Documento enviado com sucesso. Ficará pendente de validação pela equipa de RH.');
            }
        }
    } elseif ($acao === 'remover') {
        $idDoc = (int)($_POST['id_documento'] ?? 0);
        $d = $pdo->prepare('SELECT * FROM documentos_candidatura WHERE id_documento=:id AND id_candidatura=:c AND id_candidato=:cd');
        $d->execute([':id' => $idDoc, ':c' => $idCandidatura, ':cd' => $idCandidato]);
        $doc = $d->fetch();
        if (!$doc) {
            flash('erro', 'Documento não encontrado.');
        } elseif ($doc['estado_validacao'] === 'validado') {
            flash('erro', 'Documentos já validados pela equipa de RH não podem ser removidos.');
        } else {
            $pdo->prepare('DELETE FROM documentos_candidatura WHERE id_documento=:id')->execute([':id' => $idDoc]);
            apagarFicheiro(UPLOAD_DOC_DIR, $doc['ficheiro']);
            flash('sucesso', 'Documento removido.');
        }
    }
    redirecionar('candidatura_docs.php?id=' . $idCandidatura);
}

$docs = $pdo->prepare('SELECT * FROM documentos_candidatura WHERE id_candidatura = :c ORDER BY data_upload DESC');
$docs->execute([':c' => $idCandidatura]);
$docs = $docs->fetchAll();

// Obrigatórios ainda em falta (sem nenhum documento válido ou pendente desse tipo)
$tiposEntregues = [];
foreach ($docs as $d) { if ($d['estado_validacao'] !== 'rejeitado') $tiposEntregues[$d['tipo']] = true; }
$emFalta = array_values(array_filter($obrigatorios, fn($t) => empty($tiposEntregues[$t])));
?>
<!DOCTYPE html>
<html lang="pt">
<head><meta charset="UTF-8"><title>Documentos — RH AZ</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="stylesheet" href="<?= BASE_URL ?>assets/css/estilo.css?v=<?= versaoAsset('assets/css/estilo.css') ?>">
<link rel="icon" type="image/png" href="<?= BASE_URL ?>assets/img/favicon.png"></head>
<body>
<div class="layout">
<?php include __DIR__ . '/../includes/sidebar_candidato.php'; ?>
<main class="conteudo">
    <div class="topbar"><h2>Documentos — <?= e($cand['titulo']) ?></h2><a class="btn-sec" href="minhas_candidaturas.php">← Voltar</a></div>
    <?= mostrarFlash() ?>
    <?php if ($emFalta): ?>
        <div class="aviso"><strong>Documentos em falta:</strong> <?= e(implode(', ', array_map(fn($t) => rotuloDoc($t), $emFalta))) ?>.</div>
    <?php endif; ?>

    <div class="grid-2">
        <div class="painel">
            <h3>Documentos enviados</h3>
            <?php if (empty($docs)): ?><p class="ajuda">Ainda não enviou documentos.</p><?php endif; ?>
            <?php foreach ($docs as $d): ?>
            <div class="doc-linha">
                <div class="info">
                    <strong><?= e(rotuloDoc($d['tipo'])) ?><?= $d['descricao'] ? ' — ' . e($d['descricao']) : '' ?></strong>
                    <span><?= e($d['nome_original']) ?> · <?= formatarTamanho((int)$d['tamanho']) ?> · <?= dataPT($d['data_upload']) ?></span>
                    <?php if ($d['estado_validacao'] === 'rejeitado' && $d['observacao']): ?>
                        <div class="obs-rejeicao">Motivo: <?= e($d['observacao']) ?> — envie uma nova versão.</div>
                    <?php endif; ?>
                </div>
                <div>
                    <?= selo($d['estado_validacao']) ?>
                    <a class="link-btn" href="../download.php?t=doc&id=<?= (int)$d['id_documento'] ?>" target="_blank">Ver</a>
                    <?php if ($editavel && $d['estado_validacao'] !== 'validado'): ?>
                    <form method="POST" style="display:inline" onsubmit="return confirm('Remover este documento?')">
                        <?= csrf_campo() ?><input type="hidden" name="acao" value="remover">
                        <input type="hidden" name="id_documento" value="<?= (int)$d['id_documento'] ?>">
                        <button class="link-btn reprovar">Remover</button>
                    </form>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <div class="painel">
            <h3>Enviar novo documento</h3>
            <?php if (!$editavel): ?>
                <p class="ajuda">Esta candidatura está concluída — não é possível enviar mais documentos.</p>
            <?php else: ?>
            <form method="POST" enctype="multipart/form-data">
                <?= csrf_campo() ?><input type="hidden" name="acao" value="enviar">
                <div class="campo"><label>Tipo de documento</label>
                    <select name="tipo">
                        <?php foreach (DOC_TIPOS as $k => $rotulo): ?>
                        <option value="<?= e($k) ?>" <?= ($emFalta[0] ?? '') === $k ? 'selected' : '' ?>><?= e($rotulo) ?></option>
                        <?php endforeach; ?>
                    </select></div>
                <div class="campo"><label>Descrição (opcional)</label><input type="text" name="descricao" maxlength="120"></div>
                <div class="campo"><label>Ficheiro</label><input type="file" name="ficheiro" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx" required>
                    <small>PDF, JPG, PNG, DOC ou DOCX — máx. 5 MB</small></div>
                <button class="btn-largo" type="submit">Enviar documento</button>
            </form>
            <?php endif; ?>
        </div>
    </div>
</main>
</div>
</body>
</html>
