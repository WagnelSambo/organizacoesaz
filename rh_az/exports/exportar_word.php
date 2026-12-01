<?php
require_once __DIR__ . '/../config/auth.php';
exigirLoginInterno();
require_once __DIR__ . '/dados_relatorio.php';

$tipo = $_GET['tipo'] ?? 'vagas';
$estado = $_GET['estado'] ?? '';
[$titulo, $linhas] = obterDadosRelatorio($tipo, $estado);

header('Content-Type: application/msword; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $tipo . '_' . date('Ymd_His') . '.doc"');
?>
<html>
<head><meta charset="UTF-8">
<style>
body{font-family:'Times New Roman',serif;font-size:12pt;}
h1{color:#0b2559;font-size:16pt;text-align:center;}
table{width:100%;border-collapse:collapse;margin-top:16px;}
th,td{border:1px solid #333;padding:6px 8px;font-size:10.5pt;}
th{background:#0b2559;color:#fff;}
.rodape{margin-top:24px;font-size:9pt;color:#555;text-align:right;}
</style>
</head>
<body>
<p style="text-align:center;"><img src="<?= BASE_URL ?>assets/img/logo.png" height="46" alt="AZ"></p>
<h1><?= htmlspecialchars($titulo) ?></h1>
<p style="text-align:center;">Empresa AZ — Emitido em <?= date('d/m/Y H:i') ?></p>
<table>
<?php if (!empty($linhas)): ?>
    <tr><?php foreach (array_keys($linhas[0]) as $coluna): ?><th><?= htmlspecialchars($coluna) ?></th><?php endforeach; ?></tr>
    <?php foreach ($linhas as $linha): ?>
    <tr><?php foreach ($linha as $valor): ?><td><?= htmlspecialchars((string)$valor) ?></td><?php endforeach; ?></tr>
    <?php endforeach; ?>
<?php else: ?>
    <tr><td>Sem dados disponíveis.</td></tr>
<?php endif; ?>
</table>
<p class="rodape">Documento gerado automaticamente pelo Sistema RH AZ.</p>
</body>
</html>
