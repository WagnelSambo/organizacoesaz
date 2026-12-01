<?php
require_once __DIR__ . '/../config/auth.php';
exigirLoginInterno();
$pdo = getConexao();
$msg = '';

// Criar nova vaga
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['criar_vaga'])) {
    csrf_validar();
    $docsEscolhidos = array_values(array_intersect(array_keys(DOC_TIPOS), (array)($_POST['docs_obrigatorios'] ?? [])));
    $stmt = $pdo->prepare(
        "INSERT INTO vagas (id_departamento, id_utilizador_criador, titulo, descricao, requisitos,
            tipo_contrato, regime, localizacao, numero_vagas, salario_min, salario_max, data_limite, estado, documentos_obrigatorios)
         VALUES (:dep,:user,:tit,:desc,:req,:tipo,:regime,:local,:num,:smin,:smax,:limite,'publicada',:docs)"
    );
    $stmt->execute([
        ':dep'=>$_POST['id_departamento'], ':user'=>$_SESSION['utilizador_id'],
        ':tit'=>limpar($_POST['titulo']), ':desc'=>limpar($_POST['descricao']), ':req'=>limpar($_POST['requisitos']),
        ':tipo'=>$_POST['tipo_contrato'], ':regime'=>$_POST['regime'], ':local'=>limpar($_POST['localizacao']),
        ':num'=>$_POST['numero_vagas'], ':smin'=>$_POST['salario_min'] ?: null, ':smax'=>$_POST['salario_max'] ?: null,
        ':limite'=>$_POST['data_limite'], ':docs'=>implode(',', $docsEscolhidos),
    ]);
    $msg = 'Vaga publicada com sucesso.';
}

// Encerrar vaga
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['encerrar'])) {
    csrf_validar();
    $pdo->prepare("UPDATE vagas SET estado='encerrada' WHERE id_vaga=:id")->execute([':id'=>(int)$_POST['encerrar']]);
    header('Location: vagas.php'); exit;
}

$departamentos = $pdo->query("SELECT * FROM departamentos WHERE estado='ativo' ORDER BY nome")->fetchAll();
$vagas = $pdo->query(
    "SELECT v.*, d.nome AS departamento,
        (SELECT COUNT(*) FROM candidaturas c WHERE c.id_vaga=v.id_vaga) AS total_candidaturas
     FROM vagas v JOIN departamentos d ON d.id_departamento=v.id_departamento
     ORDER BY v.data_publicacao DESC"
)->fetchAll();
?>
<!DOCTYPE html>
<html lang="pt">
<head><meta charset="UTF-8"><title>Gestão de Vagas — RH AZ</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="stylesheet" href="<?= BASE_URL ?>assets/css/estilo.css?v=<?= versaoAsset('assets/css/estilo.css') ?>">
<link rel="icon" type="image/png" href="<?= BASE_URL ?>assets/img/favicon.png"></head>
<body>
<div class="layout">
<?php include __DIR__ . '/../includes/sidebar_admin.php'; ?>
<main class="conteudo">
    <div class="topbar"><h2>Gestão de Vagas</h2></div>
    <?= mostrarFlash() ?>
    <?php if ($msg): ?><div class="mensagem-sucesso"><?= e($msg) ?></div><?php endif; ?>

    <div class="painel">
        <h3>Publicar Nova Vaga</h3>
        <form method="POST">
            <input type="hidden" name="criar_vaga" value="1">
            <?= csrf_campo() ?>
            <div class="linha-2">
                <div class="campo"><label>Título</label><input type="text" name="titulo" required></div>
                <div class="campo"><label>Departamento</label>
                    <select name="id_departamento" required>
                        <?php foreach ($departamentos as $d): ?>
                        <option value="<?= $d['id_departamento'] ?>"><?= htmlspecialchars($d['nome']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="campo"><label>Descrição</label><textarea name="descricao" rows="3" required></textarea></div>
            <div class="campo"><label>Requisitos</label><textarea name="requisitos" rows="3" required></textarea></div>
            <div class="linha-2">
                <div class="campo"><label>Tipo de Contrato</label>
                    <select name="tipo_contrato">
                        <option>Efetivo</option><option>Prazo Certo</option><option>Estágio</option><option>Temporário</option>
                    </select>
                </div>
                <div class="campo"><label>Regime</label>
                    <select name="regime"><option>Presencial</option><option>Remoto</option><option>Híbrido</option></select>
                </div>
            </div>
            <div class="linha-2">
                <div class="campo"><label>Localização</label><input type="text" name="localizacao" required></div>
                <div class="campo"><label>Nº de Vagas</label><input type="number" name="numero_vagas" value="1" min="1" required></div>
            </div>
            <div class="linha-2">
                <div class="campo"><label>Salário Mínimo (Kz)</label><input type="number" step="0.01" name="salario_min"></div>
                <div class="campo"><label>Salário Máximo (Kz)</label><input type="number" step="0.01" name="salario_max"></div>
            </div>
            <div class="campo"><label>Data Limite de Candidatura</label><input type="date" name="data_limite" required></div>
            <div class="campo"><label>Documentos obrigatórios na candidatura</label>
                <div class="checks">
                    <?php foreach (DOC_TIPOS as $k => $rotulo): ?>
                    <label><input type="checkbox" name="docs_obrigatorios[]" value="<?= e($k) ?>" <?= in_array($k, ['curriculo','bi'], true) ? 'checked' : '' ?>> <?= e($rotulo) ?></label>
                    <?php endforeach; ?>
                </div>
                <small>O candidato só consegue submeter depois de anexar estes documentos.</small>
            </div>
            <button type="submit" class="btn-largo">Publicar Vaga</button>
        </form>
    </div>

    <div class="painel">
        <h3>Vagas Registadas</h3>
        <table class="tabela-dados">
            <tr><th>Título</th><th>Departamento</th><th>Candidaturas</th><th>Prazo</th><th>Estado</th><th>Ações</th></tr>
            <?php foreach ($vagas as $v): ?>
            <tr>
                <td><?= htmlspecialchars($v['titulo']) ?></td>
                <td><?= htmlspecialchars($v['departamento']) ?></td>
                <td><a href="candidaturas.php?vaga=<?= (int)$v['id_vaga'] ?>"><?= (int)$v['total_candidaturas'] ?></a></td>
                <td><?= date('d/m/Y', strtotime($v['data_limite'])) ?></td>
                <td><span class="selo selo-<?= $v['estado']==='publicada'?'verde':'vermelho' ?>"><?= ucfirst($v['estado']) ?></span></td>
                <td class="acoes">
                    <a class="ver" href="vaga_editar.php?id=<?= (int)$v['id_vaga'] ?>">Editar</a>
                    <?php if ($v['estado']==='publicada'): ?>
                    <form method="POST" style="display:inline" onsubmit="return confirm('Encerrar esta vaga?')"><?= csrf_campo() ?><button class="link-btn reprovar" name="encerrar" value="<?= (int)$v['id_vaga'] ?>">Encerrar</button></form>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
        </table>
    </div>
</main>
</div>
</body>
</html>
