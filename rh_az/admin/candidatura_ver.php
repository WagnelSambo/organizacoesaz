<?php
require_once __DIR__ . '/../config/auth.php';
exigirLoginInterno();
$pdo = getConexao();
$idCandidatura = (int)($_GET['id'] ?? 0);
$idUtil = (int)$_SESSION['utilizador_id'];

$s = $pdo->prepare(
    'SELECT c.*, v.titulo, v.documentos_obrigatorios, d.nome AS departamento, cd.*, c.estado AS estado, c.id_candidato AS id_candidato
     FROM candidaturas c
     JOIN vagas v ON v.id_vaga = c.id_vaga
     JOIN departamentos d ON d.id_departamento = v.id_departamento
     JOIN candidatos cd ON cd.id_candidato = c.id_candidato
     WHERE c.id_candidatura = :id'
);
$s->execute([':id' => $idCandidatura]);
$c = $s->fetch();
if (!$c) { http_response_code(404); die('Candidatura não encontrada.'); }
$idCand = (int)$c['id_candidato'];
$final = in_array($c['estado'], ESTADOS_FINAIS, true);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_validar();
    $acao = $_POST['acao'] ?? '';
    $ret = 'candidatura_ver.php?id=' . $idCandidatura;

    if ($acao === 'estado') {
        $novo = $_POST['novo_estado'] ?? '';
        if (in_array($novo, ['em_analise', 'pre_selecionado', 'aprovado', 'reprovado'], true)
            && alterarEstadoCandidatura($pdo, $idCandidatura, $novo, $idUtil, texto($_POST['nota'] ?? '') ?: null)) {
            flash('sucesso', 'Estado atualizado e candidato notificado.');
        } else {
            flash('erro', 'Não foi possível alterar o estado.');
        }
    } elseif ($acao === 'validar_doc' || $acao === 'rejeitar_doc') {
        $idDoc = (int)($_POST['id_documento'] ?? 0);
        $obs = texto($_POST['observacao'] ?? '');
        $d = $pdo->prepare('SELECT tipo FROM documentos_candidatura WHERE id_documento=:id AND id_candidatura=:c');
        $d->execute([':id' => $idDoc, ':c' => $idCandidatura]);
        $tipoDoc = $d->fetchColumn();
        if (!$tipoDoc) {
            flash('erro', 'Documento não encontrado.');
        } elseif ($acao === 'rejeitar_doc' && $obs === '') {
            flash('erro', 'Indique o motivo da rejeição para que o candidato possa corrigir.');
        } else {
            $novoEstado = $acao === 'validar_doc' ? 'validado' : 'rejeitado';
            $pdo->prepare('UPDATE documentos_candidatura SET estado_validacao=:e, observacao=:o, id_validador=:u, data_validacao=NOW() WHERE id_documento=:id')
                ->execute([':e' => $novoEstado, ':o' => $novoEstado === 'rejeitado' ? mb_substr($obs, 0, 255) : null, ':u' => $idUtil, ':id' => $idDoc]);
            if ($novoEstado === 'rejeitado') {
                notificarCandidato($pdo, $idCand, 'Documento rejeitado',
                    'O documento "' . rotuloDoc($tipoDoc) . '" (vaga: ' . $c['titulo'] . ') foi rejeitado: ' . $obs,
                    'candidato/candidatura_docs.php?id=' . $idCandidatura);
            }
            flash('sucesso', $novoEstado === 'validado' ? 'Documento validado.' : 'Documento rejeitado e candidato notificado.');
        }
    } elseif ($acao === 'avaliacao') {
        $pont = $_POST['pontuacao_triagem'] ?? '';
        if ($pont !== '' && (!is_numeric($pont) || $pont < 0 || $pont > 100)) {
            flash('erro', 'A pontuação deve estar entre 0 e 100.');
        } else {
            $pdo->prepare('UPDATE candidaturas SET pontuacao_triagem=:p, observacoes_admin=:o WHERE id_candidatura=:id')
                ->execute([':p' => $pont === '' ? null : $pont, ':o' => texto($_POST['observacoes_admin'] ?? '') ?: null, ':id' => $idCandidatura]);
            flash('sucesso', 'Avaliação interna guardada.');
        }
    }
    redirecionar($ret);
}

