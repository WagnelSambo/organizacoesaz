<?php
require_once __DIR__ . '/../config/auth.php';
exigirAdministrador();   // apenas o Administrador gere utilizadores internos
$pdo = getConexao();
$idSessao = (int)$_SESSION['utilizador_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_validar();
    $acao = $_POST['acao'] ?? '';

    if ($acao === 'criar') {
        $nome = texto($_POST['nome'] ?? '');
        $email = filter_var(trim($_POST['email'] ?? ''), FILTER_VALIDATE_EMAIL);
        $senha = (string)($_POST['senha'] ?? '');
        $idPerfil = (int)($_POST['id_perfil'] ?? 0);

        $p = $pdo->prepare("SELECT COUNT(*) FROM perfis WHERE id_perfil = :id AND nome <> 'Candidato'");
        $p->execute([':id' => $idPerfil]);
        $d = $pdo->prepare('SELECT COUNT(*) FROM utilizadores WHERE email = :e');
        $d->execute([':e' => (string)$email]);

        if ($nome === '' || !$email) {
            flash('erro', 'Indique um nome e um e-mail válidos.');
        } elseif (!(int)$p->fetchColumn()) {
            flash('erro', 'Perfil inválido.');
        } elseif (strlen($senha) < 8) {
            flash('erro', 'A senha deve ter no mínimo 8 caracteres.');
        } elseif ((int)$d->fetchColumn()) {
            flash('erro', 'Já existe um utilizador com esse e-mail.');
        } else {
            $pdo->prepare('INSERT INTO utilizadores (id_perfil, nome_completo, email, senha_hash, telefone) VALUES (:p,:n,:e,:h,:t)')
                ->execute([':p' => $idPerfil, ':n' => mb_substr($nome, 0, 120), ':e' => $email,
                           ':h' => password_hash($senha, PASSWORD_BCRYPT), ':t' => mb_substr(texto($_POST['telefone'] ?? ''), 0, 30) ?: null]);
            flash('sucesso', 'Utilizador criado.');
        }
    } else {
        $alvo = (int)($_POST['id'] ?? 0);
        if ($alvo === $idSessao && in_array($acao, ['bloquear'], true)) {
            flash('erro', 'Não pode bloquear a sua própria conta.');
        } elseif ($acao === 'bloquear') {
            $pdo->prepare("UPDATE utilizadores SET estado='bloqueado' WHERE id_utilizador=:id")->execute([':id' => $alvo]);
            flash('sucesso', 'Utilizador bloqueado.');
        } elseif ($acao === 'desbloquear') {
            $pdo->prepare("UPDATE utilizadores SET estado='ativo', tentativas_login=0 WHERE id_utilizador=:id")->execute([':id' => $alvo]);
            flash('sucesso', 'Utilizador desbloqueado.');
        } elseif ($acao === 'repor_senha') {
            $q = $pdo->prepare('SELECT nome_completo FROM utilizadores WHERE id_utilizador=:id');
            $q->execute([':id' => $alvo]);
            if ($nomeAlvo = $q->fetchColumn()) {
                $temp = substr(bin2hex(random_bytes(6)), 0, 10) . 'A1';
                $pdo->prepare('UPDATE utilizadores SET senha_hash=:h, tentativas_login=0 WHERE id_utilizador=:id')
                    ->execute([':h' => password_hash($temp, PASSWORD_BCRYPT), ':id' => $alvo]);
                flash('sucesso', 'Senha temporária de ' . $nomeAlvo . ': ' . $temp . ' — comunique-a ao utilizador.');
            }
        }
    }
    redirecionar('utilizadores.php');
}

$perfis = $pdo->query('SELECT * FROM perfis')->fetchAll();
$utilizadores = $pdo->query(
    'SELECT u.*, p.nome AS perfil FROM utilizadores u JOIN perfis p ON p.id_perfil=u.id_perfil ORDER BY u.nome_completo'
)->fetchAll();
?>
<!DOCTYPE html>
<html lang="pt">
<head><meta charset="UTF-8"><title>Utilizadores — RH AZ</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="stylesheet" href="<?= BASE_URL ?>assets/css/estilo.css?v=<?= versaoAsset('assets/css/estilo.css') ?>">
<link rel="icon" type="image/png" href="<?= BASE_URL ?>assets/img/favicon.png"></head>
<body>
<div class="layout">
<?php include __DIR__ . '/../includes/sidebar_admin.php'; ?>
<main class="conteudo">
    <div class="topbar"><h2>Utilizadores Internos</h2></div>
    <?= mostrarFlash() ?>
    <div class="painel" style="max-width:600px;">
        <h3>Novo Utilizador</h3>
        <form method="POST"><?= csrf_campo() ?><input type="hidden" name="acao" value="criar">
            <div class="campo"><label>Nome Completo</label><input type="text" name="nome" required></div>
            <div class="campo"><label>E-mail</label><input type="email" name="email" required></div>
            <div class="campo"><label>Telefone</label><input type="text" name="telefone"></div>
            <div class="campo"><label>Perfil</label>
                <select name="id_perfil" required>
                    <?php foreach ($perfis as $p): if ($p['nome'] !== 'Candidato'): ?>
                    <option value="<?= (int)$p['id_perfil'] ?>"><?= e($p['nome']) ?></option>
                    <?php endif; endforeach; ?>
                </select>
            </div>
            <div class="campo"><label>Senha (mín. 8 caracteres)</label><input type="password" name="senha" minlength="8" required></div>
            <button type="submit" class="btn-largo">Criar Utilizador</button>
        </form>
    </div>
    <div class="painel">
        <table class="tabela-dados">
            <tr><th>Nome</th><th>E-mail</th><th>Perfil</th><th>Último acesso</th><th>Estado</th><th>Ações</th></tr>
            <?php foreach ($utilizadores as $u): ?>
            <tr>
                <td><?= e($u['nome_completo']) ?></td>
                <td><?= e($u['email']) ?></td>
                <td><?= e($u['perfil']) ?></td>
                <td><?= $u['ultimo_login'] ? e(dataPT($u['ultimo_login'])) : '—' ?></td>
                <td><span class="selo selo-<?= $u['estado'] === 'ativo' ? 'verde' : 'vermelho' ?>"><?= e(ucfirst($u['estado'])) ?></span></td>
                <td class="acoes">
                    <form method="POST" style="display:inline"><?= csrf_campo() ?><input type="hidden" name="id" value="<?= (int)$u['id_utilizador'] ?>">
                        <?php if ($u['estado'] === 'ativo'): ?>
                            <?php if ((int)$u['id_utilizador'] !== $idSessao): ?><button class="link-btn reprovar" name="acao" value="bloquear">Bloquear</button><?php endif; ?>
                        <?php else: ?>
                            <button class="link-btn aprovar" name="acao" value="desbloquear">Desbloquear</button>
                        <?php endif; ?>
                        <button class="link-btn" name="acao" value="repor_senha" onclick="return confirm('Gerar nova senha temporária?')">Repor senha</button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
        </table>
    </div>
</main>
</div>
</body>
</html>
