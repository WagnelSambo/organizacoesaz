<?php
require_once __DIR__ . '/../config/auth.php';
exigirLoginInterno();
$pdo = getConexao();
$idUtil = (int)$_SESSION['utilizador_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['acao'] ?? '') === 'ler_notificacoes') {
    csrf_validar();
    $pdo->prepare('UPDATE notificacoes SET lida = 1 WHERE id_utilizador = :id')->execute([':id' => $idUtil]);
    redirecionar('dashboard.php');
}

$totalVagas        = $pdo->query("SELECT COUNT(*) FROM vagas WHERE estado='publicada'")->fetchColumn();
$totalCandidatos   = $pdo->query('SELECT COUNT(*) FROM candidatos')->fetchColumn();
$totalCandidaturas = $pdo->query('SELECT COUNT(*) FROM candidaturas')->fetchColumn();
$emAnalise         = $pdo->query("SELECT COUNT(*) FROM candidaturas WHERE estado IN ('submetida','em_analise','pre_selecionado','entrevista')")->fetchColumn();
$aprovados         = $pdo->query("SELECT COUNT(*) FROM candidaturas WHERE estado='aprovado'")->fetchColumn();
$reprovados        = $pdo->query("SELECT COUNT(*) FROM candidaturas WHERE estado='reprovado'")->fetchColumn();
$docsPendentes     = $pdo->query("SELECT COUNT(*) FROM documentos_candidatura WHERE estado_validacao='pendente'")->fetchColumn();
$entrevistasHoje   = $pdo->query("SELECT COUNT(*) FROM entrevistas WHERE DATE(data_hora)=CURDATE() AND estado IN ('agendada','confirmada','reagendamento_solicitado')")->fetchColumn();
$pedidosReag       = $pdo->query("SELECT COUNT(*) FROM entrevistas WHERE estado='reagendamento_solicitado'")->fetchColumn();

$porDepartamento = $pdo->query(
    "SELECT d.nome, COUNT(v.id_vaga) AS total FROM departamentos d
     LEFT JOIN vagas v ON v.id_departamento = d.id_departamento AND v.estado='publicada'
     GROUP BY d.nome"
)->fetchAll();

$funil = array_fill_keys(ESTADOS_CANDIDATURA, 0);
foreach ($pdo->query('SELECT estado, COUNT(*) AS n FROM candidaturas GROUP BY estado')->fetchAll() as $r) { $funil[$r['estado']] = (int)$r['n']; }
$maxFunil = max(1, max($funil));
$topVagas = $pdo->query(
    "SELECT v.titulo, COUNT(c.id_candidatura) AS n FROM vagas v
     LEFT JOIN candidaturas c ON c.id_vaga = v.id_vaga GROUP BY v.id_vaga, v.titulo ORDER BY n DESC LIMIT 5"
)->fetchAll();

$ultimasCandidaturas = $pdo->query(
    "SELECT c.id_candidatura, c.data_candidatura, c.estado, cd.nome_completo, v.titulo
     FROM candidaturas c
     JOIN candidatos cd ON cd.id_candidato = c.id_candidato
     JOIN vagas v ON v.id_vaga = c.id_vaga
     ORDER BY c.data_candidatura DESC LIMIT 8"
)->fetchAll();

$proximasEntrevistas = $pdo->query(
    "SELECT e.*, cd.nome_completo AS candidato, v.titulo, c.id_candidatura FROM entrevistas e
     JOIN candidaturas c ON c.id_candidatura = e.id_candidatura
     JOIN candidatos cd ON cd.id_candidato = c.id_candidato JOIN vagas v ON v.id_vaga = c.id_vaga
     WHERE e.data_hora >= NOW() AND e.estado IN ('agendada','confirmada','reagendamento_solicitado')
     ORDER BY e.data_hora ASC LIMIT 6"
)->fetchAll();

