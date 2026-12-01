<?php
require_once __DIR__ . '/../config/auth.php';
$erro = '';
$sucesso = isset($_GET['registado'])
    ? (MAIL_ATIVO ? 'Conta criada com sucesso! Enviámos um e-mail para confirmar o seu endereço — confirme-o para poder candidatar-se.' : 'Conta criada com sucesso! Já pode entrar.')
    : (isset($_GET['redefinida']) ? 'Senha alterada com sucesso. Já pode entrar.' : '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_validar();
    $email = filter_var($_POST['email'], FILTER_SANITIZE_EMAIL);
    $senha = $_POST['senha'];
    $pdo = getConexao();

    $stmt = $pdo->prepare('SELECT * FROM candidatos WHERE email = :email');
    $stmt->execute([':email' => $email]);
    $candidato = $stmt->fetch();

    $bloqueadoTemp = false;
    if ($candidato) {
        $f = $pdo->prepare("SELECT COUNT(*) FROM logs_acesso WHERE tipo_utilizador='candidato' AND id_referencia=:id
                            AND acao='login_falhado' AND data_hora > (NOW() - INTERVAL 15 MINUTE)");
        $f->execute([':id' => $candidato['id_candidato']]);
        $bloqueadoTemp = (int)$f->fetchColumn() >= MAX_TENTATIVAS_LOGIN;
    }

    if ($bloqueadoTemp) {
        $erro = 'Demasiadas tentativas falhadas. Aguarde 15 minutos e tente novamente.';
    } elseif (!$candidato || !password_verify($senha, $candidato['senha_hash'])) {
        $erro = 'E-mail ou senha inválidos.';
        if ($candidato) registarLog('candidato', $candidato['id_candidato'], 'login_falhado');
    } elseif ($candidato['estado_conta'] === 'bloqueado') {
        $erro = 'A sua conta está bloqueada. Contacte a administração.';
    } else {
        session_regenerate_id(true);
        $_SESSION['candidato_id']   = $candidato['id_candidato'];
        $_SESSION['candidato_nome'] = $candidato['nome_completo'];
        registarLog('candidato', $candidato['id_candidato'], 'login');

        if (!empty($_GET['vaga'])) {
            header('Location: candidatar.php?vaga=' . (int)$_GET['vaga']);
        } else {
            header('Location: dashboard.php');
        }
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="pt">
<head>
<meta charset="UTF-8"><title>Entrar — RH AZ</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="stylesheet" href="<?= BASE_URL ?>assets/css/estilo.css?v=<?= versaoAsset('assets/css/estilo.css') ?>">
<link rel="icon" type="image/png" href="<?= BASE_URL ?>assets/img/favicon.png">
</head>
<body>
<?php include __DIR__ . '/../includes/navbar_publica.php'; ?>
<div class="form-caixa">
    <img class="logo-form" height="62" src="<?= BASE_URL ?>assets/img/logo.png" alt="AZ — Organizações, Prestação de Serviços">
    <h2>Área do Candidato</h2>
    <p class="sub">Entre para se candidatar ou consultar o estado do seu processo</p>
    <?php if ($erro): ?><div class="mensagem-erro"><?= e($erro) ?></div><?php endif; ?>
    <?php if ($sucesso): ?><div class="mensagem-sucesso"><?= $sucesso ?></div><?php endif; ?>
    <form method="POST">
        <?= csrf_campo() ?>
        <div class="campo"><label>E-mail</label><input type="email" name="email" required></div>
        <div class="campo"><label>Senha</label><input type="password" name="senha" required></div>
        <button type="submit" class="btn-largo">Entrar</button>
    </form>
    <p class="rodape-form"><a href="recuperar_senha.php">Esqueci a minha senha</a></p>
    <p class="rodape-form">Ainda não tem conta? <a href="cadastro.php">Registe-se aqui</a></p>
</div>
</body>
</html>
