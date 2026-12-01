<?php
// Barra superior das páginas públicas — menu recolhível com botão animado
$np_pagina = basename($_SERVER['PHP_SELF']);
$np_dir    = basename(dirname($_SERVER['PHP_SELF']));
$np_itens = [
    ['index.php',              'briefcase', 'Vagas abertas',     'Veja as oportunidades disponíveis',   $np_pagina === 'index.php' && $np_dir !== 'candidato' && $np_dir !== 'admin'],
    ['candidato/cadastro.php', 'user',      'Criar conta',       'Registe-se para se candidatar',        $np_pagina === 'cadastro.php'],
    ['candidato/login.php',    'login',     'Área do Candidato', 'Entre e acompanhe as candidaturas',    $np_dir === 'candidato' && $np_pagina !== 'cadastro.php'],
    ['admin/login.php',        'lock',      'Administração',     'Acesso reservado à equipa de RH',      $np_dir === 'admin'],
];
?>
<header class="navbar-publica" id="np">
    <a class="logo" href="<?= BASE_URL ?>index.php"><img src="<?= BASE_URL ?>assets/img/logo-claro.png" alt="AZ — Organizações, Prestação de Serviços"><span>Recrutamento Online</span></a>

    <button type="button" class="np-toggle" aria-expanded="false" aria-controls="np-menu" aria-label="Abrir menu">
        <span class="np-rotulo">Menu</span>
        <span class="np-barras" aria-hidden="true"><i></i><i></i><i></i></span>
    </button>

    <nav class="np-menu" id="np-menu" aria-label="Menu principal">
        <div class="np-cabecalho">Navegação</div>
        <ul>
            <?php foreach ($np_itens as $i => [$href, $ico, $titulo, $sub, $ativo]): ?>
            <li style="--i:<?= $i ?>">
                <a class="np-item<?= $ativo ? ' ativo' : '' ?>" href="<?= BASE_URL . $href ?>"<?= $ativo ? ' aria-current="page"' : '' ?>>
                    <span class="np-ico"><?= icone($ico) ?></span>
                    <span class="np-txt"><strong><?= e($titulo) ?></strong><small><?= e($sub) ?></small></span>
                    <span class="np-seta" aria-hidden="true">›</span>
                </a>
            </li>
            <?php endforeach; ?>
        </ul>
    </nav>
</header>
<div class="np-fundo" aria-hidden="true"></div>
<script src="<?= BASE_URL ?>assets/js/navpublica.js?v=<?= versaoAsset('assets/js/navpublica.js') ?>"></script>
