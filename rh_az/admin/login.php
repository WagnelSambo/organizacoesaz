<?php
require_once __DIR__ . '/../config/auth.php';
$erro = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_validar();
    $email = filter_var($_POST['email'], FILTER_SANITIZE_EMAIL);
    $senha = $_POST['senha'];
    $pdo = getConexao();

    $stmt = $pdo->prepare(
        'SELECT u.*, p.nome AS perfil FROM utilizadores u JOIN perfis p ON p.id_perfil = u.id_perfil WHERE email = :email'
    );
    $stmt->execute([':email' => $email]);
    $user = $stmt->fetch();

    if (!$user) {
        $erro = 'Credenciais inválidas.';
    } elseif ($user['estado'] === 'bloqueado' || $user['tentativas_login'] >= MAX_TENTATIVAS_LOGIN) {
        $erro = 'Conta bloqueada após várias tentativas falhadas. Contacte o Administrador.';
    } elseif (!password_verify($senha, $user['senha_hash'])) {
        $pdo->prepare('UPDATE utilizadores SET tentativas_login = tentativas_login + 1 WHERE id_utilizador = :id')
            ->execute([':id' => $user['id_utilizador']]);
        registarLog('interno', $user['id_utilizador'], 'login_falhado');
        $erro = 'Credenciais inválidas.';
    } else {
        $pdo->prepare('UPDATE utilizadores SET tentativas_login = 0, ultimo_login = NOW() WHERE id_utilizador = :id')
            ->execute([':id' => $user['id_utilizador']]);
        session_regenerate_id(true);
        $_SESSION['utilizador_id']     = $user['id_utilizador'];
        $_SESSION['utilizador_nome']   = $user['nome_completo'];
        $_SESSION['utilizador_perfil'] = $user['perfil'];
        registarLog('interno', $user['id_utilizador'], 'login');
        header('Location: dashboard.php');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="pt">
<head><meta charset="UTF-8"><title>Administração — RH AZ</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="stylesheet" href="<?= BASE_URL ?>assets/css/estilo.css?v=<?= versaoAsset('assets/css/estilo.css') ?>">
<link rel="icon" type="image/png" href="<?= BASE_URL ?>assets/img/favicon.png"></head>
<body>
<?php include __DIR__ . '/../includes/navbar_publica.php'; ?>
<div class="form-caixa">
    <img class="logo-form" height="62" src="<?= BASE_URL ?>assets/img/logo.png" alt="AZ — Organizações, Prestação de Serviços">
    <h2>Área Administrativa</h2>
    <p class="sub">Acesso restrito a administradores e recrutadores</p>
    <?php if ($erro): ?><div class="mensagem-erro"><?= e($erro) ?></div><?php endif; ?>
    <form method="POST">
        <?= csrf_campo() ?>
        <div class="campo"><label>E-mail</label><input type="email" name="email" required></div>
        <div class="campo"><label>Senha</label><input type="password" name="senha" required></div>
        <button type="submit" class="btn-largo">Entrar</button>
    </form>
</div>
</body>
</html>