$not = $pdo->prepare('SELECT * FROM notificacoes WHERE id_utilizador = :id ORDER BY lida ASC, data_criacao DESC LIMIT 8');
$not->execute([':id' => $idUtil]);
$notificacoes = $not->fetchAll();
?>
<!DOCTYPE html>
<html lang="pt">
<head><meta charset="UTF-8"><title>Dashboard — Administração RH AZ</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="stylesheet" href="<?= BASE_URL ?>assets/css/estilo.css?v=<?= versaoAsset('assets/css/estilo.css') ?>">
<link rel="icon" type="image/png" href="<?= BASE_URL ?>assets/img/favicon.png"></head>
<body>
<div class="layout">
<?php include __DIR__ . '/../includes/sidebar_admin.php'; ?>
<main class="conteudo">
    <div class="topbar">
        <h2>Painel Administrativo</h2>
        <div class="perfil-topo">
            <span><?= e($_SESSION['utilizador_nome']) ?> (<?= e($_SESSION['utilizador_perfil']) ?>)</span>
            <div class="avatar"><?= e(mb_strtoupper(mb_substr($_SESSION['utilizador_nome'], 0, 1))) ?></div>
        </div>
    </div>

    <?php if ($docsPendentes > 0 || $pedidosReag > 0): ?>
    <div class="aviso">
        <?php if ($docsPendentes > 0): ?>📎 <strong><?= (int)$docsPendentes ?></strong> documento(s) por validar. <?php endif; ?>
        <?php if ($pedidosReag > 0): ?>🔁 <strong><?= (int)$pedidosReag ?></strong> pedido(s) de reagendamento. <a href="entrevistas.php"><u>Ver agenda</u></a><?php endif; ?>
    </div>
    <?php endif; ?>

    <div class="grid-cards">
        <div class="card destaque-azul"><div class="valor"><?= $totalVagas ?></div><div class="rotulo">Vagas Publicadas</div></div>
        <div class="card destaque-dourado"><div class="valor"><?= $totalCandidatos ?></div><div class="rotulo">Candidatos Registados</div></div>
        <div class="card destaque-amarelo"><div class="valor"><?= $emAnalise ?></div><div class="rotulo">Candidaturas em Análise</div></div>
        <div class="card destaque-verde"><div class="valor"><?= $aprovados ?></div><div class="rotulo">Aprovados</div></div>
        <div class="card destaque-vermelho"><div class="valor"><?= $reprovados ?></div><div class="rotulo">Reprovados</div></div>
        <div class="card destaque-azul"><div class="valor"><?= $totalCandidaturas ?></div><div class="rotulo">Total de Candidaturas</div></div>
        <div class="card destaque-amarelo"><div class="valor"><?= $entrevistasHoje ?></div><div class="rotulo">Entrevistas Hoje</div></div>
        <div class="card destaque-dourado"><div class="valor"><?= $docsPendentes ?></div><div class="rotulo">Documentos por Validar</div></div>
    </div>

    <div class="grid-2">
        <div class="painel">
            <h3>📅 Próximas entrevistas</h3>
            <?php foreach ($proximasEntrevistas as $en): ?>
            <div class="doc-linha"><div class="info"><strong><?= e($en['candidato']) ?></strong><span><?= e($en['titulo']) ?> · <?= e(dataPT($en['data_hora'])) ?> · <?= e(ucfirst($en['tipo'])) ?></span></div><?= selo($en['estado']) ?></div>
            <?php endforeach; ?>
            <?php if (empty($proximasEntrevistas)): ?><p class="ajuda">Sem entrevistas agendadas.</p><?php endif; ?>
            <p style="margin-top:10px;"><a href="entrevistas.php">Abrir agenda completa →</a></p>
        </div>
        <div class="painel">
            <h3>🔔 Notificações</h3>
            <?php foreach ($notificacoes as $n): ?>
            <div class="notif <?= $n['lida'] ? '' : 'nova' ?>"><strong><?= e($n['titulo']) ?></strong><br><?= e($n['mensagem']) ?>
                <?php if ($n['ligacao']): ?> <a href="<?= e(BASE_URL . $n['ligacao']) ?>">Abrir →</a><?php endif; ?><br><small><?= e(dataPT($n['data_criacao'])) ?></small></div>
            <?php endforeach; ?>
            <?php if (empty($notificacoes)): ?><p class="ajuda">Sem notificações.</p>
            <?php else: ?><form method="POST" style="margin-top:10px;"><?= csrf_campo() ?><input type="hidden" name="acao" value="ler_notificacoes"><button class="btn-sec" type="submit">Marcar todas como lidas</button></form><?php endif; ?>
        </div>
    </div>

    <div class="grid-2">
        <div class="painel">
            <h3>Funil de recrutamento</h3>
            <?php foreach ($funil as $est => $n): ?>
            <div class="funil-linha"><span><?= e(ROTULOS_ESTADO[$est]) ?></span>
                <div class="progresso"><div class="barra-<?= e($est) ?>" style="width:<?= round($n / $maxFunil * 100) ?>%"></div></div><strong><?= $n ?></strong></div>
            <?php endforeach; ?>
        </div>
        <div class="painel">
            <h3>Vagas com mais candidaturas</h3>
            <table class="tabela-dados"><tr><th>Vaga</th><th>Candidaturas</th></tr>
            <?php foreach ($topVagas as $t): ?><tr><td><?= e($t['titulo']) ?></td><td><?= (int)$t['n'] ?></td></tr><?php endforeach; ?>
            <?php if (empty($topVagas)): ?><tr><td colspan="2">Sem dados.</td></tr><?php endif; ?></table>
        </div>
    </div>

    <div class="painel">
        <h3>Vagas Publicadas por Departamento</h3>
        <table class="tabela-dados">
            <tr><th>Departamento</th><th>Vagas Ativas</th></tr>
            <?php foreach ($porDepartamento as $d): ?>
            <tr><td><?= e($d['nome']) ?></td><td><?= (int)$d['total'] ?></td></tr>
            <?php endforeach; ?>
        </table>
    </div>

    <div class="painel">
        <h3>Atividade Recente</h3>
        <table class="tabela-dados">
            <tr><th>Candidato</th><th>Vaga</th><th>Data</th><th>Estado</th></tr>
            <?php foreach ($ultimasCandidaturas as $u): ?>
            <tr>
                <td><a href="candidatura_ver.php?id=<?= (int)$u['id_candidatura'] ?>"><?= e($u['nome_completo']) ?></a></td>
                <td><?= e($u['titulo']) ?></td>
                <td><?= dataPT($u['data_candidatura']) ?></td>
                <td><?= selo($u['estado']) ?></td>
            </tr>
            <?php endforeach; ?>
        </table>
    </div>
</main>
</div>
</body>
</html>
