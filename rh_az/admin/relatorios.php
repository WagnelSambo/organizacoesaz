<?php
require_once __DIR__ . '/../config/auth.php';
exigirLoginInterno();
?>
<!DOCTYPE html>
<html lang="pt">
<head><meta charset="UTF-8"><title>Relatórios — RH AZ</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="stylesheet" href="<?= BASE_URL ?>assets/css/estilo.css?v=<?= versaoAsset('assets/css/estilo.css') ?>">
<link rel="icon" type="image/png" href="<?= BASE_URL ?>assets/img/favicon.png"></head>
<body>
<div class="layout">
<?php include __DIR__ . '/../includes/sidebar_admin.php'; ?>
<main class="conteudo">
    <div class="topbar"><h2>Relatórios</h2></div>

    <div class="grid-cards">
        <div class="card destaque-azul">
            <h3 style="margin-top:0;">Relatório de Vagas</h3>
            <p class="rotulo">Todas as vagas publicadas, encerradas e respetivo número de candidaturas.</p>
            <div class="exportar" style="margin-top:14px;">
                <a href="../exports/exportar_pdf.php?tipo=vagas" target="_blank">⬇ PDF</a>
                <a href="../exports/exportar_excel.php?tipo=vagas">⬇ Excel</a>
                <a href="../exports/exportar_word.php?tipo=vagas">⬇ Word</a>
            </div>
        </div>
        <div class="card destaque-dourado">
            <h3 style="margin-top:0;">Relatório de Candidatos</h3>
            <p class="rotulo">Lista completa de candidatos registados na plataforma.</p>
            <div class="exportar" style="margin-top:14px;">
                <a href="../exports/exportar_pdf.php?tipo=candidatos" target="_blank">⬇ PDF</a>
                <a href="../exports/exportar_excel.php?tipo=candidatos">⬇ Excel</a>
                <a href="../exports/exportar_word.php?tipo=candidatos">⬇ Word</a>
            </div>
        </div>
        <div class="card destaque-verde">
            <h3 style="margin-top:0;">Relatório de Candidaturas</h3>
            <p class="rotulo">Estado de todas as candidaturas: aprovados, reprovados e em análise.</p>
            <div class="exportar" style="margin-top:14px;">
                <a href="../exports/exportar_pdf.php?tipo=candidaturas" target="_blank">⬇ PDF</a>
                <a href="../exports/exportar_excel.php?tipo=candidaturas">⬇ Excel</a>
                <a href="../exports/exportar_word.php?tipo=candidaturas">⬇ Word</a>
            </div>
        </div>
        <div class="card destaque-amarelo">
            <h3 style="margin-top:0;">Relatório de Entrevistas</h3>
            <p class="rotulo">Agenda completa com entrevistador, estado, resultado e pontuação.</p>
            <div class="exportar" style="margin-top:14px;">
                <a href="../exports/exportar_pdf.php?tipo=entrevistas" target="_blank">⬇ PDF</a>
                <a href="../exports/exportar_excel.php?tipo=entrevistas">⬇ Excel</a>
                <a href="../exports/exportar_word.php?tipo=entrevistas">⬇ Word</a>
            </div>
        </div>
    </div>

    <div class="painel">
        <p><strong>Nota:</strong> a impressão direta está disponível em cada listagem através do botão "🖨 Imprimir",
        que usa a função de impressão do navegador (<code>window.print()</code>) com uma folha de estilo dedicada.</p>
    </div>
</main>
</div>
</body>
</html>
