<?php
require_once __DIR__ . '/../config/auth.php';
exigirLoginCandidato();
$pdo = getConexao();
$idVaga = (int)($_GET['vaga'] ?? 0);
$idCandidato = (int)$_SESSION['candidato_id'];
$erro = '';

$stmtVaga = $pdo->prepare(
    "SELECT v.*, d.nome AS departamento FROM vagas v
     JOIN departamentos d ON d.id_departamento = v.id_departamento
     WHERE v.id_vaga = :id AND v.estado = 'publicada' AND v.data_limite >= CURDATE()"
);
$stmtVaga->execute([':id' => $idVaga]);
$vaga = $stmtVaga->fetch();
if (!$vaga) { die('Vaga não encontrada ou o prazo de candidatura já terminou.'); }

$obrigatorios = documentosObrigatorios($vaga['documentos_obrigatorios']);

$q = $pdo->prepare('SELECT id_candidatura FROM candidaturas WHERE id_candidato = :c AND id_vaga = :v');
$q->execute([':c' => $idCandidato, ':v' => $idVaga]);
$jaCandidatou = (bool)$q->fetch();

$q = $pdo->prepare('SELECT curriculo_pdf FROM candidatos WHERE id_candidato = :c');
$q->execute([':c' => $idCandidato]);
$cvPerfil = $q->fetchColumn();
$temCvPerfil = $cvPerfil && is_file(UPLOAD_CV_DIR . basename($cvPerfil));

