<?php
require_once __DIR__ . '/../config/auth.php';
exigirLoginCandidato();
$pdo = getConexao();
$idCandidato = (int)$_SESSION['candidato_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_validar();
    $idEnt = (int)($_POST['id_entrevista'] ?? 0);
    $acao = $_POST['acao'] ?? '';

    $s = $pdo->prepare(
        'SELECT e.*, v.titulo FROM entrevistas e
         JOIN candidaturas c ON c.id_candidatura = e.id_candidatura
         JOIN vagas v ON v.id_vaga = c.id_vaga
         WHERE e.id_entrevista = :id AND c.id_candidato = :cd'
    );
    $s->execute([':id' => $idEnt, ':cd' => $idCandidato]);
    $en = $s->fetch();

    if (!$en || !in_array($en['estado'], ESTADOS_ENTREVISTA_ATIVOS, true) || strtotime($en['data_hora']) < time()) {
        flash('erro', 'Esta entrevista já não pode ser alterada.');
    } elseif ($acao === 'confirmar') {
        $pdo->prepare("UPDATE entrevistas SET estado='confirmada', nova_data_proposta=NULL, motivo_candidato=NULL WHERE id_entrevista=:id")
            ->execute([':id' => $idEnt]);
        notificarUtilizador($pdo, (int)$en['id_entrevistador'], 'Entrevista confirmada',
            $_SESSION['candidato_nome'] . ' confirmou a entrevista de ' . dataPT($en['data_hora']) . ' (' . $en['titulo'] . ').',
            'admin/entrevistas.php');
        flash('sucesso', 'Presença confirmada. Boa sorte!');
    } elseif ($acao === 'reagendar') {
        $dt = DateTime::createFromFormat('Y-m-d\TH:i', (string)($_POST['nova_data'] ?? ''));
        $motivo = texto($_POST['motivo'] ?? '');
        if (!$dt || $dt->getTimestamp() <= time()) {
            flash('erro', 'Indique uma data e hora futuras para a sua proposta.');
        } elseif ($motivo === '') {
            flash('erro', 'Explique brevemente o motivo do pedido de reagendamento.');
        } else {
            $pdo->prepare("UPDATE entrevistas SET estado='reagendamento_solicitado', nova_data_proposta=:d, motivo_candidato=:m WHERE id_entrevista=:id")
                ->execute([':d' => $dt->format('Y-m-d H:i:s'), ':m' => mb_substr($motivo, 0, 300), ':id' => $idEnt]);
            notificarUtilizador($pdo, (int)$en['id_entrevistador'], 'Pedido de reagendamento',
                $_SESSION['candidato_nome'] . ' pediu para reagendar a entrevista de ' . dataPT($en['data_hora']) . ' para ' . $dt->format('d/m/Y H:i') . '.',
                'admin/entrevistas.php');
            flash('sucesso', 'Pedido enviado. Será notificado(a) quando a equipa responder.');
        }
    }
    redirecionar('entrevistas.php');
}

$s = $pdo->prepare(
    'SELECT e.*, v.titulo, u.nome_completo AS entrevistador
     FROM entrevistas e
     JOIN candidaturas c ON c.id_candidatura = e.id_candidatura
     JOIN vagas v ON v.id_vaga = c.id_vaga
     JOIN utilizadores u ON u.id_utilizador = e.id_entrevistador
     WHERE c.id_candidato = :id ORDER BY e.data_hora ASC'
);
$s->execute([':id' => $idCandidato]);
$todas = $s->fetchAll();
$proximas = $historico = [];
foreach ($todas as $en) {
    if (in_array($en['estado'], ESTADOS_ENTREVISTA_ATIVOS, true) && strtotime($en['data_hora']) >= time()) $proximas[] = $en;
    else $historico[] = $en;
}
$historico = array_reverse($historico);
?>
<!DOCTYPE html>
<html lang="pt">
<head><meta charset="UTF-8"><title>Entrevistas — RH AZ</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="stylesheet" href="<?= BASE_URL ?>assets/css/estilo.css?v=<?= versaoAsset('assets/css/estilo.css') ?>">
<link rel="icon" type="image/png" href="<?= BASE_URL ?>assets/img/favicon.png"></head>
<body>
<div class="layout">
<?php include __DIR__ . '/../includes/sidebar_candidato.php'; ?>
<main class="conteudo">
    <div class="topbar"><h2>As Minhas Entrevistas</h2></div>
    <?= mostrarFlash() ?>

    <div class="painel">
        <h3>Próximas entrevistas</h3>
        <?php if (empty($proximas)): ?><p class="ajuda">Não tem entrevistas agendadas de momento.</p><?php endif; ?>
        <?php foreach ($proximas as $en): ?>
        <div class="doc-linha">
            <div class="info">
                <strong><?= e($en['titulo']) ?></strong>
                <span>📅 <?= e(dataPT($en['data_hora'])) ?> · <?= (int)$en['duracao_min'] ?> min · <?= e(ucfirst($en['tipo'])) ?></span>
                <span>📍 <?= e($en['local_modalidade']) ?> · Entrevistador: <?= e($en['entrevistador']) ?></span>
                <?php if ($en['instrucoes']): ?><span>ℹ️ <?= e($en['instrucoes']) ?></span><?php endif; ?>
                <?php if ($en['estado'] === 'reagendamento_solicitado'): ?>
                    <span>Pediu: <?= e(dataPT($en['nova_data_proposta'])) ?> — a aguardar resposta da equipa.</span>
                <?php endif; ?>
            </div>
            <div>
                <?= selo($en['estado']) ?>
                <a class="link-btn" href="../ics.php?id=<?= (int)$en['id_entrevista'] ?>">Adicionar ao calendário</a>
                <?php if ($en['estado'] === 'agendada'): ?>
                <form method="POST" style="display:inline">
                    <?= csrf_campo() ?><input type="hidden" name="acao" value="confirmar">
                    <input type="hidden" name="id_entrevista" value="<?= (int)$en['id_entrevista'] ?>">
                    <button class="link-btn aprovar">Confirmar presença</button>
                </form>
                <?php endif; ?>
                <?php if (in_array($en['estado'], ['agendada', 'confirmada'], true)): ?>
                <details class="inline-form"><summary>Pedir outro horário</summary>
                    <div class="conteudo-details">
                        <form method="POST">
                            <?= csrf_campo() ?><input type="hidden" name="acao" value="reagendar">
                            <input type="hidden" name="id_entrevista" value="<?= (int)$en['id_entrevista'] ?>">
                            <div class="campo"><label>Data e hora pretendidas</label><input type="datetime-local" name="nova_data" required></div>
                            <div class="campo"><label>Motivo</label><input type="text" name="motivo" maxlength="300" required></div>
                            <button class="btn-pequeno" type="submit">Enviar pedido</button>
                        </form>
                    </div>
                </details>
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <div class="painel">
        <h3>Histórico</h3>
        <table class="tabela-dados">
            <tr><th>Vaga</th><th>Data</th><th>Modalidade</th><th>Estado</th></tr>
            <?php foreach ($historico as $en): ?>
            <tr><td><?= e($en['titulo']) ?></td><td><?= e(dataPT($en['data_hora'])) ?></td><td><?= e(ucfirst($en['tipo'])) ?></td><td><?= selo($en['estado']) ?></td></tr>
            <?php endforeach; ?>
            <?php if (empty($historico)): ?><tr><td colspan="4">Sem histórico.</td></tr><?php endif; ?>
        </table>
    </div>
</main>
</div>
</body>
</html>
