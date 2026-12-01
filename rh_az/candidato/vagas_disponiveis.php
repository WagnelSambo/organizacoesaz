<?php
require_once __DIR__ . '/../config/auth.php';
exigirLoginCandidato();
$pdo = getConexao();
$idCandidato = (int)$_SESSION['candidato_id'];

$q      = trim($_GET['q'] ?? '');
$dep    = (int)($_GET['dep'] ?? 0);
$tipo   = $_GET['tipo'] ?? '';
$regime = $_GET['regime'] ?? '';

$sql = "SELECT v.*, d.nome AS departamento,
            (SELECT COUNT(*) FROM candidaturas c WHERE c.id_vaga = v.id_vaga AND c.id_candidato = :cd) AS ja_candidatou
        FROM vagas v JOIN departamentos d ON d.id_departamento = v.id_departamento
        WHERE v.estado = 'publicada' AND v.data_limite >= CURDATE()";
$params = [':cd' => $idCandidato];
if ($q !== '')      { $sql .= ' AND (v.titulo LIKE :q OR v.descricao LIKE :q2)'; $params[':q'] = "%$q%"; $params[':q2'] = "%$q%"; }
if ($dep > 0)       { $sql .= ' AND v.id_departamento = :dep'; $params[':dep'] = $dep; }
if (in_array($tipo, ['Efetivo', 'Prazo Certo', 'Estágio', 'Temporário'], true))   { $sql .= ' AND v.tipo_contrato = :tipo'; $params[':tipo'] = $tipo; }
if (in_array($regime, ['Presencial', 'Remoto', 'Híbrido'], true))                 { $sql .= ' AND v.regime = :regime'; $params[':regime'] = $regime; }
$sql .= ' ORDER BY v.data_limite ASC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$vagas = $stmt->fetchAll();
$departamentos = $pdo->query("SELECT id_departamento, nome FROM departamentos WHERE estado='ativo' ORDER BY nome")->fetchAll();
?>
<!DOCTYPE html>
<html lang="pt">
<head><meta charset="UTF-8"><title>Vagas Disponíveis — RH AZ</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="stylesheet" href="<?= BASE_URL ?>assets/css/estilo.css?v=<?= versaoAsset('assets/css/estilo.css') ?>">
<link rel="icon" type="image/png" href="<?= BASE_URL ?>assets/img/favicon.png"></head>
<body>
<div class="layout">
<?php include __DIR__ . '/../includes/sidebar_candidato.php'; ?>
<main class="conteudo">
    <div class="topbar"><h2>Vagas Disponíveis</h2></div>
    <div class="painel">
        <form method="GET" class="linha-2" style="grid-template-columns:2fr 1.5fr 1fr 1fr auto;align-items:end;">
            <div class="campo" style="margin:0"><label>Pesquisar</label><input type="text" name="q" value="<?= e($q) ?>" placeholder="Título ou palavra-chave"></div>
            <div class="campo" style="margin:0"><label>Departamento</label>
                <select name="dep"><option value="0">Todos</option>
                <?php foreach ($departamentos as $d): ?><option value="<?= (int)$d['id_departamento'] ?>" <?= $dep === (int)$d['id_departamento'] ? 'selected' : '' ?>><?= e($d['nome']) ?></option><?php endforeach; ?>
                </select></div>
            <div class="campo" style="margin:0"><label>Contrato</label>
                <select name="tipo"><option value="">Todos</option>
                <?php foreach (['Efetivo', 'Prazo Certo', 'Estágio', 'Temporário'] as $t): ?><option <?= $tipo === $t ? 'selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?>
                </select></div>
            <div class="campo" style="margin:0"><label>Regime</label>
                <select name="regime"><option value="">Todos</option>
                <?php foreach (['Presencial', 'Remoto', 'Híbrido'] as $r): ?><option <?= $regime === $r ? 'selected' : '' ?>><?= e($r) ?></option><?php endforeach; ?>
                </select></div>
            <button class="btn-pequeno" type="submit">Filtrar</button>
        </form>
    </div>

    <div class="grid-cards">
        <?php if (empty($vagas)): ?><p>Nenhuma vaga corresponde aos filtros.</p><?php endif; ?>
        <?php foreach ($vagas as $v): $docs = documentosObrigatorios($v['documentos_obrigatorios']); ?>
        <div class="card destaque-azul">
            <h3 style="margin-top:0;"><?= e($v['titulo']) ?></h3>
            <p class="rotulo">🏢 <?= e($v['departamento']) ?> | 📍 <?= e($v['localizacao']) ?></p>
            <p class="rotulo"><?= e($v['tipo_contrato']) ?> · <?= e($v['regime']) ?> · <?= (int)$v['numero_vagas'] ?> vaga(s)</p>
            <p class="rotulo">Prazo: <?= dataPT($v['data_limite'], false) ?></p>
            <?php if ($docs): ?><p class="rotulo">📎 Documentos: <?= e(implode(', ', array_map(fn($t) => rotuloDoc($t), $docs))) ?></p><?php endif; ?>
            <?php if ($v['ja_candidatou']): ?>
                <span class="selo selo-verde" style="margin-top:10px;">Já candidatou</span>
            <?php else: ?>
                <a class="btn btn-dourado" style="margin-top:12px;" href="candidatar.php?vaga=<?= (int)$v['id_vaga'] ?>">Candidatar-me</a>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>
    </div>
</main>
</div>
</body>
</html>