$docs = $pdo->prepare('SELECT * FROM documentos_candidatura WHERE id_candidatura=:c ORDER BY data_upload DESC');
$docs->execute([':c' => $idCandidatura]); $docs = $docs->fetchAll();

$ents = $pdo->prepare('SELECT e.*, u.nome_completo AS entrevistador FROM entrevistas e JOIN utilizadores u ON u.id_utilizador=e.id_entrevistador WHERE e.id_candidatura=:c ORDER BY e.data_hora DESC');
$ents->execute([':c' => $idCandidatura]); $ents = $ents->fetchAll();

$hist = $pdo->prepare('SELECT h.*, u.nome_completo AS autor FROM historico_candidatura h LEFT JOIN utilizadores u ON u.id_utilizador=h.id_utilizador WHERE h.id_candidatura=:c ORDER BY h.data_alteracao DESC, h.id_historico DESC');
$hist->execute([':c' => $idCandidatura]); $hist = $hist->fetchAll();

$exps = $pdo->prepare('SELECT * FROM experiencias_profissionais WHERE id_candidato=:id ORDER BY data_inicio DESC');
$exps->execute([':id' => $idCand]); $exps = $exps->fetchAll();
$forms = $pdo->prepare('SELECT * FROM formacoes_academicas WHERE id_candidato=:id ORDER BY ano_conclusao DESC');
$forms->execute([':id' => $idCand]); $forms = $forms->fetchAll();
$comps = $pdo->prepare('SELECT k.nome, cc.nivel FROM candidato_competencia cc JOIN competencias k ON k.id_competencia=cc.id_competencia WHERE cc.id_candidato=:id ORDER BY k.nome');
$comps->execute([':id' => $idCand]); $comps = $comps->fetchAll();

