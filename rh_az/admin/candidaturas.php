<?php
require_once __DIR__ . '/../config/auth.php';
exigirLoginInterno();
$pdo = getConexao();

$filtroEstado = $_GET['estado'] ?? '';
$filtroVaga   = (int)($_GET['vaga'] ?? 0);
$busca        = trim($_GET['q'] ?? '');
$queryFiltros = http_build_query(array_filter(['estado' => $filtroEstado, 'vaga' => $filtroVaga ?: null, 'q' => $busca]));

// Alterar estado (POST + CSRF; deixou de ser possível por ligação GET)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_validar();
    $novo = $_POST['novo_estado'] ?? '';
    if (in_array($novo, ['em_analise', 'pre_selecionado', 'aprovado', 'reprovado'], true)) {
        if (alterarEstadoCandidatura($pdo, (int)($_POST['id'] ?? 0), $novo, (int)$_SESSION['utilizador_id'])) {
            flash('sucesso', 'Estado atualizado e candidato notificado.');
        } else {
            flash('erro', 'Não foi possível alterar o estado.');
        }
    }
    redirecionar('candidaturas.php' . ($queryFiltros ? '?' . $queryFiltros : ''));
}

$sql = "SELECT c.*, cd.nome_completo, cd.email, v.titulo,
            (SELECT COUNT(*) FROM documentos_candidatura d WHERE d.id_candidatura = c.id_candidatura) AS n_docs,
            (SELECT COUNT(*) FROM documentos_candidatura d WHERE d.id_candidatura = c.id_candidatura AND d.estado_validacao = 'pendente') AS n_pendentes,
            (SELECT MIN(e.data_hora) FROM entrevistas e WHERE e.id_candidatura = c.id_candidatura
                AND e.estado IN ('agendada','confirmada','reagendamento_solicitado') AND e.data_hora >= NOW()) AS proxima_entrevista
        FROM candidaturas c
        JOIN candidatos cd ON cd.id_candidato = c.id_candidato
        JOIN vagas v ON v.id_vaga = c.id_vaga WHERE 1=1";
$params = [];
if ($filtroEstado !== '' && in_array($filtroEstado, ESTADOS_CANDIDATURA, true)) { $sql .= ' AND c.estado = :estado'; $params[':estado'] = $filtroEstado; } else { $filtroEstado = ''; }
if ($filtroVaga > 0) { $sql .= ' AND c.id_vaga = :vaga'; $params[':vaga'] = $filtroVaga; }
if ($busca !== '')   { $sql .= ' AND (cd.nome_completo LIKE :q OR cd.email LIKE :q2)'; $params[':q'] = "%$busca%"; $params[':q2'] = "%$busca%"; }
$sql .= ' ORDER BY c.data_candidatura DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$candidaturas = $stmt->fetchAll();
$vagasLista = $pdo->query('SELECT id_vaga, titulo FROM vagas ORDER BY data_publicacao DESC')->fetchAll();
?>
<!DOCTYPE html>
<html lang="pt">
<head><meta charset="UTF-8"><title>Candidaturas — RH AZ</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="stylesheet" href="<?= BASE_URL ?>assets/css/estilo.css?v=<?= versaoAsset('assets/css/estilo.css') ?>">
<link rel="icon" type="image/png" href="<?= BASE_URL ?>assets/img/favicon.png"></head>
<body>
<div class="layout">
<?php include __DIR__ . '/../includes/sidebar_admin.php'; ?>
<main class="conteudo">
    <div class="topbar"><h2>Gestão de Candidaturas</h2></div>
    <?= mostrarFlash() ?>

    <div class="barra-ferramentas">
        <form method="GET" style="display:flex;gap:8px;flex-wrap:wrap;">
            <input type="text" name="q" value="<?= e($busca) ?>" placeholder="Nome ou e-mail" style="padding:9px 12px;border:1px solid var(--cinza-borda);border-radius:8px;">
            <select name="vaga" onchange="this.form.submit()">
                <option value="0">Todas as vagas</option>
                <?php foreach ($vagasLista as $v): ?><option value="<?= (int)$v['id_vaga'] ?>" <?= $filtroVaga === (int)$v['id_vaga'] ? 'selected' : '' ?>><?= e($v['titulo']) ?></option><?php endforeach; ?>
            </select>
            <select name="estado" onchange="this.form.submit()">
                <option value="">Todos os Estados</option>
                <?php foreach (ESTADOS_CANDIDATURA as $est): ?><option value="<?= e($est) ?>" <?= $filtroEstado === $est ? 'selected' : '' ?>><?= e(ROTULOS_ESTADO[$est]) ?></option><?php endforeach; ?>
            </select>
            <button class="btn-pequeno" type="submit">Filtrar</button>
        </form>
        <div class="exportar">
            <a href="../exports/exportar_pdf.php?tipo=candidaturas&estado=<?= e($filtroEstado) ?>" target="_blank">⬇ PDF</a>
            <a href="../exports/exportar_excel.php?tipo=candidaturas&estado=<?= e($filtroEstado) ?>">⬇ Excel</a>
            <a href="../exports/exportar_word.php?tipo=candidaturas&estado=<?= e($filtroEstado) ?>">⬇ Word</a>
            <a href="#" onclick="window.print();return false;">🖨 Imprimir</a>
        </div>
    </div>

    <div class="painel">
        <table class="tabela-dados">
            <tr><th>Candidato</th><th>Vaga</th><th>Data</th><th>Estado</th><th>Documentos</th><th>Entrevista</th><th>Ações</th></tr>
            <?php foreach ($candidaturas as $c): $final = in_array($c['estado'], ESTADOS_FINAIS, true); ?>
            <tr>
                <td><a href="candidatura_ver.php?id=<?= (int)$c['id_candidatura'] ?>"><strong><?= e($c['nome_completo']) ?></strong></a><br><small><?= e($c['email']) ?></small></td>
                <td><?= e($c['titulo']) ?></td>
                <td><?= dataPT($c['data_candidatura'], false) ?></td>
                <td><?= selo($c['estado']) ?></td>
                <td><?= (int)$c['n_docs'] ?><?php if ($c['n_pendentes'] > 0): ?> <span class="selo selo-amarelo"><?= (int)$c['n_pendentes'] ?> por validar</span><?php endif; ?></td>
                <td><?= $c['proxima_entrevista'] ? e(dataPT($c['proxima_entrevista'])) : '—' ?></td>
                <td class="acoes">
                    <a class="ver" href="candidatura_ver.php?id=<?= (int)$c['id_candidatura'] ?>">Ver</a>
                    <?php if (!$final): ?>
                    <a class="ver" href="entrevistas.php?nova=<?= (int)$c['id_candidatura'] ?>">Agendar</a>
                    <form method="POST" style="display:inline"><?= csrf_campo() ?><input type="hidden" name="id" value="<?= (int)$c['id_candidatura'] ?>">
                        <button class="link-btn" name="novo_estado" value="pre_selecionado">Pré-selecionar</button>
                        <button class="link-btn aprovar" name="novo_estado" value="aprovado" onclick="return confirm('Aprovar candidato?')">Aprovar</button>
                        <button class="link-btn reprovar" name="novo_estado" value="reprovado" onclick="return confirm('Reprovar candidato?')">Reprovar</button>
                    </form>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($candidaturas)): ?><tr><td colspan="7">Nenhuma candidatura encontrada.</td></tr><?php endif; ?>
        </table>
    </div>
</main>
</div>
</body>
</html>
