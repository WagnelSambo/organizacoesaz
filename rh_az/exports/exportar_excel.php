<?php
require_once __DIR__ . '/../config/auth.php';
exigirLoginInterno();
require_once __DIR__ . '/dados_relatorio.php';

$tipo = $_GET['tipo'] ?? 'vagas';
$estado = $_GET['estado'] ?? '';
[$titulo, $linhas] = obterDadosRelatorio($tipo, $estado);

header('Content-Type: application/vnd.ms-excel; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $tipo . '_' . date('Ymd_His') . '.xls"');

echo "\xEF\xBB\xBF"; // BOM para acentuação correta no Excel
echo "<table border='1'>";
echo "<tr><th colspan='" . (count($linhas[0] ?? []) ?: 1) . "' style='font-size:16px;background:#0b2559;color:#fff;'>"
     . htmlspecialchars($titulo) . "</th></tr>";

if (!empty($linhas)) {
    echo "<tr>";
    foreach (array_keys($linhas[0]) as $coluna) {
        echo "<th style='background:#e4ecfc;'>" . htmlspecialchars($coluna) . "</th>";
    }
    echo "</tr>";
    foreach ($linhas as $linha) {
        echo "<tr>";
        foreach ($linha as $valor) {
            echo "<td>" . htmlspecialchars((string)$valor) . "</td>";
        }
        echo "</tr>";
    }
} else {
    echo "<tr><td>Sem dados disponíveis.</td></tr>";
}
echo "</table>";
