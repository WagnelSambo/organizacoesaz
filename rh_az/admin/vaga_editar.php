<?php
require_once __DIR__ . '/../config/auth.php';
exigirLoginInterno();
$pdo = getConexao();
$id = (int)($_GET['id'] ?? 0);

$s = $pdo->prepare('SELECT * FROM vagas WHERE id_vaga = :id');
$s->execute([':id' => $id]);
$vaga = $s->fetch();
if (!$vaga) { http_response_code(404); die('Vaga não encontrada.'); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_validar();
    $titulo = texto($_POST['titulo'] ?? '');
    $desc = texto($_POST['descricao'] ?? '');
    $req = texto($_POST['requisitos'] ?? '');
    $local = texto($_POST['localizacao'] ?? '');
    $num = (int)($_POST['numero_vagas'] ?? 0);
    $smin = ($_POST['salario_min'] ?? '') === '' ? null : (float)$_POST['salario_min'];
    $smax = ($_POST['salario_max'] ?? '') === '' ? null : (float)$_POST['salario_max'];
    $limite = DateTime::createFromFormat('Y-m-d', (string)($_POST['data_limite'] ?? ''));
    $estado = $_POST['estado'] ?? '';
    $docs = array_values(array_intersect(array_keys(DOC_TIPOS), (array)($_POST['docs_obrigatorios'] ?? [])));
    $dep = $pdo->prepare('SELECT COUNT(*) FROM departamentos WHERE id_departamento = :id');
    $dep->execute([':id' => (int)($_POST['id_departamento'] ?? 0)]);

    $erro = null;
    if ($titulo === '' || $desc === '' || $req === '' || $local === '') $erro = 'Preencha título, descrição, requisitos e localização.';
    elseif (!(int)$dep->fetchColumn()) $erro = 'Departamento inválido.';
    elseif (!in_array($_POST['tipo_contrato'] ?? '', ['Efetivo', 'Prazo Certo', 'Estágio', 'Temporário'], true)
         || !in_array($_POST['regime'] ?? '', ['Presencial', 'Remoto', 'Híbrido'], true)) $erro = 'Contrato ou regime inválidos.';
    elseif (!in_array($estado, ['rascunho', 'publicada', 'encerrada', 'cancelada'], true)) $erro = 'Estado inválido.';
    elseif ($num < 1) $erro = 'O número de vagas deve ser pelo menos 1.';
    elseif ($smin !== null && $smax !== null && $smin > $smax) $erro = 'O salário mínimo não pode ser superior ao máximo.';
    elseif (!$limite) $erro = 'Data limite inválida.';
    elseif ($estado === 'publicada' && $limite->format('Y-m-d') < date('Y-m-d')) $erro = 'Para publicar a vaga, a data limite não pode estar no passado.';

    if ($erro) {
        flash('erro', $erro);
    } else {
        $pdo->prepare('UPDATE vagas SET id_departamento=:dep, titulo=:t, descricao=:d, requisitos=:r, tipo_contrato=:tc, regime=:rg,
                       localizacao=:l, numero_vagas=:n, salario_min=:smin, salario_max=:smax, data_limite=:lim, estado=:e,
                       documentos_obrigatorios=:docs WHERE id_vaga=:id')
            ->execute([':dep' => (int)$_POST['id_departamento'], ':t' => mb_substr($titulo, 0, 150), ':d' => $desc, ':r' => $req,
                       ':tc' => $_POST['tipo_contrato'], ':rg' => $_POST['regime'], ':l' => mb_substr($local, 0, 120), ':n' => $num,
                       ':smin' => $smin, ':smax' => $smax, ':lim' => $limite->format('Y-m-d'), ':e' => $estado,
                       ':docs' => implode(',', $docs), ':id' => $id]);
        flash('sucesso', 'Vaga atualizada.');
        redirecionar('vagas.php');
    }
    redirecionar('vaga_editar.php?id=' . $id);
}

$departamentos = $pdo->query('SELECT id_departamento, nome FROM departamentos ORDER BY nome')->fetchAll();
$docsAtuais = documentosObrigatorios($vaga['documentos_obrigatorios']);
?>
<!DOCTYPE html>
<html lang="pt">
<head><meta charset="UTF-8"><title>Editar vaga — RH AZ</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="stylesheet" href="<?= BASE_URL ?>assets/css/estilo.css?v=<?= versaoAsset('assets/css/estilo.css') ?>">
<link rel="icon" type="image/png" href="<?= BASE_URL ?>assets/img/favicon.png"></head>
<body>
<div class="layout">
<?php include __DIR__ . '/../includes/sidebar_admin.php'; ?>
<main class="conteudo">
    <div class="topbar"><h2>Editar vaga</h2><a class="btn-sec" href="vagas.php">← Vagas</a></div>
    <?= mostrarFlash() ?>
    <div class="painel" style="max-width:820px;">
        <form method="POST"><?= csrf_campo() ?>
            <div class="linha-2">
                <div class="campo"><label>Título</label><input type="text" name="titulo" value="<?= e($vaga['titulo']) ?>" required></div>
                <div class="campo"><label>Departamento</label><select name="id_departamento">
                    <?php foreach ($departamentos as $d): ?><option value="<?= (int)$d['id_departamento'] ?>" <?= (int)$vaga['id_departamento'] === (int)$d['id_departamento'] ? 'selected' : '' ?>><?= e($d['nome']) ?></option><?php endforeach; ?></select></div>
            </div>
            <div class="campo"><label>Descrição</label><textarea name="descricao" rows="4" required><?= e($vaga['descricao']) ?></textarea></div>
            <div class="campo"><label>Requisitos</label><textarea name="requisitos" rows="4" required><?= e($vaga['requisitos']) ?></textarea></div>
            <div class="linha-2">
                <div class="campo"><label>Tipo de contrato</label><select name="tipo_contrato"><?php foreach (['Efetivo', 'Prazo Certo', 'Estágio', 'Temporário'] as $t): ?><option <?= $vaga['tipo_contrato'] === $t ? 'selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?></select></div>
                <div class="campo"><label>Regime</label><select name="regime"><?php foreach (['Presencial', 'Remoto', 'Híbrido'] as $r): ?><option <?= $vaga['regime'] === $r ? 'selected' : '' ?>><?= e($r) ?></option><?php endforeach; ?></select></div>
            </div>
            <div class="linha-2">
                <div class="campo"><label>Localização</label><input type="text" name="localizacao" value="<?= e($vaga['localizacao']) ?>" required></div>
                <div class="campo"><label>Nº de vagas</label><input type="number" name="numero_vagas" min="1" value="<?= (int)$vaga['numero_vagas'] ?>" required></div>
            </div>
            <div class="linha-2">
                <div class="campo"><label>Salário mínimo (Kz)</label><input type="number" step="0.01" name="salario_min" value="<?= e($vaga['salario_min']) ?>"></div>
                <div class="campo"><label>Salário máximo (Kz)</label><input type="number" step="0.01" name="salario_max" value="<?= e($vaga['salario_max']) ?>"></div>
            </div>
            <div class="linha-2">
                <div class="campo"><label>Data limite</label><input type="date" name="data_limite" value="<?= e($vaga['data_limite']) ?>" required></div>
                <div class="campo"><label>Estado</label><select name="estado"><?php foreach (['rascunho' => 'Rascunho', 'publicada' => 'Publicada', 'encerrada' => 'Encerrada', 'cancelada' => 'Cancelada'] as $k => $r): ?><option value="<?= e($k) ?>" <?= $vaga['estado'] === $k ? 'selected' : '' ?>><?= e($r) ?></option><?php endforeach; ?></select></div>
            </div>
            <div class="campo"><label>Documentos obrigatórios</label><div class="checks">
                <?php foreach (DOC_TIPOS as $k => $rotulo): ?><label><input type="checkbox" name="docs_obrigatorios[]" value="<?= e($k) ?>" <?= in_array($k, $docsAtuais, true) ? 'checked' : '' ?>> <?= e($rotulo) ?></label><?php endforeach; ?></div>
                <small>Alterar esta lista não afeta candidaturas já submetidas.</small></div>
            <button class="btn-largo" type="submit">Guardar alterações</button>
        </form>
    </div>
</main>
</div>
</body>
</html>
