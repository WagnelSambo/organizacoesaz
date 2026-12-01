<?php
require_once __DIR__ . '/../config/auth.php';
$erro = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_validar();
    $nome        = limpar($_POST['nome_completo']);
    $bi          = limpar($_POST['numero_bi']);
    $nascimento  = $_POST['data_nascimento'];
    $genero      = $_POST['genero'];
    $email       = filter_var($_POST['email'], FILTER_SANITIZE_EMAIL);
    $telefone    = limpar($_POST['telefone']);
    $nivel       = $_POST['nivel_academico'];
    $senha       = $_POST['senha'];
    $confirmar   = $_POST['confirmar_senha'];

    $idade = (new DateTime($nascimento))->diff(new DateTime())->y;

    if (empty($_POST['consentimento'])) {
        $erro = 'Tem de aceitar o tratamento dos dados pessoais para criar a conta.';
    } elseif ($senha !== $confirmar) {
        $erro = 'As senhas não coincidem.';
    } elseif (strlen($senha) < 8) {
        $erro = 'A senha deve ter no mínimo 8 caracteres.';
    } elseif ($idade < 16) {
        $erro = 'O candidato deve ter pelo menos 16 anos de idade.';
    } else {
        $pdo = getConexao();
        $verifica = $pdo->prepare('SELECT id_candidato FROM candidatos WHERE email = :e OR numero_bi = :bi');
        $verifica->execute([':e' => $email, ':bi' => $bi]);

        if ($verifica->fetch()) {
            $erro = 'Já existe um candidato registado com este e-mail ou número de BI.';
        } else {
            $hash = password_hash($senha, PASSWORD_BCRYPT);
            $stmt = $pdo->prepare(
                'INSERT INTO candidatos (nome_completo, numero_bi, data_nascimento, genero, email, senha_hash, telefone, nivel_academico)
                 VALUES (:nome, :bi, :nasc, :genero, :email, :hash, :tel, :nivel)'
            );
            $stmt->execute([
                ':nome' => $nome, ':bi' => $bi, ':nasc' => $nascimento, ':genero' => $genero,
                ':email' => $email, ':hash' => $hash, ':tel' => $telefone, ':nivel' => $nivel,
            ]);
            iniciarVerificacaoEmail($pdo, (int)$pdo->lastInsertId());
            header('Location: login.php?registado=1');
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt">
<head>
<meta charset="UTF-8"><title>Criar Conta — RH AZ</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="stylesheet" href="<?= BASE_URL ?>assets/css/estilo.css?v=<?= versaoAsset('assets/css/estilo.css') ?>">
<link rel="icon" type="image/png" href="<?= BASE_URL ?>assets/img/favicon.png">
</head>
<body>
<?php include __DIR__ . '/../includes/navbar_publica.php'; ?>
<div class="form-caixa" style="max-width:600px;">
    <img class="logo-form" height="62" src="<?= BASE_URL ?>assets/img/logo.png" alt="AZ — Organizações, Prestação de Serviços">
    <h2>Criar Conta de Candidato</h2>
    <p class="sub">Preencha os seus dados para se candidatar às vagas da Empresa AZ</p>
    <?php if ($erro): ?><div class="mensagem-erro"><?= e($erro) ?></div><?php endif; ?>
    <form method="POST">
        <?= csrf_campo() ?>
        <div class="linha-2">
            <div class="campo"><label>Nome Completo</label><input type="text" name="nome_completo" required></div>
            <div class="campo"><label>Número do BI</label><input type="text" name="numero_bi" required></div>
        </div>
        <div class="linha-2">
            <div class="campo"><label>Data de Nascimento</label><input type="date" name="data_nascimento" required></div>
            <div class="campo"><label>Género</label>
                <select name="genero" required><option value="Masculino">Masculino</option><option value="Feminino">Feminino</option></select>
            </div>
        </div>
        <div class="linha-2">
            <div class="campo"><label>E-mail</label><input type="email" name="email" required></div>
            <div class="campo"><label>Telefone</label><input type="text" name="telefone" required></div>
        </div>
        <div class="campo"><label>Nível Académico</label>
            <select name="nivel_academico" required>
                <option value="Ensino Médio">Ensino Médio</option>
                <option value="Bacharelato">Bacharelato</option>
                <option value="Licenciatura">Licenciatura</option>
                <option value="Mestrado">Mestrado</option>
                <option value="Doutoramento">Doutoramento</option>
            </select>
        </div>
        <div class="linha-2">
            <div class="campo"><label>Senha</label><input type="password" name="senha" required></div>
            <div class="campo"><label>Confirmar Senha</label><input type="password" name="confirmar_senha" required></div>
        </div>
        <div class="campo"><label class="checks" style="font-weight:500;font-size:13px;display:flex;gap:8px;align-items:flex-start;">
            <input type="checkbox" name="consentimento" value="1" style="width:auto;margin-top:3px;" required>
            <span>Autorizo a Empresa AZ a tratar os meus dados pessoais e documentos exclusivamente para fins de recrutamento e seleção.</span></label></div>
        <button type="submit" class="btn-largo">Criar Conta</button>
    </form>
    <p class="rodape-form">Já possui conta? <a href="login.php">Entrar</a></p>
</div>
</body>
</html>
