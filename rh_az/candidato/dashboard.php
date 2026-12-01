<?php
require_once __DIR__ . '/../config/auth.php';
exigirLoginCandidato();
$pdo = getConexao();
$id = (int)$_SESSION['candidato_id'];

function contar(PDO $pdo, string $where, int $id): int
{
    $s = $pdo->prepare("SELECT COUNT(*) FROM candidaturas WHERE id_candidato = :id $where");
    $s->execute([':id' => $id]);
    return (int)$s->fetchColumn();
}
$total      = contar($pdo, '', $id);
$aprovadas  = contar($pdo, "AND estado = 'aprovado'", $id);
$analise    = contar($pdo, "AND estado IN ('submetida','em_analise','pre_selecionado','entrevista')", $id);
$reprovadas = contar($pdo, "AND estado = 'reprovado'", $id);

$recentes = $pdo->prepare(
    'SELECT c.estado, c.data_candidatura, v.titulo FROM candidaturas c
     JOIN vagas v ON v.id_vaga = c.id_vaga WHERE c.id_candidato = :id
     ORDER BY c.data_candidatura DESC LIMIT 5'
);
$recentes->execute([':id' => $id]);

$prox = $pdo->prepare(
    "SELECT e.*, v.titulo FROM entrevistas e
     JOIN candidaturas c ON c.id_candidatura = e.id_candidatura JOIN vagas v ON v.id_vaga = c.id_vaga
     WHERE c.id_candidato = :id AND e.estado IN ('agendada','confirmada','reagendamento_solicitado') AND e.data_hora >= NOW()
     ORDER BY e.data_hora ASC LIMIT 1"
);
$prox->execute([':id' => $id]);
$proxima = $prox->fetch();

$rej = $pdo->prepare("SELECT COUNT(*) FROM documentos_candidatura WHERE id_candidato = :id AND estado_validacao = 'rejeitado'");
$rej->execute([':id' => $id]);
$docsRejeitados = (int)$rej->fetchColumn();

$not = $pdo->prepare('SELECT * FROM notificacoes WHERE id_candidato = :id AND lida = 0 ORDER BY data_criacao DESC LIMIT 3');
$not->execute([':id' => $id]);
$notificacoes = $not->fetchAll();

$ev = $pdo->prepare('SELECT email_verificado FROM candidatos WHERE id_candidato = :id');
$ev->execute([':id' => $id]);
$emailPorConfirmar = MAIL_ATIVO && !(int)$ev->fetchColumn();
?>
<!DOCTYPE html>
<html lang="pt">
<head><meta charset="UTF-8"><title>Meu Painel — RH AZ</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="stylesheet" href="<?= BASE_URL ?>assets/css/estilo.css?v=<?= versaoAsset('assets/css/estilo.css') ?>">
<link rel="icon" type="image/png" href="<?= BASE_URL ?>assets/img/favicon.png"></head>
<body>
<div class="layout">
<?php include __DIR__ . '/../includes/sidebar_candidato.php'; ?>
<main class="conteudo">
    <div class="topbar">
        <h2>Olá, <?= e($_SESSION['candidato_nome']) ?> 👋</h2>
        <div class="perfil-topo"><div class="avatar"><?= e(mb_strtoupper(mb_substr($_SESSION['candidato_nome'], 0, 1))) ?></div></div>
    </div>

    <?= mostrarFlash() ?>
    <?php if ($emailPorConfirmar): ?>
        <div class="aviso">✉️ Confirme o seu e-mail para poder candidatar-se. Verifique a caixa de entrada (e o spam).
            <form method="POST" action="reenviar_verificacao.php" style="display:inline;"><?= csrf_campo() ?><button class="link-btn">Reenviar e-mail</button></form></div>
    <?php endif; ?>
    <?php if ($docsRejeitados > 0): ?>
        <div class="aviso">⚠️ Tem <strong><?= $docsRejeitados ?></strong> documento(s) rejeitado(s) que precisam de ser substituídos. <a href="minhas_candidaturas.php"><u>Corrigir agora</u></a></div>
    <?php endif; ?>
    <?php if ($proxima): ?>
        <div class="painel destaque-azul" style="border-left:5px solid var(--azul-3);">
            <h3>📅 Próxima entrevista</h3>
            <p><strong><?= e($proxima['titulo']) ?></strong> — <?= e(dataPT($proxima['data_hora'])) ?> (<?= e(ucfirst($proxima['tipo'])) ?>) <?= selo($proxima['estado']) ?></p>
            <a class="btn-sec" href="entrevistas.php">Ver detalhes e confirmar</a>
        </div>
    <?php endif; ?>

    <div class="grid-cards">
        <div class="card destaque-azul"><div class="valor"><?= $total ?></div><div class="rotulo">Total de Candidaturas</div></div>
        <div class="card destaque-amarelo"><div class="valor"><?= $analise ?></div><div class="rotulo">Em Análise</div></div>
        <div class="card destaque-verde"><div class="valor"><?= $aprovadas ?></div><div class="rotulo">Aprovadas</div></div>
        <div class="card destaque-vermelho"><div class="valor"><?= $reprovadas ?></div><div class="rotulo">Não Aprovadas</div></div>
    </div>

    <?php if ($notificacoes): ?>
    <div class="painel">
        <h3>🔔 Novidades</h3>
        <?php foreach ($notificacoes as $n): ?>
        <div class="notif nova"><strong><?= e($n['titulo']) ?></strong><br><?= e($n['mensagem']) ?> <small>(<?= e(dataPT($n['data_criacao'])) ?>)</small></div>
        <?php endforeach; ?>
        <p style="margin-top:10px;"><a href="notificacoes.php">Ver todas →</a></p>
    </div>
    <?php endif; ?>

    <div class="painel">
        <h3>Candidaturas Recentes</h3>
        <table class="tabela-dados">
            <tr><th>Vaga</th><th>Data</th><th>Estado</th></tr>
            <?php foreach ($recentes as $r): ?>
            <tr><td><?= e($r['titulo']) ?></td><td><?= dataPT($r['data_candidatura'], false) ?></td><td><?= selo($r['estado']) ?></td></tr>
            <?php endforeach; ?>
        </table>
        <p style="margin-top:14px;"><a href="minhas_candidaturas.php">Ver todas as candidaturas →</a></p>
    </div>
</main>
</div>
</body>
</html>
