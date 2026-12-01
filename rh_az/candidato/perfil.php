<?php
require_once __DIR__ . '/../config/auth.php';
exigirLoginCandidato();
$pdo = getConexao();
$id = (int)$_SESSION['candidato_id'];
const NIVEIS = ['Ensino Médio', 'Bacharelato', 'Licenciatura', 'Mestrado', 'Doutoramento'];

function dataValida(?string $d): ?string
{
    $dt = DateTime::createFromFormat('Y-m-d', (string)$d);
    return ($dt && $dt->format('Y-m-d') === $d) ? $d : null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (postExcedeuLimite()) {
        flash('erro', 'O ficheiro excede o limite do servidor.');
        redirecionar('perfil.php');
    }
    csrf_validar();
    $acao = $_POST['acao'] ?? '';

    switch ($acao) {
        case 'dados':
            $nivel = $_POST['nivel_academico'] ?? '';
            $tel = texto($_POST['telefone'] ?? '');
            if (!in_array($nivel, NIVEIS, true) || $tel === '') {
                flash('erro', 'Preencha o telefone e escolha um nível académico válido.');
                break;
            }
            $pdo->prepare('UPDATE candidatos SET telefone=:t, provincia=:p, municipio=:m, endereco=:e, nivel_academico=:n WHERE id_candidato=:id')
                ->execute([':t' => mb_substr($tel, 0, 30), ':p' => mb_substr(texto($_POST['provincia'] ?? ''), 0, 60),
                           ':m' => mb_substr(texto($_POST['municipio'] ?? ''), 0, 60), ':e' => mb_substr(texto($_POST['endereco'] ?? ''), 0, 255),
                           ':n' => $nivel, ':id' => $id]);
            flash('sucesso', 'Dados atualizados.');
            break;

        case 'foto':
        case 'cv':
            $f = $_FILES['ficheiro'] ?? null;
            if (uploadSemFicheiro($f)) { flash('erro', 'Selecione um ficheiro.'); break; }
            $isFoto = $acao === 'foto';
            $dir = $isFoto ? UPLOAD_FOTO_DIR : UPLOAD_CV_DIR;
            $up = processarUpload($f, $dir, $isFoto ? FOTO_EXTENSOES : CV_EXTENSOES, $isFoto ? 2097152 : DOC_MAX_BYTES);
            if (!$up['ok']) { flash('erro', $up['erro']); break; }
            $col = $isFoto ? 'foto' : 'curriculo_pdf';
            $antigo = $pdo->prepare("SELECT $col FROM candidatos WHERE id_candidato=:id");
            $antigo->execute([':id' => $id]);
            apagarFicheiro($dir, $antigo->fetchColumn() ?: null);
            $pdo->prepare("UPDATE candidatos SET $col=:f WHERE id_candidato=:id")->execute([':f' => $up['ficheiro'], ':id' => $id]);
            flash('sucesso', $isFoto ? 'Fotografia atualizada.' : 'Currículo atualizado. Será usado automaticamente nas próximas candidaturas.');
            break;

        case 'prefs_email':
            $pdo->prepare('UPDATE candidatos SET notificacoes_email=:v WHERE id_candidato=:id')
                ->execute([':v' => isset($_POST['notificacoes_email']) ? 1 : 0, ':id' => $id]);
            flash('sucesso', 'Preferências de e-mail guardadas.');
            break;

        case 'senha':
            $s = $pdo->prepare('SELECT senha_hash FROM candidatos WHERE id_candidato=:id');
            $s->execute([':id' => $id]);
            $nova = (string)($_POST['senha_nova'] ?? '');
            if (!password_verify((string)($_POST['senha_atual'] ?? ''), (string)$s->fetchColumn())) {
                flash('erro', 'A senha atual está incorreta.');
            } elseif ($nova !== ($_POST['senha_confirmar'] ?? '')) {
                flash('erro', 'As senhas novas não coincidem.');
            } elseif (strlen($nova) < 8) {
                flash('erro', 'A nova senha deve ter no mínimo 8 caracteres.');
            } else {
                $pdo->prepare('UPDATE candidatos SET senha_hash=:h WHERE id_candidato=:id')
                    ->execute([':h' => password_hash($nova, PASSWORD_BCRYPT), ':id' => $id]);
                flash('sucesso', 'Senha alterada com sucesso.');
            }
            break;

        case 'add_exp':
            $ini = dataValida($_POST['data_inicio'] ?? null);
            $fimRaw = $_POST['data_fim'] ?? '';
            $fim = $fimRaw === '' ? null : dataValida($fimRaw);
            $empresa = texto($_POST['empresa'] ?? ''); $cargo = texto($_POST['cargo'] ?? '');
            if (!$ini || ($fimRaw !== '' && !$fim) || ($fim && $fim < $ini) || $empresa === '' || $cargo === '') {
                flash('erro', 'Verifique a empresa, o cargo e as datas da experiência.');
                break;
            }
            $pdo->prepare('INSERT INTO experiencias_profissionais (id_candidato, empresa, cargo, data_inicio, data_fim, descricao) VALUES (:c,:e,:ca,:i,:f,:d)')
                ->execute([':c' => $id, ':e' => mb_substr($empresa, 0, 120), ':ca' => mb_substr($cargo, 0, 100), ':i' => $ini, ':f' => $fim,
                           ':d' => mb_substr(texto($_POST['descricao'] ?? ''), 0, 500) ?: null]);
            flash('sucesso', 'Experiência adicionada.');
            break;

        case 'del_exp':
            $pdo->prepare('DELETE FROM experiencias_profissionais WHERE id_experiencia=:i AND id_candidato=:c')->execute([':i' => (int)($_POST['id'] ?? 0), ':c' => $id]);
            flash('sucesso', 'Experiência removida.');
            break;

        case 'add_form':
            $grau = $_POST['grau'] ?? ''; $ano = (int)($_POST['ano_conclusao'] ?? 0);
            $inst = texto($_POST['instituicao'] ?? ''); $curso = texto($_POST['curso'] ?? '');
            if (!in_array($grau, NIVEIS, true) || $ano < 1950 || $ano > (int)date('Y') + 6 || $inst === '' || $curso === '') {
                flash('erro', 'Verifique os dados da formação académica.');
                break;
            }
            $pdo->prepare('INSERT INTO formacoes_academicas (id_candidato, instituicao, curso, grau, ano_conclusao) VALUES (:c,:i,:cu,:g,:a)')
                ->execute([':c' => $id, ':i' => mb_substr($inst, 0, 150), ':cu' => mb_substr($curso, 0, 120), ':g' => $grau, ':a' => $ano]);
            flash('sucesso', 'Formação adicionada.');
            break;

        case 'del_form':
            $pdo->prepare('DELETE FROM formacoes_academicas WHERE id_formacao=:i AND id_candidato=:c')->execute([':i' => (int)($_POST['id'] ?? 0), ':c' => $id]);
            flash('sucesso', 'Formação removida.');
            break;

        case 'add_comp':
            $nivelC = $_POST['nivel'] ?? '';
            if (!in_array($nivelC, ['Básico', 'Intermédio', 'Avançado'], true) || (int)($_POST['id_competencia'] ?? 0) <= 0) {
                flash('erro', 'Selecione uma competência e o nível.');
                break;
            }
            $pdo->prepare('INSERT INTO candidato_competencia (id_candidato, id_competencia, nivel) VALUES (:c,:k,:n)
                           ON DUPLICATE KEY UPDATE nivel = VALUES(nivel)')
                ->execute([':c' => $id, ':k' => (int)$_POST['id_competencia'], ':n' => $nivelC]);
            flash('sucesso', 'Competência guardada.');
            break;

        case 'del_comp':
            $pdo->prepare('DELETE FROM candidato_competencia WHERE id_competencia=:k AND id_candidato=:c')->execute([':k' => (int)($_POST['id'] ?? 0), ':c' => $id]);
            flash('sucesso', 'Competência removida.');
            break;
    }
    redirecionar('perfil.php');
}

$s = $pdo->prepare('SELECT * FROM candidatos WHERE id_candidato=:id');
$s->execute([':id' => $id]);
$cd = $s->fetch();

$exps = $pdo->prepare('SELECT * FROM experiencias_profissionais WHERE id_candidato=:id ORDER BY data_inicio DESC');
$exps->execute([':id' => $id]); $exps = $exps->fetchAll();
$forms = $pdo->prepare('SELECT * FROM formacoes_academicas WHERE id_candidato=:id ORDER BY ano_conclusao DESC');
$forms->execute([':id' => $id]); $forms = $forms->fetchAll();
$comps = $pdo->prepare('SELECT k.id_competencia, k.nome, cc.nivel FROM candidato_competencia cc JOIN competencias k ON k.id_competencia=cc.id_competencia WHERE cc.id_candidato=:id ORDER BY k.nome');
$comps->execute([':id' => $id]); $comps = $comps->fetchAll();
$catalogo = $pdo->query('SELECT * FROM competencias ORDER BY nome')->fetchAll();

$itens = [$cd['telefone'], $cd['provincia'], $cd['municipio'], $cd['endereco'], $cd['foto'], $cd['curriculo_pdf'], $exps, $forms, $comps];
$preenchidos = count(array_filter($itens, fn($v) => !empty($v)));
$perc = (int)round($preenchidos / count($itens) * 100);
?>
<!DOCTYPE html>
<html lang="pt">
<head><meta charset="UTF-8"><title>Meu Perfil — RH AZ</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="stylesheet" href="<?= BASE_URL ?>assets/css/estilo.css?v=<?= versaoAsset('assets/css/estilo.css') ?>">
<link rel="icon" type="image/png" href="<?= BASE_URL ?>assets/img/favicon.png"></head>
<body>
<div class="layout">
<?php include __DIR__ . '/../includes/sidebar_candidato.php'; ?>
<main class="conteudo">
    <div class="topbar"><h2>Meu Perfil</h2></div>
    <?= mostrarFlash() ?>

    <div class="painel" style="display:flex;gap:20px;align-items:center;flex-wrap:wrap;">
        <?php if ($cd['foto']): ?><img class="foto-perfil" src="../download.php?t=foto&id=<?= $id ?>" alt="Fotografia">
        <?php else: ?><div class="foto-placeholder"><?= e(mb_strtoupper(mb_substr($cd['nome_completo'], 0, 1))) ?></div><?php endif; ?>
        <div style="flex:1;min-width:220px;">
            <h3 style="margin:0"><?= e($cd['nome_completo']) ?></h3>
            <p class="ajuda"><?= e($cd['email']) ?> · BI <?= e($cd['numero_bi']) ?></p>
            <div class="progresso"><div style="width:<?= $perc ?>%"></div></div>
            <p class="ajuda">Perfil completo a <?= $perc ?>% — perfis completos aceleram a triagem.</p>
        </div>
    </div>

    <div class="grid-2">
        <div class="painel">
            <h3>Dados de contacto e morada</h3>
            <form method="POST"><?= csrf_campo() ?><input type="hidden" name="acao" value="dados">
                <div class="campo"><label>Telefone</label><input type="text" name="telefone" value="<?= e($cd['telefone']) ?>" required></div>
                <div class="linha-2">
                    <div class="campo"><label>Província</label><input type="text" name="provincia" value="<?= e($cd['provincia']) ?>"></div>
                    <div class="campo"><label>Município</label><input type="text" name="municipio" value="<?= e($cd['municipio']) ?>"></div>
                </div>
                <div class="campo"><label>Endereço</label><input type="text" name="endereco" value="<?= e($cd['endereco']) ?>"></div>
                <div class="campo"><label>Nível académico</label><select name="nivel_academico">
                    <?php foreach (NIVEIS as $n): ?><option <?= $cd['nivel_academico'] === $n ? 'selected' : '' ?>><?= e($n) ?></option><?php endforeach; ?></select></div>
                <button class="btn-largo" type="submit">Guardar</button>
            </form>
        </div>

        <div>
            <div class="painel">
                <h3>Fotografia e currículo</h3>
                <form method="POST" enctype="multipart/form-data" style="margin-bottom:16px;"><?= csrf_campo() ?><input type="hidden" name="acao" value="foto">
                    <div class="campo"><label>Fotografia (JPG/PNG, máx. 2 MB)</label><input type="file" name="ficheiro" accept=".jpg,.jpeg,.png" required></div>
                    <button class="btn-pequeno" type="submit">Enviar fotografia</button></form>
                <form method="POST" enctype="multipart/form-data"><?= csrf_campo() ?><input type="hidden" name="acao" value="cv">
                    <div class="campo"><label>Currículo (PDF, máx. 5 MB)
                        <?php if ($cd['curriculo_pdf']): ?> — <a href="../download.php?t=cv&id=<?= $id ?>" target="_blank">ver atual</a><?php endif; ?></label>
                        <input type="file" name="ficheiro" accept=".pdf" required></div>
                    <button class="btn-pequeno" type="submit">Enviar currículo</button></form>
            </div>
            <div class="painel">
                <h3>Notificações por e-mail</h3>
                <form method="POST"><?= csrf_campo() ?><input type="hidden" name="acao" value="prefs_email">
                    <div class="campo"><label class="checks" style="font-weight:500;"><input type="checkbox" name="notificacoes_email" value="1" <?= !empty($cd['notificacoes_email']) ? 'checked' : '' ?>>
                        Receber por e-mail as atualizações das candidaturas, entrevistas e documentos</label></div>
                    <button class="btn-pequeno" type="submit">Guardar</button></form>
            </div>
            <div class="painel">
                <h3>Alterar senha</h3>
                <form method="POST"><?= csrf_campo() ?><input type="hidden" name="acao" value="senha">
                    <div class="campo"><label>Senha atual</label><input type="password" name="senha_atual" required></div>
                    <div class="linha-2">
                        <div class="campo"><label>Nova senha</label><input type="password" name="senha_nova" required></div>
                        <div class="campo"><label>Confirmar</label><input type="password" name="senha_confirmar" required></div>
                    </div>
                    <button class="btn-pequeno" type="submit">Alterar senha</button></form>
            </div>
        </div>
    </div>

    <div class="painel">
        <h3>Experiência profissional</h3>
        <?php foreach ($exps as $x): ?>
        <div class="doc-linha"><div class="info"><strong><?= e($x['cargo']) ?> — <?= e($x['empresa']) ?></strong>
            <span><?= dataPT($x['data_inicio'], false) ?> a <?= $x['data_fim'] ? dataPT($x['data_fim'], false) : 'atualidade' ?></span>
            <?php if ($x['descricao']): ?><span><?= e($x['descricao']) ?></span><?php endif; ?></div>
            <form method="POST" onsubmit="return confirm('Remover?')"><?= csrf_campo() ?><input type="hidden" name="acao" value="del_exp"><input type="hidden" name="id" value="<?= (int)$x['id_experiencia'] ?>"><button class="link-btn reprovar">Remover</button></form></div>
        <?php endforeach; ?>
        <details class="inline-form"><summary>+ Adicionar experiência</summary><div class="conteudo-details">
            <form method="POST"><?= csrf_campo() ?><input type="hidden" name="acao" value="add_exp">
                <div class="linha-2"><div class="campo"><label>Empresa</label><input type="text" name="empresa" required></div>
                    <div class="campo"><label>Cargo</label><input type="text" name="cargo" required></div></div>
                <div class="linha-2"><div class="campo"><label>Início</label><input type="date" name="data_inicio" required></div>
                    <div class="campo"><label>Fim (vazio = atual)</label><input type="date" name="data_fim"></div></div>
                <div class="campo"><label>Descrição</label><input type="text" name="descricao" maxlength="500"></div>
                <button class="btn-pequeno" type="submit">Adicionar</button></form></div></details>
    </div>

    <div class="grid-2">
        <div class="painel">
            <h3>Formação académica</h3>
            <?php foreach ($forms as $f): ?>
            <div class="doc-linha"><div class="info"><strong><?= e($f['curso']) ?> (<?= e($f['grau']) ?>)</strong><span><?= e($f['instituicao']) ?> · <?= (int)$f['ano_conclusao'] ?></span></div>
                <form method="POST" onsubmit="return confirm('Remover?')"><?= csrf_campo() ?><input type="hidden" name="acao" value="del_form"><input type="hidden" name="id" value="<?= (int)$f['id_formacao'] ?>"><button class="link-btn reprovar">Remover</button></form></div>
            <?php endforeach; ?>
            <details class="inline-form"><summary>+ Adicionar formação</summary><div class="conteudo-details">
                <form method="POST"><?= csrf_campo() ?><input type="hidden" name="acao" value="add_form">
                    <div class="campo"><label>Instituição</label><input type="text" name="instituicao" required></div>
                    <div class="campo"><label>Curso</label><input type="text" name="curso" required></div>
                    <div class="linha-2"><div class="campo"><label>Grau</label><select name="grau"><?php foreach (NIVEIS as $n): ?><option><?= e($n) ?></option><?php endforeach; ?></select></div>
                        <div class="campo"><label>Ano de conclusão</label><input type="number" name="ano_conclusao" min="1950" max="<?= (int)date('Y') + 6 ?>" required></div></div>
                    <button class="btn-pequeno" type="submit">Adicionar</button></form></div></details>
        </div>
        <div class="painel">
            <h3>Competências</h3>
            <?php foreach ($comps as $k): ?>
            <div class="doc-linha"><div class="info"><strong><?= e($k['nome']) ?></strong><span><?= e($k['nivel']) ?></span></div>
                <form method="POST"><?= csrf_campo() ?><input type="hidden" name="acao" value="del_comp"><input type="hidden" name="id" value="<?= (int)$k['id_competencia'] ?>"><button class="link-btn reprovar">Remover</button></form></div>
            <?php endforeach; ?>
            <details class="inline-form"><summary>+ Adicionar competência</summary><div class="conteudo-details">
                <form method="POST"><?= csrf_campo() ?><input type="hidden" name="acao" value="add_comp">
                    <div class="linha-2"><div class="campo"><label>Competência</label><select name="id_competencia"><?php foreach ($catalogo as $k): ?><option value="<?= (int)$k['id_competencia'] ?>"><?= e($k['nome']) ?></option><?php endforeach; ?></select></div>
                        <div class="campo"><label>Nível</label><select name="nivel"><option>Básico</option><option selected>Intermédio</option><option>Avançado</option></select></div></div>
                    <button class="btn-pequeno" type="submit">Guardar</button></form></div></details>
        </div>
    </div>
</main>
</div>
</body>
</html>
