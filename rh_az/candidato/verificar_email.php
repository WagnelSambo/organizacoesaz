<?php
require_once __DIR__ . '/../config/auth.php';
$pdo = getConexao();
$token = (string)($_GET['token'] ?? '');
$ok = false;
if ($token !== '' && ctype_xdigit($token)) {
    $s = $pdo->prepare('UPDATE candidatos SET email_verificado = 1, token_verificacao = NULL WHERE token_verificacao = :h');
    $s->execute([':h' => hash('sha256', $token)]);
    $ok = $s->rowCount() === 1;
}
?>
<!DOCTYPE html>
<html lang="pt">
<head><meta charset="UTF-8"><title>Confirmação de e-mail — RH AZ</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="stylesheet" href="<?= BASE_URL ?>assets/css/estilo.css?v=<?= versaoAsset('assets/css/estilo.css') ?>">
<link rel="icon" type="image/png" href="<?= BASE_URL ?>assets/img/favicon.png">
</head>
<body>
<?php include __DIR__ . '/../includes/navbar_publica.php'; ?>
<div class="form-caixa">
    <img class="logo-form" height="62" src="<?= BASE_URL ?>assets/img/logo.png" alt="AZ — Organizações, Prestação de Serviços">
    <h2>Confirmação de e-mail</h2>
    <?php if ($ok): ?>
        <div class="mensagem-sucesso">E-mail confirmado com sucesso! Já pode candidatar-se às vagas.</div>
        <a class="btn-largo" style="display:block;text-align:center;" href="login.php">Entrar</a>
    <?php else: ?>
        <div class="mensagem-erro">Ligação inválida ou já utilizada. Se ainda não confirmou, entre na sua conta e peça um novo e-mail de confirmação.</div>
        <p class="rodape-form"><a href="login.php">Ir para o início de sessão</a></p>
    <?php endif; ?>
</div>
</body>
</html>
