<?php
require_once __DIR__ . '/../config/auth.php';
exigirAdministrador();
$pdo = getConexao();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_validar();
    $acao = $_POST['acao'] ?? '';
    if ($acao === 'teste') {
        $para = filter_var(trim($_POST['destino'] ?? ''), FILTER_VALIDATE_EMAIL);
        if (!MAIL_ATIVO) {
            flash('erro', 'O envio de e-mail está desativado. Ponha MAIL_ATIVO = true em config/mail.php.');
        } elseif (!$para) {
            flash('erro', 'Indique um e-mail de destino válido.');
        } else {
            [$ok, $erro] = EnviadorEmail::enviar($para, null, 'Teste de e-mail — RH AZ',
                modeloEmail('Teste de e-mail', '<p>Se está a ler esta mensagem, a configuração SMTP do sistema de recrutamento está a funcionar corretamente.</p>'));
            flash($ok ? 'sucesso' : 'erro', $ok ? 'E-mail de teste enviado para ' . $para . '.' : 'Falha no envio: ' . $erro);
        }
    } elseif ($acao === 'processar') {
        $r = processarFilaEmails($pdo, 25);
        flash('sucesso', 'Fila processada: ' . $r['enviados'] . ' enviado(s), ' . $r['falhados'] . ' com erro.');
    } elseif ($acao === 'repetir') {
        $pdo->prepare("UPDATE fila_emails SET estado='pendente', tentativas=0 WHERE id_email=:id AND estado='falhou'")->execute([':id' => (int)($_POST['id'] ?? 0)]);
        flash('sucesso', 'E-mail recolocado na fila.');
    } elseif ($acao === 'repetir_todos') {
        $pdo->exec("UPDATE fila_emails SET estado='pendente', tentativas=0 WHERE estado='falhou'");
        flash('sucesso', 'Todos os e-mails falhados foram recolocados na fila.');
    }
    redirecionar('emails.php');
}

$contagem = ['pendente' => 0, 'a_enviar' => 0, 'enviado' => 0, 'falhou' => 0];
foreach ($pdo->query('SELECT estado, COUNT(*) n FROM fila_emails GROUP BY estado')->fetchAll() as $r) { $contagem[$r['estado']] = (int)$r['n']; }
$lista = $pdo->query('SELECT id_email, destinatario, assunto, estado, tentativas, erro, data_criacao, data_envio FROM fila_emails ORDER BY id_email DESC LIMIT 50')->fetchAll();
?>
<!DOCTYPE html>
<html lang="pt">
<head><meta charset="UTF-8"><title>E-mails — RH AZ</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="stylesheet" href="<?= BASE_URL ?>assets/css/estilo.css?v=<?= versaoAsset('assets/css/estilo.css') ?>">
<link rel="icon" type="image/png" href="<?= BASE_URL ?>assets/img/favicon.png"></head>
<body>
<div class="layout">
<?php include __DIR__ . '/../includes/sidebar_admin.php'; ?>
<main class="conteudo">
    <div class="topbar"><h2>E-mails do sistema</h2></div>
    <?= mostrarFlash() ?>
    <?php if (!MAIL_ATIVO): ?><div class="aviso">O envio de e-mail está <strong>desativado</strong>. Configure o SMTP em <code>config/mail.php</code> e ponha <code>MAIL_ATIVO</code> a <code>true</code>.</div><?php endif; ?>

    <div class="grid-cards">
        <div class="card destaque-verde"><div class="valor"><?= $contagem['enviado'] ?></div><div class="rotulo">Enviados</div></div>
        <div class="card destaque-amarelo"><div class="valor"><?= $contagem['pendente'] + $contagem['a_enviar'] ?></div><div class="rotulo">Na fila</div></div>
        <div class="card destaque-vermelho"><div class="valor"><?= $contagem['falhou'] ?></div><div class="rotulo">Falhados</div></div>
    </div>

    <div class="grid-2">
        <div class="painel">
            <h3>Configuração atual</h3>
            <p>Estado: <?= MAIL_ATIVO ? '<span class="selo selo-verde">Ativo</span>' : '<span class="selo selo-vermelho">Desativado</span>' ?><br>
               Servidor: <?= MAIL_HOST === '' ? 'função mail() do PHP' : e(MAIL_HOST . ':' . MAIL_PORTA . ' (' . (MAIL_SEGURANCA ?: 'sem cifra') . ')') ?><br>
               Remetente: <?= e(MAIL_REMETENTE_NOME . ' <' . MAIL_REMETENTE . '>') ?><br>
               Envio imediato: <?= MAIL_ENVIO_IMEDIATO ? 'sim' : 'não (só pela tarefa agendada)' ?></p>
            <form method="POST"><?= csrf_campo() ?><input type="hidden" name="acao" value="processar"><button class="btn-sec" type="submit">Processar a fila agora</button></form>
        </div>
        <div class="painel">
            <h3>Enviar e-mail de teste</h3>
            <form method="POST"><?= csrf_campo() ?><input type="hidden" name="acao" value="teste">
                <div class="campo"><label>Endereço de destino</label><input type="email" name="destino" required></div>
                <button class="btn-pequeno" type="submit">Enviar teste</button></form>
        </div>
    </div>

    <div class="painel">
        <div style="display:flex;justify-content:space-between;align-items:center;">
            <h3 style="margin:0">Últimos 50 e-mails</h3>
            <?php if ($contagem['falhou'] > 0): ?><form method="POST"><?= csrf_campo() ?><input type="hidden" name="acao" value="repetir_todos"><button class="btn-sec" type="submit">Repetir todos os falhados</button></form><?php endif; ?>
        </div>
        <table class="tabela-dados" style="margin-top:12px;">
            <tr><th>Data</th><th>Destinatário</th><th>Assunto</th><th>Estado</th><th>Detalhe</th></tr>
            <?php foreach ($lista as $m): $cl = ['enviado' => 'verde', 'falhou' => 'vermelho'][$m['estado']] ?? 'amarelo'; ?>
            <tr>
                <td><?= e(dataPT($m['data_criacao'])) ?></td>
                <td><?= e($m['destinatario']) ?></td>
                <td><?= e($m['assunto']) ?></td>
                <td><span class="selo selo-<?= $cl ?>"><?= e(ucfirst(str_replace('_', ' ', $m['estado']))) ?></span></td>
                <td><?php if ($m['erro']): ?><small><?= e($m['erro']) ?></small><?php endif; ?>
                    <?php if ($m['estado'] === 'falhou'): ?><form method="POST" style="display:inline"><?= csrf_campo() ?><input type="hidden" name="acao" value="repetir"><input type="hidden" name="id" value="<?= (int)$m['id_email'] ?>"><button class="link-btn">Repetir</button></form><?php endif; ?></td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($lista)): ?><tr><td colspan="5">Ainda não foram enviados e-mails.</td></tr><?php endif; ?>
        </table>
    </div>
</main>
</div>
</body>
</html>
