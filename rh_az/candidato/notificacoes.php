<?php
require_once __DIR__ . '/../config/auth.php';
exigirLoginCandidato();
$pdo = getConexao();
$id = (int)$_SESSION['candidato_id'];

$s = $pdo->prepare('SELECT * FROM notificacoes WHERE id_candidato = :id ORDER BY data_criacao DESC, id_notificacao DESC LIMIT 60');
$s->execute([':id' => $id]);
$lista = $s->fetchAll();

// Marca como lidas depois de carregar a lista (as novas continuam destacadas nesta visita)
$pdo->prepare('UPDATE notificacoes SET lida = 1 WHERE id_candidato = :id AND lida = 0')->execute([':id' => $id]);
?>
<!DOCTYPE html>
<html lang="pt">
<head><meta charset="UTF-8"><title>Notificações — RH AZ</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="stylesheet" href="<?= BASE_URL ?>assets/css/estilo.css?v=<?= versaoAsset('assets/css/estilo.css') ?>">
<link rel="icon" type="image/png" href="<?= BASE_URL ?>assets/img/favicon.png"></head>
<body>
<div class="layout">
<?php include __DIR__ . '/../includes/sidebar_candidato.php'; ?>
<main class="conteudo">
    <div class="topbar"><h2>Notificações</h2></div>
    <div class="painel">
        <?php if (empty($lista)): ?><p class="ajuda">Sem notificações.</p><?php endif; ?>
        <?php foreach ($lista as $n): ?>
        <div class="notif <?= $n['lida'] ? '' : 'nova' ?>">
            <strong><?= e($n['titulo']) ?></strong><br>
            <?= e($n['mensagem']) ?>
            <?php if ($n['ligacao']): ?> <a href="<?= e(BASE_URL . $n['ligacao']) ?>">Abrir →</a><?php endif; ?><br>
            <small><?= e(dataPT($n['data_criacao'])) ?></small>
        </div>
        <?php endforeach; ?>
    </div>
</main>
</div>
</body>
</html>
