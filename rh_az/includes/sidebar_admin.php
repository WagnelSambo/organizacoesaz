<?php
$pagina = basename($_SERVER['PHP_SELF']);
$naoLidasAdmin = contarNotificacoes(getConexao(), 'id_utilizador', (int)$_SESSION['utilizador_id']);
$ehAdmin = ($_SESSION['utilizador_perfil'] ?? '') === 'Administrador';
?>
<aside class="sidebar" id="sv-pane" aria-label="Navegação principal">
    <div class="sv-topo">
        <button type="button" class="sv-toggle" aria-label="Recolher ou expandir o menu" aria-expanded="true"><?= icone('menu') ?></button>
        <span class="sv-titulo">Menu</span>
    </div>
    <div class="marca">
        <a href="<?= BASE_URL ?>index.php" class="marca-logo">
            <img class="logo-full" height="50" src="<?= BASE_URL ?>assets/img/logo-claro.png" alt="AZ — Organizações, Prestação de Serviços">
            <img class="logo-mini" width="40" height="40" src="<?= BASE_URL ?>assets/img/favicon.png" alt="AZ">
        </a>
        <small>Administração</small>
    </div>
    <nav class="sv-nav">
        <ul>
            <?= itemMenu(BASE_URL . 'admin/dashboard.php', 'grid', 'Dashboard', $pagina === 'dashboard.php', $naoLidasAdmin) ?>
        </ul>
        <div class="sv-grupo"><span>Recrutamento</span></div>
        <ul>
            <?= itemMenu(BASE_URL . 'admin/vagas.php', 'briefcase', 'Vagas', in_array($pagina, ['vagas.php', 'vaga_editar.php'])) ?>
            <?= itemMenu(BASE_URL . 'admin/candidaturas.php', 'files', 'Candidaturas', in_array($pagina, ['candidaturas.php', 'candidatura_ver.php'])) ?>
            <?= itemMenu(BASE_URL . 'admin/entrevistas.php', 'calendar', 'Entrevistas', $pagina === 'entrevistas.php') ?>
            <?= itemMenu(BASE_URL . 'admin/candidatos.php', 'users', 'Candidatos', $pagina === 'candidatos.php') ?>
        </ul>
        <div class="sv-grupo"><span>Gestão</span></div>
        <ul>
            <?= itemMenu(BASE_URL . 'admin/departamentos.php', 'building', 'Departamentos', $pagina === 'departamentos.php') ?>
            <?= itemMenu(BASE_URL . 'admin/utilizadores.php', 'key', 'Utilizadores', $pagina === 'utilizadores.php') ?>
            <?php if ($ehAdmin): ?><?= itemMenu(BASE_URL . 'admin/emails.php', 'mail', 'E-mails', $pagina === 'emails.php') ?><?php endif; ?>
            <?= itemMenu(BASE_URL . 'admin/relatorios.php', 'chart', 'Relatórios', $pagina === 'relatorios.php') ?>
        </ul>
    </nav>
    <ul class="sv-rodape">
        <?= itemMenu(BASE_URL . 'admin/logout.php', 'logout', 'Sair', false) ?>
    </ul>
</aside>
<script src="<?= BASE_URL ?>assets/js/splitview.js?v=<?= versaoAsset('assets/js/splitview.js') ?>"></script>
