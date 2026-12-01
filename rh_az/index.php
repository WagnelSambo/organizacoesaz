<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/funcoes.php';
$pdo = getConexao();
$vagas = $pdo->query(
    "SELECT v.id_vaga, v.titulo, v.localizacao, v.tipo_contrato, v.regime, v.data_limite, d.nome AS departamento
     FROM vagas v JOIN departamentos d ON d.id_departamento = v.id_departamento
     WHERE v.estado = 'publicada' AND v.data_limite >= CURDATE()
     ORDER BY v.data_publicacao DESC"
)->fetchAll();
?>
<!DOCTYPE html>
<html lang="pt">
<head>
<meta charset="UTF-8">
<title>RH AZ — Recrutamento Online</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="stylesheet" href="<?= BASE_URL ?>assets/css/estilo.css?v=<?= versaoAsset('assets/css/estilo.css') ?>">
<link rel="icon" type="image/png" href="<?= BASE_URL ?>assets/img/favicon.png">
</head>
<body>

<?php include __DIR__ . '/includes/navbar_publica.php'; ?>

<div class="hero">
    <img class="logo-hero" height="88" src="<?= BASE_URL ?>assets/img/logo-claro.png" alt="AZ — Organizações, Prestação de Serviços">
    <h1>Construa a sua carreira na Empresa AZ</h1>
    <p>Candidate-se às nossas vagas em poucos minutos e acompanhe o estado do seu processo de recrutamento em tempo real.</p>
    <a href="candidato/cadastro.php" class="btn btn-dourado">Criar Conta e Candidatar-me</a>
    <a href="candidato/login.php" class="btn btn-outline">Já Tenho Conta</a>
</div>

<div class="conteudo" style="max-width:1100px;margin:0 auto;">
    <div class="topbar"><h2>Vagas Disponíveis</h2></div>
    <div class="grid-cards">
    <?php if (empty($vagas)): ?>
        <p>Não existem vagas publicadas neste momento.</p>
    <?php endif; ?>
    <?php foreach ($vagas as $v): ?>
        <div class="card destaque-azul">
            <h3 style="margin-top:0;"><?= htmlspecialchars($v['titulo']) ?></h3>
            <p class="rotulo">🏢 <?= htmlspecialchars($v['departamento']) ?> &nbsp;|&nbsp; 📍 <?= htmlspecialchars($v['localizacao']) ?></p>
            <p class="rotulo"><?= htmlspecialchars($v['tipo_contrato']) ?> · <?= htmlspecialchars($v['regime']) ?></p>
            <p class="rotulo">Prazo: <?= date('d/m/Y', strtotime($v['data_limite'])) ?></p>
            <a class="btn btn-dourado" style="margin-top:12px;"
               href="candidato/login.php?vaga=<?= $v['id_vaga'] ?>">Candidatar-me</a>
        </div>
    <?php endforeach; ?>
    </div>
</div>

</body>
</html>
