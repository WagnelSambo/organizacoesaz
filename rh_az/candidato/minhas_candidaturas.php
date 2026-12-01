<?php
require_once __DIR__ . '/../config/auth.php';
exigirLoginCandidato();
$pdo = getConexao();
$idCandidato = (int)$_SESSION['candidato_id'];

// Desistir de uma candidatura
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['acao'] ?? '') === 'desistir') {
    csrf_validar();
    $id = (int)($_POST['id_candidatura'] ?? 0);
    $s = $pdo->prepare('SELECT c.estado, v.titulo FROM candidaturas c JOIN vagas v ON v.id_vaga=c.id_vaga
                        WHERE c.id_candidatura=:id AND c.id_candidato=:cd');
    $s->execute([':id' => $id, ':cd' => $idCandidato]);
    $c = $s->fetch();
    if (!$c) {
        flash('erro', 'Candidatura não encontrada.');
    } elseif (in_array($c['estado'], ESTADOS_FINAIS, true)) {
        flash('erro', 'Esta candidatura já está concluída.');
    } else {
        alterarEstadoCandidatura($pdo, $id, 'desistiu', null, 'Desistência pelo candidato');
        $pdo->prepare("UPDATE entrevistas SET estado='cancelada' WHERE id_candidatura=:id AND estado IN ('agendada','confirmada','reagendamento_solicitado')")
            ->execute([':id' => $id]);
        notificarEquipa($pdo, 'Candidato desistiu',
            $_SESSION['candidato_nome'] . ' desistiu da candidatura à vaga "' . $c['titulo'] . '".',
            'admin/candidatura_ver.php?id=' . $id);
        flash('sucesso', 'Desistência registada.');
    }
    redirecionar('minhas_candidaturas.php');
}

$stmt = $pdo->prepare(
    "SELECT c.*, v.titulo, v.localizacao,
        (SELECT COUNT(*) FROM documentos_candidatura d WHERE d.id_candidatura = c.id_candidatura) AS n_docs,
        (SELECT COUNT(*) FROM documentos_candidatura d WHERE d.id_candidatura = c.id_candidatura AND d.estado_validacao = 'rejeitado') AS n_rejeitados,
        (SELECT MIN(e.data_hora) FROM entrevistas e WHERE e.id_candidatura = c.id_candidatura
            AND e.estado IN ('agendada','confirmada','reagendamento_solicitado') AND e.data_hora >= NOW()) AS proxima_entrevista
     FROM candidaturas c JOIN vagas v ON v.id_vaga = c.id_vaga
     WHERE c.id_candidato = :id ORDER BY c.data_candidatura DESC"
);
$stmt->execute([':id' => $idCandidato]);
$lista = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="pt">
<head><meta charset="UTF-8"><title>Minhas Candidaturas — RH AZ</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="stylesheet" href="<?= BASE_URL ?>assets/css/estilo.css?v=<?= versaoAsset('assets/css/estilo.css') ?>">
<link rel="icon" type="image/png" href="<?= BASE_URL ?>assets/img/favicon.png"></head>
<body>
<div class="layout">
<?php include __DIR__ . '/../includes/sidebar_candidato.php'; ?>
<main class="conteudo">
    <div class="topbar"><h2>Minhas Candidaturas</h2></div>
    <?= mostrarFlash() ?>
    <div class="painel">
        <table class="tabela-dados">
            <tr><th>Vaga</th><th>Data</th><th>Estado</th><th>Documentos</th><th>Entrevista</th><th>Ações</th></tr>
            <?php foreach ($lista as $l): $final = in_array($l['estado'], ESTADOS_FINAIS, true); ?>
            <tr>
                <td><?= e($l['titulo']) ?><br><small><?= e($l['localizacao']) ?></small></td>
                <td><?= dataPT($l['data_candidatura'], false) ?></td>
                <td><?= selo($l['estado']) ?></td>
                <td>
                    <?= (int)$l['n_docs'] ?> enviado(s)
                    <?php if ($l['n_rejeitados'] > 0): ?><br><span class="selo selo-vermelho"><?= (int)$l['n_rejeitados'] ?> a corrigir</span><?php endif; ?>
                </td>
                <td><?= $l['proxima_entrevista'] ? e(dataPT($l['proxima_entrevista'])) : '—' ?></td>
                <td class="acoes">
                    <a class="ver" href="candidatura_docs.php?id=<?= (int)$l['id_candidatura'] ?>">Documentos</a>
                    <?php if ($l['proxima_entrevista']): ?><a class="ver" href="entrevistas.php">Entrevista</a><?php endif; ?>
                    <?php if (!$final): ?>
                    <form method="POST" style="display:inline" onsubmit="return confirm('Tem a certeza que deseja desistir desta candidatura?')">
                        <?= csrf_campo() ?><input type="hidden" name="acao" value="desistir">
                        <input type="hidden" name="id_candidatura" value="<?= (int)$l['id_candidatura'] ?>">
                        <button class="link-btn reprovar">Desistir</button>
                    </form>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($lista)): ?><tr><td colspan="6">Ainda não submeteu nenhuma candidatura. <a href="vagas_disponiveis.php">Ver vagas</a></td></tr><?php endif; ?>
        </table>
    </div>
</main>
</div>
</body>
</html>