$obrigatorios = documentosObrigatorios($c['documentos_obrigatorios']);
$estadoPorTipo = [];
foreach ($docs as $d) {
    $atual = $estadoPorTipo[$d['tipo']] ?? null;
    if ($d['estado_validacao'] === 'validado' || $atual === null || ($atual === 'rejeitado' && $d['estado_validacao'] === 'pendente')) {
        $estadoPorTipo[$d['tipo']] = $d['estado_validacao'];
    }
}
?>
<!DOCTYPE html>
<html lang="pt">
<head><meta charset="UTF-8"><title>Candidatura — RH AZ</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="stylesheet" href="<?= BASE_URL ?>assets/css/estilo.css?v=<?= versaoAsset('assets/css/estilo.css') ?>">
<link rel="icon" type="image/png" href="<?= BASE_URL ?>assets/img/favicon.png"></head>
<body>
<div class="layout">
<?php include __DIR__ . '/../includes/sidebar_admin.php'; ?>
<main class="conteudo">
    <div class="topbar"><h2><?= e($c['nome_completo']) ?> — <?= e($c['titulo']) ?></h2>
        <div><a class="btn-sec" href="candidaturas.php">← Candidaturas</a> <a class="btn-sec" href="#" onclick="window.print();return false;">🖨 Imprimir ficha</a></div></div>
    <?= mostrarFlash() ?>

    <div class="grid-2">
        <div class="painel">
            <div style="display:flex;gap:16px;align-items:center;margin-bottom:12px;">
                <?php if ($c['foto']): ?><img class="foto-perfil" src="../download.php?t=foto&id=<?= $idCand ?>" alt="">
                <?php else: ?><div class="foto-placeholder"><?= e(mb_strtoupper(mb_substr($c['nome_completo'], 0, 1))) ?></div><?php endif; ?>
                <div><h3 style="margin:0"><?= e($c['nome_completo']) ?></h3><?= selo($c['estado']) ?>
                    <p class="ajuda">Candidatou-se em <?= dataPT($c['data_candidatura']) ?></p></div>
            </div>
            <p><strong>E-mail:</strong> <?= e($c['email']) ?><br><strong>Telefone:</strong> <?= e($c['telefone']) ?><br>
               <strong>BI:</strong> <?= e($c['numero_bi']) ?> · <strong>Nasc.:</strong> <?= dataPT($c['data_nascimento'], false) ?> · <?= e($c['genero']) ?><br>
               <strong>Localização:</strong> <?= e(implode(', ', array_filter([$c['endereco'], $c['municipio'], $c['provincia']]))) ?: '—' ?><br>
               <strong>Nível académico:</strong> <?= e($c['nivel_academico']) ?><br>
               <strong>Departamento da vaga:</strong> <?= e($c['departamento']) ?></p>
            <?php if ($c['carta_apresentacao']): ?><p><strong>Carta de apresentação:</strong><br><?= nl2br(e($c['carta_apresentacao'])) ?></p><?php endif; ?>
            <?php if ($c['curriculo_pdf']): ?><p><a class="btn-sec" href="../download.php?t=cv&id=<?= $idCand ?>" target="_blank">Ver CV do perfil</a></p><?php endif; ?>
        </div>

        <div class="painel">
            <h3>Decisão</h3>
            <?php if (!$final): ?>
            <form method="POST"><?= csrf_campo() ?><input type="hidden" name="acao" value="estado">
                <div class="campo"><label>Nota para o histórico (opcional)</label><input type="text" name="nota" maxlength="255"></div>
                <button class="link-btn" name="novo_estado" value="em_analise">Em análise</button>
                <button class="link-btn" name="novo_estado" value="pre_selecionado">Pré-selecionar</button>
                <a class="link-btn" href="entrevistas.php?nova=<?= $idCandidatura ?>">Agendar entrevista</a>
                <button class="link-btn aprovar" name="novo_estado" value="aprovado" onclick="return confirm('Aprovar candidato?')">Aprovar</button>
                <button class="link-btn reprovar" name="novo_estado" value="reprovado" onclick="return confirm('Reprovar candidato?')">Reprovar</button>
            </form>
            <?php else: ?><p class="ajuda">Candidatura concluída (<?= e(ROTULOS_ESTADO[$c['estado']]) ?>).</p><?php endif; ?>
            <hr>
            <h3>Avaliação interna</h3>
            <form method="POST"><?= csrf_campo() ?><input type="hidden" name="acao" value="avaliacao">
                <div class="campo"><label>Pontuação de triagem (0–100)</label><input type="number" name="pontuacao_triagem" min="0" max="100" step="0.01" value="<?= e($c['pontuacao_triagem']) ?>"></div>
                <div class="campo"><label>Observações (visíveis só à equipa)</label><textarea name="observacoes_admin" rows="3"><?= e($c['observacoes_admin']) ?></textarea></div>
                <button class="btn-pequeno" type="submit">Guardar avaliação</button>
            </form>
        </div>
    </div>

    <div class="painel">
        <h3>Documentos da candidatura</h3>
        <?php if ($obrigatorios): ?>
        <p class="ajuda">Obrigatórios nesta vaga:
            <?php foreach ($obrigatorios as $t): $st = $estadoPorTipo[$t] ?? null; ?>
                <span class="selo selo-<?= $st === 'validado' ? 'verde' : ($st ? 'amarelo' : 'vermelho') ?>"><?= e(rotuloDoc($t)) ?>: <?= $st ? e(ROTULOS_ESTADO[$st]) : 'em falta' ?></span>
            <?php endforeach; ?></p>
        <?php endif; ?>
        <?php if (empty($docs)): ?><p class="ajuda">O candidato ainda não anexou documentos.</p><?php endif; ?>
        <?php foreach ($docs as $d): ?>
        <div class="doc-linha">
            <div class="info">
                <strong><?= e(rotuloDoc($d['tipo'])) ?><?= $d['descricao'] ? ' — ' . e($d['descricao']) : '' ?></strong>
                <span><?= e($d['nome_original']) ?> · <?= formatarTamanho((int)$d['tamanho']) ?> · <?= dataPT($d['data_upload']) ?></span>
                <?php if ($d['estado_validacao'] === 'rejeitado' && $d['observacao']): ?><div class="obs-rejeicao">Motivo: <?= e($d['observacao']) ?></div><?php endif; ?>
            </div>
            <div>
                <?= selo($d['estado_validacao']) ?>
                <a class="link-btn" href="../download.php?t=doc&id=<?= (int)$d['id_documento'] ?>" target="_blank">Abrir</a>
                <?php if ($d['estado_validacao'] !== 'validado'): ?>
                <form method="POST" style="display:inline"><?= csrf_campo() ?><input type="hidden" name="acao" value="validar_doc"><input type="hidden" name="id_documento" value="<?= (int)$d['id_documento'] ?>"><button class="link-btn aprovar">Validar</button></form>
                <?php endif; ?>
                <?php if ($d['estado_validacao'] !== 'rejeitado'): ?>
                <details class="inline-form"><summary>Rejeitar</summary><div class="conteudo-details">
                    <form method="POST"><?= csrf_campo() ?><input type="hidden" name="acao" value="rejeitar_doc"><input type="hidden" name="id_documento" value="<?= (int)$d['id_documento'] ?>">
                        <div class="campo"><label>Motivo (será enviado ao candidato)</label><input type="text" name="observacao" maxlength="255" required></div>
                        <button class="btn-pequeno" type="submit">Rejeitar documento</button></form></div></details>
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <div class="grid-2">
        <div class="painel">
            <h3>Entrevistas</h3>
            <?php if (empty($ents)): ?><p class="ajuda">Sem entrevistas marcadas.</p><?php endif; ?>
            <?php foreach ($ents as $en): ?>
            <div class="doc-linha"><div class="info"><strong><?= e(dataPT($en['data_hora'])) ?> · <?= e(ucfirst($en['tipo'])) ?> · <?= (int)$en['duracao_min'] ?> min</strong>
                <span><?= e($en['local_modalidade']) ?> · <?= e($en['entrevistador']) ?></span>
                <?php if ($en['parecer']): ?><span>Parecer: <?= e($en['parecer']) ?><?= $en['pontuacao'] ? ' (' . (int)$en['pontuacao'] . '/10)' : '' ?></span><?php endif; ?></div>
                <div><?= selo($en['estado']) ?> <a class="link-btn" href="entrevistas.php?editar=<?= (int)$en['id_entrevista'] ?>">Gerir</a></div></div>
            <?php endforeach; ?>
            <?php if (!$final): ?><p style="margin-top:10px;"><a class="btn-pequeno" href="entrevistas.php?nova=<?= $idCandidatura ?>">+ Agendar entrevista</a></p><?php endif; ?>
        </div>
        <div class="painel">
            <h3>Histórico do processo</h3>
            <ul class="timeline">
                <?php foreach ($hist as $h): ?>
                <li><strong><?= e(ROTULOS_ESTADO[$h['estado_novo']] ?? $h['estado_novo']) ?></strong>
                    <?php if ($h['estado_anterior']): ?>(de <?= e(ROTULOS_ESTADO[$h['estado_anterior']] ?? $h['estado_anterior']) ?>)<?php endif; ?>
                    <small><?= e(dataPT($h['data_alteracao'])) ?> · <?= e($h['autor'] ?? 'Candidato') ?><?= $h['nota'] ? ' · ' . e($h['nota']) : '' ?></small></li>
                <?php endforeach; ?>
                <?php if (empty($hist)): ?><li>Sem registos.</li><?php endif; ?>
            </ul>
        </div>
    </div>

    <div class="painel">
        <h3>Perfil profissional</h3>
        <div class="grid-2">
            <div><strong>Experiência</strong>
                <?php foreach ($exps as $x): ?><p><?= e($x['cargo']) ?> — <?= e($x['empresa']) ?><br><small><?= dataPT($x['data_inicio'], false) ?> a <?= $x['data_fim'] ? dataPT($x['data_fim'], false) : 'atualidade' ?></small></p><?php endforeach; ?>
                <?php if (empty($exps)): ?><p class="ajuda">Não preenchida.</p><?php endif; ?></div>
            <div><strong>Formação</strong>
                <?php foreach ($forms as $f): ?><p><?= e($f['curso']) ?> (<?= e($f['grau']) ?>)<br><small><?= e($f['instituicao']) ?> · <?= (int)$f['ano_conclusao'] ?></small></p><?php endforeach; ?>
                <?php if (empty($forms)): ?><p class="ajuda">Não preenchida.</p><?php endif; ?>
                <strong>Competências</strong>
                <p><?php foreach ($comps as $k): ?><span class="selo selo-azul"><?= e($k['nome']) ?> · <?= e($k['nivel']) ?></span> <?php endforeach; ?>
                <?php if (empty($comps)): ?><span class="ajuda">Não preenchidas.</span><?php endif; ?></p></div>
        </div>
    </div>
</main>
</div>
</body>
</html>
