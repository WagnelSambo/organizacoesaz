<?php
require_once __DIR__ . '/../config/auth.php';
exigirLoginInterno();
$pdo = getConexao();
$idUtil = (int)$_SESSION['utilizador_id'];

const TIPOS_ENTREVISTA = ['presencial' => 'Presencial', 'online' => 'Online (videochamada)', 'telefone' => 'Telefone'];
const DURACOES = [15, 30, 45, 60, 90];
const DIAS_SEMANA = ['Domingo', 'Segunda-feira', 'Terça-feira', 'Quarta-feira', 'Quinta-feira', 'Sexta-feira', 'Sábado'];

/** Carrega uma entrevista com os dados necessários às notificações */
function carregarEntrevista(PDO $pdo, int $id): ?array
{
    $s = $pdo->prepare(
        'SELECT e.*, c.id_candidato, c.estado AS estado_candidatura, v.titulo FROM entrevistas e
         JOIN candidaturas c ON c.id_candidatura = e.id_candidatura JOIN vagas v ON v.id_vaga = c.id_vaga
         WHERE e.id_entrevista = :id'
    );
    $s->execute([':id' => $id]);
    return $s->fetch() ?: null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_validar();
    $acao = $_POST['acao'] ?? '';
    $idEnt = (int)($_POST['id_entrevista'] ?? 0);
    $voltar = 'entrevistas.php';

    if ($acao === 'guardar') {
        $idCandidatura = (int)($_POST['id_candidatura'] ?? 0);
        $tipo = $_POST['tipo'] ?? '';
        $duracao = (int)($_POST['duracao_min'] ?? 0);
        $local = texto($_POST['local_modalidade'] ?? '');
        $idEntrevistador = (int)($_POST['id_entrevistador'] ?? 0);
        $instrucoes = mb_substr(texto($_POST['instrucoes'] ?? ''), 0, 500);
        $dt = DateTime::createFromFormat('Y-m-d H:i', trim(($_POST['data'] ?? '') . ' ' . ($_POST['hora'] ?? '')));
        $erro = null;

        $u = $pdo->prepare("SELECT COUNT(*) FROM utilizadores WHERE id_utilizador = :id AND estado = 'ativo'");
        $u->execute([':id' => $idEntrevistador]);

        $existente = $idEnt ? carregarEntrevista($pdo, $idEnt) : null;
        if ($idEnt) $idCandidatura = (int)($existente['id_candidatura'] ?? 0);

        $cs = $pdo->prepare('SELECT c.id_candidato, c.estado, v.titulo FROM candidaturas c JOIN vagas v ON v.id_vaga = c.id_vaga WHERE c.id_candidatura = :id');
        $cs->execute([':id' => $idCandidatura]);
        $cand = $cs->fetch();

        if (!$cand) $erro = 'Candidatura inválida.';
        elseif (in_array($cand['estado'], ESTADOS_FINAIS, true)) $erro = 'Esta candidatura já está concluída.';
        elseif (!isset(TIPOS_ENTREVISTA[$tipo]) || !in_array($duracao, DURACOES, true)) $erro = 'Modalidade ou duração inválidas.';
        elseif ($local === '') $erro = 'Indique a sala, o link da reunião ou o contacto telefónico.';
        elseif (!(int)$u->fetchColumn()) $erro = 'Selecione um entrevistador ativo.';
        elseif (!$dt || $dt->getTimestamp() <= time()) $erro = 'Indique uma data e hora futuras.';
        elseif ((int)$dt->format('H') < 7 || (int)$dt->format('H') >= 20) $erro = 'As entrevistas devem ser marcadas entre as 07:00 e as 20:00.';
        else $erro = entrevistaConflito($pdo, $idEntrevistador, $idCandidatura, $dt->format('Y-m-d H:i:s'), $duracao, $idEnt ?: null);

        if ($erro) {
            flash('erro', $erro);
            $voltar = $idEnt ? 'entrevistas.php?editar=' . $idEnt : 'entrevistas.php?nova=' . $idCandidatura;
        } else {
            $quando = $dt->format('Y-m-d H:i:s');
            if ($idEnt) {
                $pdo->prepare("UPDATE entrevistas SET data_hora=:d, tipo=:t, duracao_min=:du, local_modalidade=:l, id_entrevistador=:u,
                               instrucoes=:i, estado='agendada', nova_data_proposta=NULL, motivo_candidato=NULL, lembrete_enviado=0 WHERE id_entrevista=:id")
                    ->execute([':d' => $quando, ':t' => $tipo, ':du' => $duracao, ':l' => mb_substr($local, 0, 150), ':u' => $idEntrevistador, ':i' => $instrucoes ?: null, ':id' => $idEnt]);
                notificarCandidato($pdo, (int)$cand['id_candidato'], 'Entrevista reagendada',
                    'A sua entrevista para "' . $cand['titulo'] . '" foi atualizada para ' . $dt->format('d/m/Y H:i') . '. Local: ' . $local . '.', 'candidato/entrevistas.php');
                flash('sucesso', 'Entrevista atualizada e candidato notificado.');
            } else {
                $pdo->prepare("INSERT INTO entrevistas (id_candidatura, id_entrevistador, data_hora, tipo, duracao_min, local_modalidade, instrucoes)
                               VALUES (:c,:u,:d,:t,:du,:l,:i)")
                    ->execute([':c' => $idCandidatura, ':u' => $idEntrevistador, ':d' => $quando, ':t' => $tipo, ':du' => $duracao, ':l' => mb_substr($local, 0, 150), ':i' => $instrucoes ?: null]);
                alterarEstadoCandidatura($pdo, $idCandidatura, 'entrevista', $idUtil, 'Entrevista agendada para ' . $dt->format('d/m/Y H:i'));
                notificarCandidato($pdo, (int)$cand['id_candidato'], 'Entrevista agendada',
                    'Foi agendada uma entrevista para "' . $cand['titulo'] . '" a ' . $dt->format('d/m/Y') . ' às ' . $dt->format('H:i') . '. Local: ' . $local . '. Confirme a sua presença.', 'candidato/entrevistas.php');
                flash('sucesso', 'Entrevista agendada e candidato notificado.');
            }
            if ($idEntrevistador !== $idUtil) {
                notificarUtilizador($pdo, $idEntrevistador, 'Entrevista atribuída',
                    'Tem uma entrevista a ' . $dt->format('d/m/Y H:i') . ' (' . $cand['titulo'] . ').', 'admin/entrevistas.php');
            }
        }
    } else {
        $en = carregarEntrevista($pdo, $idEnt);
        $ativa = $en && in_array($en['estado'], ESTADOS_ENTREVISTA_ATIVOS, true);
        if (!$en) {
            flash('erro', 'Entrevista não encontrada.');
        } elseif ($acao === 'cancelar' && $ativa) {
            $pdo->prepare("UPDATE entrevistas SET estado='cancelada' WHERE id_entrevista=:id")->execute([':id' => $idEnt]);
            notificarCandidato($pdo, (int)$en['id_candidato'], 'Entrevista cancelada',
                'A entrevista de ' . dataPT($en['data_hora']) . ' (' . $en['titulo'] . ') foi cancelada. Será contactado(a) para nova marcação.', 'candidato/entrevistas.php');
            flash('sucesso', 'Entrevista cancelada.');
        } elseif ($acao === 'aceitar_proposta' && $ativa && $en['nova_data_proposta']) {
            $conf = entrevistaConflito($pdo, (int)$en['id_entrevistador'], (int)$en['id_candidatura'], $en['nova_data_proposta'], (int)$en['duracao_min'], $idEnt);
            if ($conf) {
                flash('erro', 'Não é possível aceitar a proposta: ' . $conf);
            } else {
                $pdo->prepare("UPDATE entrevistas SET data_hora=nova_data_proposta, estado='confirmada', nova_data_proposta=NULL, motivo_candidato=NULL, lembrete_enviado=0 WHERE id_entrevista=:id")->execute([':id' => $idEnt]);
                notificarCandidato($pdo, (int)$en['id_candidato'], 'Reagendamento aceite',
                    'A sua entrevista (' . $en['titulo'] . ') ficou marcada para ' . dataPT($en['nova_data_proposta']) . '.', 'candidato/entrevistas.php');
                flash('sucesso', 'Proposta aceite — entrevista reagendada e confirmada.');
            }
        } elseif ($acao === 'recusar_proposta' && $ativa) {
            $pdo->prepare("UPDATE entrevistas SET estado='agendada', nova_data_proposta=NULL, motivo_candidato=NULL WHERE id_entrevista=:id")->execute([':id' => $idEnt]);
            notificarCandidato($pdo, (int)$en['id_candidato'], 'Pedido de reagendamento recusado',
                'Não foi possível alterar a entrevista de ' . dataPT($en['data_hora']) . ' (' . $en['titulo'] . '). Mantém-se a data original; contacte-nos se tiver impedimento.', 'candidato/entrevistas.php');
            flash('sucesso', 'Pedido recusado e candidato informado.');
        } elseif ($acao === 'resultado' && $en['estado'] !== 'cancelada') {
            $est = $_POST['estado'] ?? '';
            $res = $_POST['resultado'] ?? 'pendente';
            $pont = $_POST['pontuacao'] ?? '';
            if (!in_array($est, ['realizada', 'nao_compareceu'], true) || !in_array($res, ['pendente', 'aprovado', 'reprovado'], true)
                || ($pont !== '' && (!ctype_digit((string)$pont) || $pont < 1 || $pont > 10))) {
                flash('erro', 'Dados do resultado inválidos (pontuação de 1 a 10).');
            } else {
                $pdo->prepare('UPDATE entrevistas SET estado=:e, resultado=:r, parecer=:p, pontuacao=:pt WHERE id_entrevista=:id')
                    ->execute([':e' => $est, ':r' => $res, ':p' => texto($_POST['parecer'] ?? '') ?: null, ':pt' => $pont === '' ? null : (int)$pont, ':id' => $idEnt]);
                flash('sucesso', 'Resultado da entrevista registado. Atualize o estado da candidatura quando decidir.');
            }
        }
    }
    redirecionar($voltar);
}

// ---------- Dados para o formulário ----------
$editar = null;
if (isset($_GET['editar'])) {
    $editar = carregarEntrevista($pdo, (int)$_GET['editar']);
}
$novaPara = $editar ? (int)$editar['id_candidatura'] : (int)($_GET['nova'] ?? 0);
$entrevistadores = $pdo->query("SELECT id_utilizador, nome_completo FROM utilizadores WHERE estado='ativo' ORDER BY nome_completo")->fetchAll();
$candidaturasAbertas = $pdo->query(
    "SELECT c.id_candidatura, cd.nome_completo, v.titulo FROM candidaturas c
     JOIN candidatos cd ON cd.id_candidato = c.id_candidato JOIN vagas v ON v.id_vaga = c.id_vaga
     WHERE c.estado NOT IN ('aprovado','reprovado','desistiu') ORDER BY cd.nome_completo"
)->fetchAll();
$mostrarForm = $editar || $novaPara;
$vDt = $editar ? strtotime($editar['data_hora']) : null;

// ---------- Listagem / agenda ----------
$periodo = $_GET['periodo'] ?? 'proximas';
$estadoF = $_GET['estado'] ?? '';
$entF = (int)($_GET['entrevistador'] ?? 0);
$sql = "SELECT e.*, cd.nome_completo AS candidato, v.titulo, u.nome_completo AS entrevistador, c.id_candidatura
        FROM entrevistas e
        JOIN candidaturas c ON c.id_candidatura = e.id_candidatura
        JOIN candidatos cd ON cd.id_candidato = c.id_candidato
        JOIN vagas v ON v.id_vaga = c.id_vaga
        JOIN utilizadores u ON u.id_utilizador = e.id_entrevistador WHERE 1=1";
$params = [];
if ($periodo === 'hoje')          $sql .= ' AND DATE(e.data_hora) = CURDATE()';
elseif ($periodo === 'passadas')  $sql .= ' AND e.data_hora < NOW()';
elseif ($periodo !== 'todas')   { $sql .= ' AND e.data_hora >= CURDATE()'; $periodo = 'proximas'; }
if (isset(ROTULOS_ESTADO[$estadoF]) && in_array($estadoF, ['agendada', 'confirmada', 'reagendamento_solicitado', 'realizada', 'cancelada', 'nao_compareceu'], true)) {
    $sql .= ' AND e.estado = :estado'; $params[':estado'] = $estadoF;
} else { $estadoF = ''; }
if ($entF > 0) { $sql .= ' AND e.id_entrevistador = :ent'; $params[':ent'] = $entF; }
$sql .= $periodo === 'passadas' ? ' ORDER BY e.data_hora DESC' : ' ORDER BY e.data_hora ASC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$entrevistas = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="pt">
<head><meta charset="UTF-8"><title>Entrevistas — RH AZ</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="stylesheet" href="<?= BASE_URL ?>assets/css/estilo.css?v=<?= versaoAsset('assets/css/estilo.css') ?>">
<link rel="icon" type="image/png" href="<?= BASE_URL ?>assets/img/favicon.png"></head>
<body>
<div class="layout">
<?php include __DIR__ . '/../includes/sidebar_admin.php'; ?>
<main class="conteudo">
    <div class="topbar"><h2>Agenda de Entrevistas</h2>
        <?php if (!$mostrarForm): ?><a class="btn-pequeno" href="#form-entrevista" onclick="document.getElementById('form-entrevista').open=true">+ Agendar entrevista</a><?php endif; ?></div>
    <?= mostrarFlash() ?>

    <details class="painel" id="form-entrevista" <?= $mostrarForm ? 'open' : '' ?>>
        <summary style="cursor:pointer;font-weight:700;font-size:16px;"><?= $editar ? 'Editar entrevista' : 'Agendar entrevista' ?></summary>
        <form method="POST" style="margin-top:16px;"><?= csrf_campo() ?><input type="hidden" name="acao" value="guardar">
            <?php if ($editar): ?><input type="hidden" name="id_entrevista" value="<?= (int)$editar['id_entrevista'] ?>"><?php endif; ?>
            <div class="campo"><label>Candidatura</label>
                <select name="id_candidatura" <?= $editar ? 'disabled' : 'required' ?>>
                    <option value="">— Selecione —</option>
                    <?php foreach ($candidaturasAbertas as $ca): ?>
                    <option value="<?= (int)$ca['id_candidatura'] ?>" <?= $novaPara === (int)$ca['id_candidatura'] ? 'selected' : '' ?>><?= e($ca['nome_completo']) ?> — <?= e($ca['titulo']) ?></option>
                    <?php endforeach; ?>
                </select></div>
            <div class="linha-2">
                <div class="campo"><label>Data</label><input type="date" name="data" min="<?= date('Y-m-d') ?>" value="<?= $vDt ? date('Y-m-d', $vDt) : '' ?>" required></div>
                <div class="campo"><label>Hora</label><input type="time" name="hora" min="07:00" max="19:59" value="<?= $vDt ? date('H:i', $vDt) : '' ?>" required></div>
            </div>
            <div class="linha-2">
                <div class="campo"><label>Modalidade</label><select name="tipo">
                    <?php foreach (TIPOS_ENTREVISTA as $k => $r): ?><option value="<?= e($k) ?>" <?= ($editar['tipo'] ?? '') === $k ? 'selected' : '' ?>><?= e($r) ?></option><?php endforeach; ?></select></div>
                <div class="campo"><label>Duração</label><select name="duracao_min">
                    <?php foreach (DURACOES as $d): ?><option value="<?= $d ?>" <?= (int)($editar['duracao_min'] ?? 30) === $d ? 'selected' : '' ?>><?= $d ?> minutos</option><?php endforeach; ?></select></div>
            </div>
            <div class="linha-2">
                <div class="campo"><label>Local / link / contacto</label><input type="text" name="local_modalidade" maxlength="150" value="<?= e($editar['local_modalidade'] ?? '') ?>" placeholder="Sala de reuniões 2 · https://meet... · +244..." required></div>
                <div class="campo"><label>Entrevistador</label><select name="id_entrevistador">
                    <?php foreach ($entrevistadores as $en): $sel = $editar ? (int)$editar['id_entrevistador'] === (int)$en['id_utilizador'] : $idUtil === (int)$en['id_utilizador']; ?>
                    <option value="<?= (int)$en['id_utilizador'] ?>" <?= $sel ? 'selected' : '' ?>><?= e($en['nome_completo']) ?></option><?php endforeach; ?></select></div>
            </div>
            <div class="campo"><label>Instruções para o candidato (opcional)</label><textarea name="instrucoes" rows="2" maxlength="500" placeholder="Ex.: Trazer o BI original e chegar 15 minutos antes."><?= e($editar['instrucoes'] ?? '') ?></textarea></div>
            <button type="submit" class="btn-largo"><?= $editar ? 'Guardar alterações' : 'Agendar e notificar candidato' ?></button>
            <?php if ($editar): ?><p style="text-align:center;margin-top:10px;"><a href="entrevistas.php">Cancelar edição</a></p><?php endif; ?>
        </form>
    </details>

    <div class="barra-ferramentas">
        <form method="GET" style="display:flex;gap:8px;flex-wrap:wrap;">
            <select name="periodo" onchange="this.form.submit()">
                <?php foreach (['proximas' => 'Próximas', 'hoje' => 'Hoje', 'passadas' => 'Passadas', 'todas' => 'Todas'] as $k => $r): ?><option value="<?= $k ?>" <?= $periodo === $k ? 'selected' : '' ?>><?= $r ?></option><?php endforeach; ?>
            </select>
            <select name="estado" onchange="this.form.submit()"><option value="">Todos os estados</option>
                <?php foreach (['agendada', 'confirmada', 'reagendamento_solicitado', 'realizada', 'cancelada', 'nao_compareceu'] as $st): ?><option value="<?= $st ?>" <?= $estadoF === $st ? 'selected' : '' ?>><?= e(ROTULOS_ESTADO[$st]) ?></option><?php endforeach; ?>
            </select>
            <select name="entrevistador" onchange="this.form.submit()"><option value="0">Todos os entrevistadores</option>
                <?php foreach ($entrevistadores as $en): ?><option value="<?= (int)$en['id_utilizador'] ?>" <?= $entF === (int)$en['id_utilizador'] ? 'selected' : '' ?>><?= e($en['nome_completo']) ?></option><?php endforeach; ?>
            </select>
        </form>
        <div class="exportar"><a href="../exports/exportar_pdf.php?tipo=entrevistas" target="_blank">⬇ PDF</a><a href="../exports/exportar_excel.php?tipo=entrevistas">⬇ Excel</a><a href="#" onclick="window.print();return false;">🖨 Imprimir</a></div>
    </div>

    <div class="painel">
        <table class="tabela-dados">
            <tr><th>Hora</th><th>Candidato / Vaga</th><th>Modalidade</th><th>Entrevistador</th><th>Estado</th><th>Ações</th></tr>
            <?php $diaAtual = ''; foreach ($entrevistas as $en):
                $ts = strtotime($en['data_hora']); $dia = date('Y-m-d', $ts);
                if ($dia !== $diaAtual): $diaAtual = $dia; ?>
            <tr class="dia-agenda"><td colspan="6"><?= e(DIAS_SEMANA[(int)date('w', $ts)] . ', ' . date('d/m/Y', $ts)) ?></td></tr>
            <?php endif; $ativa = in_array($en['estado'], ESTADOS_ENTREVISTA_ATIVOS, true); ?>
            <tr>
                <td><?= date('H:i', $ts) ?>–<?= date('H:i', $ts + (int)$en['duracao_min'] * 60) ?></td>
                <td><a href="candidatura_ver.php?id=<?= (int)$en['id_candidatura'] ?>"><strong><?= e($en['candidato']) ?></strong></a><br><small><?= e($en['titulo']) ?></small></td>
                <td><?= e(ucfirst($en['tipo'])) ?><br><small><?= e($en['local_modalidade']) ?></small></td>
                <td><?= e($en['entrevistador']) ?></td>
                <td><?= selo($en['estado']) ?>
                    <?php if ($en['estado'] === 'reagendamento_solicitado'): ?><br><small>Pede: <?= e(dataPT($en['nova_data_proposta'])) ?><br>Motivo: <?= e($en['motivo_candidato']) ?></small><?php endif; ?>
                    <?php if ($en['resultado'] !== 'pendente'): ?><br><?= selo($en['resultado']) ?><?php endif; ?></td>
                <td class="acoes">
                    <?php if ($en['estado'] === 'reagendamento_solicitado'): ?>
                    <form method="POST" style="display:inline"><?= csrf_campo() ?><input type="hidden" name="id_entrevista" value="<?= (int)$en['id_entrevista'] ?>">
                        <button class="link-btn aprovar" name="acao" value="aceitar_proposta">Aceitar proposta</button>
                        <button class="link-btn reprovar" name="acao" value="recusar_proposta">Recusar</button></form><br>
                    <?php endif; ?>
                    <?php if ($ativa): ?>
                    <a class="ver" href="?editar=<?= (int)$en['id_entrevista'] ?>">Editar</a>
                    <form method="POST" style="display:inline" onsubmit="return confirm('Cancelar esta entrevista?')"><?= csrf_campo() ?><input type="hidden" name="id_entrevista" value="<?= (int)$en['id_entrevista'] ?>"><button class="link-btn reprovar" name="acao" value="cancelar">Cancelar</button></form>
                    <?php endif; ?>
                    <a class="ver" href="../ics.php?id=<?= (int)$en['id_entrevista'] ?>">.ics</a>
                    <?php if ($en['estado'] !== 'cancelada'): ?>
                    <details class="inline-form"><summary>Resultado</summary><div class="conteudo-details">
                        <form method="POST"><?= csrf_campo() ?><input type="hidden" name="acao" value="resultado"><input type="hidden" name="id_entrevista" value="<?= (int)$en['id_entrevista'] ?>">
                            <div class="linha-2">
                                <div class="campo"><label>Estado</label><select name="estado"><option value="realizada" <?= $en['estado'] !== 'nao_compareceu' ? 'selected' : '' ?>>Realizada</option><option value="nao_compareceu" <?= $en['estado'] === 'nao_compareceu' ? 'selected' : '' ?>>Não compareceu</option></select></div>
                                <div class="campo"><label>Resultado</label><select name="resultado"><?php foreach (['pendente', 'aprovado', 'reprovado'] as $r): ?><option value="<?= $r ?>" <?= $en['resultado'] === $r ? 'selected' : '' ?>><?= e(ROTULOS_ESTADO[$r]) ?></option><?php endforeach; ?></select></div>
                            </div>
                            <div class="campo"><label>Pontuação (1–10)</label><input type="number" name="pontuacao" min="1" max="10" value="<?= e($en['pontuacao']) ?>"></div>
                            <div class="campo"><label>Parecer</label><textarea name="parecer" rows="3"><?= e($en['parecer']) ?></textarea></div>
                            <button class="btn-pequeno" type="submit">Guardar resultado</button>
                        </form></div></details>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($entrevistas)): ?><tr><td colspan="6">Nenhuma entrevista encontrada para os filtros escolhidos.</td></tr><?php endif; ?>
        </table>
    </div>
</main>
</div>
</body>
</html>
