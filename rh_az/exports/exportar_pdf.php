<?php
require_once __DIR__ . '/../config/auth.php';
exigirLoginInterno();
require_once __DIR__ . '/dados_relatorio.php';

$tipo = $_GET['tipo'] ?? 'vagas';
$estado = $_GET['estado'] ?? '';
[$titulo, $linhas] = obterDadosRelatorio($tipo, $estado);

$html = '<html><head><meta charset="UTF-8"><style>
body{font-family:Helvetica,Arial,sans-serif;font-size:11px;color:#1c2333;}
h1{color:#0b2559;font-size:18px;text-align:center;margin-bottom:2px;}
p.sub{text-align:center;color:#5b6478;margin-top:0;font-size:10px;}
table{width:100%;border-collapse:collapse;margin-top:14px;}
th{background:#0b2559;color:#fff;padding:6px;text-align:left;font-size:10px;}
td{padding:5px 6px;border-bottom:1px solid #ddd;font-size:10px;}
</style></head><body>';
$logoFicheiro = __DIR__ . '/../assets/img/logo.png';
if (is_file($logoFicheiro)) {
    $html .= '<div style="text-align:center"><img src="data:image/png;base64,' . base64_encode(file_get_contents($logoFicheiro)) . '" style="height:46px" alt="AZ"></div>';
}
$html .= '<h1>' . htmlspecialchars($titulo) . '</h1>';
$html .= '<p class="sub">Empresa AZ &mdash; Emitido em ' . date('d/m/Y H:i') . '</p>';
$html .= '<table>';
if (!empty($linhas)) {
    $html .= '<tr>';
    foreach (array_keys($linhas[0]) as $coluna) { $html .= '<th>' . htmlspecialchars($coluna) . '</th>'; }
    $html .= '</tr>';
    foreach ($linhas as $linha) {
        $html .= '<tr>';
        foreach ($linha as $valor) { $html .= '<td>' . htmlspecialchars((string)$valor) . '</td>'; }
        $html .= '</tr>';
    }
} else {
    $html .= '<tr><td>Sem dados disponíveis.</td></tr>';
}
$html .= '</table></body></html>';

$autoload = __DIR__ . '/../vendor/autoload.php';

if (file_exists($autoload)) {
    // Requer: composer require dompdf/dompdf
    require_once $autoload;
    $dompdf = new \Dompdf\Dompdf();
    $dompdf->loadHtml($html);
    $dompdf->setPaper('A4', 'landscape');
    $dompdf->render();
    $dompdf->stream($tipo . '_' . date('Ymd_His') . '.pdf', ['Attachment' => false]);
    exit;
}

// --- ALTERNATIVA: sem Dompdf instalado, mostra página pronta para "Imprimir > Guardar como PDF" ---
echo $html . '<script>window.onload = function(){ window.print(); };</script>';
