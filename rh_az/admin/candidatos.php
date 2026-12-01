<?php
require_once __DIR__ . '/../config/auth.php';
exigirLoginInterno();
$pdo = getConexao();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_validar();
    if (isset($_POST['repor_senha'])) {
        $idAlvo = (int)$_POST['repor_senha'];
        $q = $pdo->prepare('SELECT nome_completo FROM candidatos WHERE id_candidato=:id');
        $q->execute([':id' => $idAlvo]);
        if ($nomeAlvo = $q->fetchColumn()) {
            $temporaria = substr(bin2hex(random_bytes(6)), 0, 10) . 'A1';
            $pdo->prepare('UPDATE candidatos SET senha_hash=:h WHERE id_candidato=:id')
                ->execute([':h' => password_hash($temporaria, PASSWORD_BCRYPT), ':id' => $idAlvo]);
            flash('sucesso', 'Senha temporária de ' . $nomeAlvo . ': ' . $temporaria . ' — comunique-a ao candidato e peça-lhe que a altere em Meu Perfil.');
        }
        header('Location: candidatos.php'); exit;
    }
    $novoEstado = isset($_POST['bloquear']) ? 'bloqueado' : (isset($_POST['desbloquear']) ? 'ativo' : null);
    $idAlvo = (int)($_POST['bloquear'] ?? $_POST['desbloquear'] ?? 0);
    if ($novoEstado && $idAlvo) {
        $pdo->prepare("UPDATE candidatos SET estado_conta=:e WHERE id_candidato=:id")->execute([':e'=>$novoEstado, ':id'=>$idAlvo]);
    }
    header('Location: candidatos.php'); exit;
}

$candidatos = $pdo->query(
    "SELECT cd.*, (SELECT COUNT(*) FROM candidaturas c WHERE c.id_candidato=cd.id_candidato) AS total_cand
     FROM candidatos cd ORDER BY cd.data_cadastro DESC"
)->fetchAll();
?>
<!DOCTYPE html>
<html lang="pt">
<head><meta charset="UTF-8"><title>Candidatos — RH AZ</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="stylesheet" href="<?= BASE_URL ?>assets/css/estilo.css?v=<?= versaoAsset('assets/css/estilo.css') ?>">
<link rel="icon" type="image/png" href="<?= BASE_URL ?>assets/img/favicon.png"></head>
<body>
<div class="layout">
<?php include __DIR__ . '/../includes/sidebar_admin.php'; ?>
<main class="conteudo">
    <div class="topbar"><h2>Candidatos Registados</h2></div>
    <?= mostrarFlash() ?>
    <div class="barra-ferramentas">
        <span></span>
        <div class="exportar">
            <a href="../exports/exportar_pdf.php?tipo=candidatos" target="_blank">⬇ PDF</a>
            <a href="../exports/exportar_excel.php?tipo=candidatos">⬇ Excel</a>
            <a href="../exports/exportar_word.php?tipo=candidatos">⬇ Word</a>
        </div>
    </div>
    <div class="painel">
        <table class="tabela-dados">
            <tr><th>Nome</th><th>E-mail</th><th>Nível Académico</th><th>Candidaturas</th><th>Estado</th><th>Ações</th></tr>
            <?php foreach ($candidatos as $c): ?>
            <tr>
                <td><?= htmlspecialchars($c['nome_completo']) ?></td>
                <td><?= htmlspecialchars($c['email']) ?></td>
                <td><?= htmlspecialchars($c['nivel_academico']) ?></td>
                <td><?= $c['total_cand'] ?></td>
                <td><span class="selo selo-<?= $c['estado_conta']==='ativo'?'verde':'vermelho' ?>"><?= ucfirst($c['estado_conta']) ?></span></td>
                <td class="acoes">
                    <a class="ver" href="candidaturas.php?q=<?= urlencode($c['email']) ?>">Candidaturas</a>
                    <form method="POST" style="display:inline" onsubmit="return confirm('Gerar uma nova senha temporária para este candidato?')"><?= csrf_campo() ?><button class="link-btn" name="repor_senha" value="<?= (int)$c['id_candidato'] ?>">Repor senha</button></form>
                    <?php if ($c['estado_conta']==='ativo'): ?>
                        <form method="POST" style="display:inline"><?= csrf_campo() ?><button class="link-btn reprovar" name="bloquear" value="<?= (int)$c['id_candidato'] ?>">Bloquear</button></form>
                    <?php else: ?>
                        <form method="POST" style="display:inline"><?= csrf_campo() ?><button class="link-btn aprovar" name="desbloquear" value="<?= (int)$c['id_candidato'] ?>">Desbloquear</button></form>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
        </table>
    </div>
</main>
</div>
</body>
</html>