$q = $pdo->prepare('SELECT email_verificado FROM candidatos WHERE id_candidato = :c');
$q->execute([':c' => $idCandidato]);
$bloqueadoVerificacao = MAIL_ATIVO && !(int)$q->fetchColumn();   // com e-mail ativo, exige endereço confirmado

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$jaCandidatou && !$bloqueadoVerificacao) {
    if (postExcedeuLimite()) {
        $erro = 'Os ficheiros enviados excedem o limite do servidor. Reduza o tamanho (máx. 5 MB por ficheiro).';
    } else {
        csrf_validar();
        $carta = texto($_POST['carta_apresentacao'] ?? '');
        $itens = [];

        // 1) Documentos obrigatórios da vaga
        foreach ($obrigatorios as $tipo) {
            $f = $_FILES['doc_' . $tipo] ?? null;
            if (uploadSemFicheiro($f)) {
                if ($tipo === 'curriculo' && $temCvPerfil) { $itens[] = ['tipo' => $tipo, 'perfil' => true]; continue; }
                $erro = 'Anexe o documento obrigatório: ' . rotuloDoc($tipo) . '.';
                break;
            }
            $itens[] = ['tipo' => $tipo, 'file' => $f];
        }

        // 2) Documentos adicionais (até 2)
        if (!$erro) {
            for ($i = 0; $i < 2; $i++) {
                $f = ficheiroPorIndice('extra_ficheiro', $i);
                if (uploadSemFicheiro($f)) continue;
                $t = $_POST['extra_tipo'][$i] ?? 'outro';
                if (!is_string($t) || !isset(DOC_TIPOS[$t])) $t = 'outro';
                $d = $_POST['extra_descricao'][$i] ?? '';
                $itens[] = ['tipo' => $t, 'file' => $f, 'descricao' => is_string($d) ? texto($d) : ''];
            }
        }

        if (!$erro) {
            $movidos = [];
            try {
                $pdo->beginTransaction();
                $pdo->prepare('INSERT INTO candidaturas (id_candidato, id_vaga, carta_apresentacao) VALUES (:c,:v,:carta)')
                    ->execute([':c' => $idCandidato, ':v' => $idVaga, ':carta' => $carta]);
                $idCandidatura = (int)$pdo->lastInsertId();

                foreach ($itens as $it) {
                    if (!empty($it['perfil'])) {
                        if (!is_dir(UPLOAD_DOC_DIR)) mkdir(UPLOAD_DOC_DIR, 0755, true);
                        $novo = bin2hex(random_bytes(16)) . '.pdf';
                        $origem = UPLOAD_CV_DIR . basename($cvPerfil);
                        if (!copy($origem, UPLOAD_DOC_DIR . $novo)) throw new RuntimeException('Não foi possível copiar o CV do perfil.');
                        $movidos[] = $novo;
                        $up = ['nome_original' => 'Curriculo_do_perfil.pdf', 'ficheiro' => $novo, 'mime' => 'application/pdf', 'tamanho' => filesize($origem)];
                    } else {
                        $up = processarUpload($it['file'], UPLOAD_DOC_DIR);
                        if (!$up['ok']) throw new RuntimeException(rotuloDoc($it['tipo']) . ': ' . $up['erro']);
                        $movidos[] = $up['ficheiro'];
                    }
                    inserirDocumento($pdo, $idCandidatura, $idCandidato, $it['tipo'], $it['descricao'] ?? null, $up);
                }

                registarHistorico($pdo, $idCandidatura, null, null, 'submetida', 'Candidatura submetida pelo candidato');
                notificarCandidato($pdo, $idCandidato, 'Candidatura recebida',
                    'Recebemos a sua candidatura à vaga "' . $vaga['titulo'] . '". Acompanhe o estado e os documentos na sua área.',
                    'candidato/minhas_candidaturas.php');
                notificarEquipa($pdo, 'Nova candidatura',
                    $_SESSION['candidato_nome'] . ' candidatou-se à vaga "' . $vaga['titulo'] . '".',
                    'admin/candidatura_ver.php?id=' . $idCandidatura);
                $pdo->commit();
                flash('sucesso', 'Candidatura submetida com sucesso! Acompanhe o estado e os seus documentos abaixo.');
                redirecionar('minhas_candidaturas.php');
            } catch (Throwable $ex) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                foreach ($movidos as $m) apagarFicheiro(UPLOAD_DOC_DIR, $m);
                $erro = $ex instanceof RuntimeException ? $ex->getMessage() : 'Não foi possível submeter a candidatura. Tente novamente.';
            }
        }
    }
}
$tipoAceites = 'PDF, JPG, PNG, DOC ou DOCX — máx. 5 MB';
?>
<!DOCTYPE html>
<html lang="pt">
<head><meta charset="UTF-8"><title>Candidatar-me — <?= e($vaga['titulo']) ?></title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="stylesheet" href="<?= BASE_URL ?>assets/css/estilo.css?v=<?= versaoAsset('assets/css/estilo.css') ?>">
<link rel="icon" type="image/png" href="<?= BASE_URL ?>assets/img/favicon.png"></head>
<body>
<div class="layout">
<?php include __DIR__ . '/../includes/sidebar_candidato.php'; ?>
<main class="conteudo">
    <div class="topbar"><h2>Candidatar-me: <?= e($vaga['titulo']) ?></h2></div>
    <div class="painel" style="max-width:760px;">
        <p><strong>Departamento:</strong> <?= e($vaga['departamento']) ?> &nbsp;|&nbsp; <strong>Local:</strong> <?= e($vaga['localizacao']) ?></p>
        <p><strong>Prazo:</strong> <?= dataPT($vaga['data_limite'], false) ?></p>
        <p><strong>Descrição:</strong><br><?= nl2br(e($vaga['descricao'])) ?></p>
        <p><strong>Requisitos:</strong><br><?= nl2br(e($vaga['requisitos'])) ?></p>
        <hr>
        <?php if ($erro): ?><div class="mensagem-erro"><?= e($erro) ?></div><?php endif; ?>
        <?php if ($jaCandidatou): ?>
            <div class="mensagem-sucesso">Já se candidatou a esta vaga. Pode gerir os documentos em "Minhas Candidaturas".</div>
        <?php elseif ($bloqueadoVerificacao): ?>
            <div class="aviso">Para se candidatar, confirme primeiro o seu e-mail. Enviámos-lhe uma ligação de confirmação quando criou a conta.</div>
            <form method="POST" action="reenviar_verificacao.php"><?= csrf_campo() ?><button class="btn-sec" type="submit">Reenviar e-mail de confirmação</button></form>
        <?php else: ?>
        <form method="POST" enctype="multipart/form-data">
            <?= csrf_campo() ?>
            <h3>Documentos obrigatórios</h3>
            <?php if (empty($obrigatorios)): ?><p class="ajuda">Esta vaga não exige documentos obrigatórios.</p><?php endif; ?>
            <?php foreach ($obrigatorios as $tipo): $semFicheiroOk = ($tipo === 'curriculo' && $temCvPerfil); ?>
            <div class="campo">
                <label><?= e(rotuloDoc($tipo)) ?> <?= $semFicheiroOk ? '' : '*' ?></label>
                <input type="file" name="doc_<?= e($tipo) ?>" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx" <?= $semFicheiroOk ? '' : 'required' ?>>
                <small><?= $tipoAceites ?><?= $semFicheiroOk ? ' · Se não anexar, usaremos o CV guardado no seu perfil.' : '' ?></small>
            </div>
            <?php endforeach; ?>

            <h3>Documentos adicionais (opcional)</h3>
            <?php for ($i = 0; $i < 2; $i++): ?>
            <div class="linha-2">
                <div class="campo">
                    <label>Tipo</label>
                    <select name="extra_tipo[<?= $i ?>]">
                        <?php foreach (DOC_TIPOS as $k => $rotulo): ?>
                        <option value="<?= e($k) ?>" <?= $k === 'certificado' ? 'selected' : '' ?>><?= e($rotulo) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="campo"><label>Descrição</label><input type="text" name="extra_descricao[<?= $i ?>]" maxlength="120" placeholder="Ex.: Certificado de Inglês B2"></div>
            </div>
            <div class="campo"><input type="file" name="extra_ficheiro[<?= $i ?>]" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx"></div>
            <?php endfor; ?>

            <div class="campo">
                <label>Carta de Apresentação (opcional)</label>
                <textarea name="carta_apresentacao" rows="5" placeholder="Fale-nos porque é o candidato ideal..."></textarea>
            </div>
            <button type="submit" class="btn-largo">Submeter Candidatura</button>
        </form>
        <?php endif; ?>
    </div>
</main>
</div>
</body>
</html>
