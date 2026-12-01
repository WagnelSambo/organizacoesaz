<?php
require_once __DIR__ . '/../config/auth.php';
$mensagem = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_validar();
    $email = filter_var(trim($_POST['email'] ?? ''), FILTER_VALIDATE_EMAIL);
    $pdo = getConexao();

    if (MAIL_ATIVO && $email) {
        $s = $pdo->prepare("SELECT id_candidato, nome_completo, email FROM candidatos WHERE email = :e AND estado_conta = 'ativo'");
        $s->execute([':e' => $email]);
        if ($c = $s->fetch()) {
            $r = $pdo->prepare('SELECT COUNT(*) FROM recuperacao_senha WHERE id_candidato = :id AND data_criacao > (NOW() - INTERVAL 1 HOUR)');
            $r->execute([':id' => $c['id_candidato']]);
            if ((int)$r->fetchColumn() < 3) {                  // no máximo 3 pedidos por hora
                $token = bin2hex(random_bytes(32));
                $pdo->prepare('INSERT INTO recuperacao_senha (id_candidato, token_hash, expira_em, endereco_ip) VALUES (:c,:h,:x,:ip)')
                    ->execute([':c' => $c['id_candidato'], ':h' => hash('sha256', $token),
                               ':x' => date('Y-m-d H:i:s', time() + 3600), ':ip' => $_SERVER['REMOTE_ADDR'] ?? null]);
                enfileirarEmail($pdo, $c['email'], $c['nome_completo'], 'Recuperação de senha',
                    modeloEmail('Recuperação de senha',
                        '<p>Olá, ' . e($c['nome_completo']) . '.</p><p>Recebemos um pedido para redefinir a sua senha. A ligação é válida durante <strong>1 hora</strong>. Se não foi você, ignore esta mensagem — a sua senha não será alterada.</p>',
                        'Definir nova senha', BASE_URL . 'candidato/redefinir_senha.php?token=' . $token));
            }
        }
    }
    // Resposta igual quer o e-mail exista ou não (não revela contas registadas)
    $mensagem = MAIL_ATIVO
        ? 'Se o e-mail estiver registado, enviámos as instruções para redefinir a senha. Verifique também a pasta de spam.'
        : 'O envio de e-mails não está ativo neste sistema. Contacte a administração para repor a sua senha.';
}
?>
<!DOCTYPE html>
<html lang="pt">
<head><meta charset="UTF-8"><title>Recuperar senha — RH AZ</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="stylesheet" href="<?= BASE_URL ?>assets/css/estilo.css?v=<?= versaoAsset('assets/css/estilo.css') ?>">
<link rel="icon" type="image/png" href="<?= BASE_URL ?>assets/img/favicon.png">
</head>
<body>
<?php include __DIR__ . '/../includes/navbar_publica.php'; ?>
<div class="form-caixa">
    <img class="logo-form" height="62" src="<?= BASE_URL ?>assets/img/logo.png" alt="AZ — Organizações, Prestação de Serviços">
    <h2>Recuperar senha</h2>
    <p class="sub">Indique o e-mail da sua conta para receber a ligação de redefinição</p>
    <?php if ($mensagem): ?><div class="mensagem-sucesso"><?= e($mensagem) ?></div><?php endif; ?>
    <form method="POST">
        <?= csrf_campo() ?>
        <div class="campo"><label>E-mail</label><input type="email" name="email" required></div>
        <button type="submit" class="btn-largo">Enviar ligação</button>
    </form>
    <p class="rodape-form"><a href="login.php">← Voltar ao início de sessão</a></p>
</div>
</body>
</html>
