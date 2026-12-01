<?php
require_once __DIR__ . '/../config/auth.php';
exigirLoginInterno();
$pdo = getConexao();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_validar();
    $acao = $_POST['acao'] ?? '';
    if ($acao === 'criar') {
        $nome = texto($_POST['nome'] ?? '');
        $d = $pdo->prepare('SELECT COUNT(*) FROM departamentos WHERE nome = :n');
        $d->execute([':n' => $nome]);
        if ($nome === '') {
            flash('erro', 'Indique o nome do departamento.');
        } elseif ((int)$d->fetchColumn()) {
            flash('erro', 'Já existe um departamento com esse nome.');
        } else {
            $pdo->prepare('INSERT INTO departamentos (nome, descricao) VALUES (:n,:d)')
                ->execute([':n' => mb_substr($nome, 0, 80), ':d' => mb_substr(texto($_POST['descricao'] ?? ''), 0, 255) ?: null]);
            flash('sucesso', 'Departamento adicionado.');
        }
    } elseif ($acao === 'desativar' || $acao === 'ativar') {
        $pdo->prepare('UPDATE departamentos SET estado=:e WHERE id_departamento=:id')
            ->execute([':e' => $acao === 'ativar' ? 'ativo' : 'inativo', ':id' => (int)($_POST['id'] ?? 0)]);
        flash('sucesso', $acao === 'ativar' ? 'Departamento reativado.' : 'Departamento desativado.');
    }
    redirecionar('departamentos.php');
}
$departamentos = $pdo->query(
    'SELECT d.*, (SELECT COUNT(*) FROM vagas v WHERE v.id_departamento = d.id_departamento) AS total_vagas
     FROM departamentos d ORDER BY d.nome'
)->fetchAll();
?>
<!DOCTYPE html>
<html lang="pt">
<head><meta charset="UTF-8"><title>Departamentos — RH AZ</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="stylesheet" href="<?= BASE_URL ?>assets/css/estilo.css?v=<?= versaoAsset('assets/css/estilo.css') ?>">
<link rel="icon" type="image/png" href="<?= BASE_URL ?>assets/img/favicon.png"></head>
<body>
<div class="layout">
<?php include __DIR__ . '/../includes/sidebar_admin.php'; ?>
<main class="conteudo">
    <div class="topbar"><h2>Departamentos</h2></div>
    <?= mostrarFlash() ?>
    <div class="painel" style="max-width:600px;">
        <h3>Novo Departamento</h3>
        <form method="POST"><?= csrf_campo() ?><input type="hidden" name="acao" value="criar">
            <div class="campo"><label>Nome</label><input type="text" name="nome" maxlength="80" required></div>
            <div class="campo"><label>Descrição</label><input type="text" name="descricao" maxlength="255"></div>
            <button type="submit" class="btn-largo">Adicionar</button>
        </form>
    </div>
    <div class="painel">
        <table class="tabela-dados">
            <tr><th>Nome</th><th>Descrição</th><th>Vagas</th><th>Estado</th><th>Ações</th></tr>
            <?php foreach ($departamentos as $d): ?>
            <tr>
                <td><?= e($d['nome']) ?></td>
                <td><?= e($d['descricao']) ?></td>
                <td><?= (int)$d['total_vagas'] ?></td>
                <td><span class="selo selo-<?= $d['estado'] === 'ativo' ? 'verde' : 'vermelho' ?>"><?= e(ucfirst($d['estado'])) ?></span></td>
                <td class="acoes"><form method="POST" style="display:inline"><?= csrf_campo() ?><input type="hidden" name="id" value="<?= (int)$d['id_departamento'] ?>">
                    <?php if ($d['estado'] === 'ativo'): ?><button class="link-btn reprovar" name="acao" value="desativar">Desativar</button>
                    <?php else: ?><button class="link-btn aprovar" name="acao" value="ativar">Reativar</button><?php endif; ?></form></td>
            </tr>
            <?php endforeach; ?>
        </table>
    </div>
</main>
</div>
</body>
</html>
