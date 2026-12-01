<?php
$pagina = basename($_SERVER['PHP_SELF']);
$naoLidas = contarNotificacoes(getConexao(), 'id_candidato', (int)$_SESSION['candidato_id']);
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
        <small>Área do Candidato</small>
    </div>
    <nav class="sv-nav">
        <ul>
            <?= itemMenu(BASE_URL . 'candidato/dashboard.php', 'grid', 'Meu Painel', $pagina === 'dashboard.php') ?>
            <?= itemMenu(BASE_URL . 'candidato/vagas_disponiveis.php', 'search', 'Vagas Disponíveis', $pagina === 'vagas_disponiveis.php') ?>
        </ul>
        <div class="sv-grupo"><span>Candidaturas</span></div>
        <ul>
            <?= itemMenu(BASE_URL . 'candidato/minhas_candidaturas.php', 'files', 'Minhas Candidaturas', in_array($pagina, ['minhas_candidaturas.php', 'candidatura_docs.php', 'candidatar.php'])) ?>
            <?= itemMenu(BASE_URL . 'candidato/entrevistas.php', 'calendar', 'Entrevistas', $pagina === 'entrevistas.php') ?>
            <?= itemMenu(BASE_URL . 'candidato/notificacoes.php', 'bell', 'Notificações', $pagina === 'notificacoes.php', $naoLidas) ?>
        </ul>
        <div class="sv-grupo"><span>Conta</span></div>
        <ul>
            <?= itemMenu(BASE_URL . 'candidato/perfil.php', 'user', 'Meu Perfil', $pagina === 'perfil.php') ?>
        </ul>
    </nav>
    <ul class="sv-rodape">
        <?= itemMenu(BASE_URL . 'candidato/logout.php', 'logout', 'Sair', false) ?>
    </ul>
</aside>
<script src="<?= BASE_URL ?>assets/js/splitview.js?v=<?= versaoAsset('assets/js/splitview.js') ?>"></script>
