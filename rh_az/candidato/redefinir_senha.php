<?php
require_once __DIR__ . '/../config/auth.php';
$pdo = getConexao();
$token = (string)($_GET['token'] ?? $_POST['token'] ?? '');
$erro = '';

$s = $pdo->prepare('SELECT * FROM recuperacao_senha WHERE token_hash = :h AND usado = 0 AND expira_em > NOW()');
$s->execute([':h' => hash('sha256', $token)]);
$pedido = ctype_xdigit($token) ? $s->fetch() : false;

if ($pedido && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_validar();
    $nova = (string)($_POST['senha'] ?? '');
    if ($nova !== ($_POST['confirmar'] ?? '')) {
        $erro = 'As senhas não coincidem.';
    } elseif (strlen($nova) < 8) {
        $erro = 'A senha deve ter no mínimo 8 caracteres.';
    } else {
        $pdo->prepare('UPDATE candidatos SET senha_hash = :h WHERE id_candidato = :id')
            ->execute([':h' => password_hash($nova, PASSWORD_BCRYPT), ':id' => $pedido['id_candidato']]);
        $pdo->prepare('UPDATE recuperacao_senha SET usado = 1 WHERE id_candidato = :id')->execute([':id' => $pedido['id_candidato']]);
        notificarCandidato($pdo, (int)$pedido['id_candidato'], 'Senha alterada',
            'A sua senha foi alterada. Se não foi você, contacte a administração de imediato.');
        redirecionar('login.php?redefinida=1');
    }
}
?>
<!DOCTYPE html>
<html lang="pt">
<head><meta charset="UTF-8"><title>Nova senha — RH AZ</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="stylesheet" href="<?= BASE_URL ?>assets/css/estilo.css?v=<?= versaoAsset('assets/css/estilo.css') ?>">
<link rel="icon" type="image/png" href="<?= BASE_URL ?>assets/img/favicon.png">
</head>
<body>
<?php include __DIR__ . '/../includes/navbar_publica.php'; ?>
<div class="form-caixa">
    <img class="logo-form" height="62" src="<?= BASE_URL ?>assets/img/logo.png" alt="AZ — Organizações, Prestação de Serviços">
    <h2>Definir nova senha</h2>
    <?php if (!$pedido): ?>
        <div class="mensagem-erro">Esta ligação é inválida ou expirou. Peça uma nova.</div>
        <p class="rodape-form"><a href="recuperar_senha.php">Pedir nova ligação</a></p>
    <?php else: ?>
        <?php if ($erro): ?><div class="mensagem-erro"><?= e($erro) ?></div><?php endif; ?>
        <form method="POST">
            <?= csrf_campo() ?><input type="hidden" name="token" value="<?= e($token) ?>">
            <div class="campo"><label>Nova senha (mín. 8 caracteres)</label><input type="password" name="senha" minlength="8" required></div>
            <div class="campo"><label>Confirmar senha</label><input type="password" name="confirmar" minlength="8" required></div>
            <button type="submit" class="btn-largo">Guardar nova senha</button>
        </form>
    <?php endif; ?>
</div>
</body>
</html>
