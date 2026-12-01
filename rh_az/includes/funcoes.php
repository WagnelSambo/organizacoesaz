<?php
// =====================================================================
// FUNÇÕES PARTILHADAS — RH AZ
// =====================================================================

const DOC_TIPOS = [
    'curriculo'          => 'Curriculum Vitae (CV)',
    'bi'                 => 'Bilhete de Identidade / Passaporte',
    'certificado'        => 'Certificado de Habilitações',
    'carta_recomendacao' => 'Carta de Recomendação',
    'registo_criminal'   => 'Registo Criminal',
    'carta_conducao'     => 'Carta de Condução',
    'outro'              => 'Outro documento',
];
const DOC_EXTENSOES = [
    'pdf'  => ['application/pdf'],
    'jpg'  => ['image/jpeg'],
    'jpeg' => ['image/jpeg'],
    'png'  => ['image/png'],
    'doc'  => ['application/msword', 'application/CDFV2'],
    'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip'],
];
const CV_EXTENSOES   = ['pdf' => ['application/pdf']];
const FOTO_EXTENSOES = ['jpg' => ['image/jpeg'], 'jpeg' => ['image/jpeg'], 'png' => ['image/png']];
const DOC_MAX_BYTES  = 5242880; // 5 MB

const ESTADOS_CANDIDATURA = ['submetida','em_analise','pre_selecionado','entrevista','aprovado','reprovado','desistiu'];
const ESTADOS_FINAIS      = ['aprovado','reprovado','desistiu'];
const ESTADOS_ENTREVISTA_ATIVOS = ['agendada','confirmada','reagendamento_solicitado'];

const ROTULOS_ESTADO = [
    'submetida' => 'Submetida', 'em_analise' => 'Em análise', 'pre_selecionado' => 'Pré-selecionado',
    'entrevista' => 'Entrevista', 'aprovado' => 'Aprovado', 'reprovado' => 'Reprovado', 'desistiu' => 'Desistiu',
    'agendada' => 'Agendada', 'confirmada' => 'Confirmada', 'reagendamento_solicitado' => 'Reagendamento pedido',
    'realizada' => 'Realizada', 'cancelada' => 'Cancelada', 'nao_compareceu' => 'Não compareceu',
    'pendente' => 'Pendente', 'validado' => 'Validado', 'rejeitado' => 'Rejeitado',
];

/** Versão (data de modificação) de um ficheiro em assets/ — acrescentada a ?v= para evitar CSS/JS antigos em cache */
function versaoAsset(string $caminho): string
{
    $f = __DIR__ . '/../' . ltrim($caminho, '/');
    return is_file($f) ? (string)filemtime($f) : '1';
}

/** Rótulo seguro de um tipo de documento (nunca falha, mesmo com valores antigos ou vazios) */
function rotuloDoc($tipo): string
{
    $tipo = (string)$tipo;
    return DOC_TIPOS[$tipo] ?? ($tipo !== '' ? ucfirst(str_replace('_', ' ', $tipo)) : 'Outro documento');
}

// ---------------------------------------------------------------------
// Escape / formatação
// ---------------------------------------------------------------------
function e($valor): string
{
    return htmlspecialchars((string)$valor, ENT_QUOTES, 'UTF-8');
}

/** Texto limpo para guardar na BD (o escape é feito na saída com e()) */
function texto($valor): string
{
    return trim((string)$valor);
}

function dataPT(?string $dataHora, bool $comHora = true): string
{
    if (!$dataHora) return '—';
    return date($comHora ? 'd/m/Y H:i' : 'd/m/Y', strtotime($dataHora));
}

function formatarTamanho(int $bytes): string
{
    if ($bytes >= 1048576) return number_format($bytes / 1048576, 1, ',', '') . ' MB';
    return max(1, (int)round($bytes / 1024)) . ' KB';
}

function selo(string $estado): string
{
    $mapa = [
        'submetida' => 'azul', 'em_analise' => 'amarelo', 'pre_selecionado' => 'amarelo', 'entrevista' => 'amarelo',
        'aprovado' => 'verde', 'reprovado' => 'vermelho', 'desistiu' => 'vermelho',
        'agendada' => 'azul', 'confirmada' => 'verde', 'reagendamento_solicitado' => 'amarelo',
        'realizada' => 'verde', 'cancelada' => 'vermelho', 'nao_compareceu' => 'vermelho',
        'pendente' => 'amarelo', 'validado' => 'verde', 'rejeitado' => 'vermelho',
    ];
    $classe = $mapa[$estado] ?? 'azul';
    $rotulo = ROTULOS_ESTADO[$estado] ?? ucfirst(str_replace('_', ' ', $estado));
    return "<span class='selo selo-$classe'>" . e($rotulo) . '</span>';
}

// ---------------------------------------------------------------------
// CSRF e mensagens flash
// ---------------------------------------------------------------------
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_campo(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

/** Termina o pedido se o token CSRF for inválido. Chamar em todo o POST. */
function csrf_validar(): void
{
    $token = $_POST['csrf'] ?? '';
    if (!is_string($token) || !hash_equals($_SESSION['csrf'] ?? '', $token)) {
        http_response_code(419);
        die('Pedido inválido ou sessão expirada. Volte atrás, atualize a página e tente novamente.');
    }
}

function flash(string $tipo, string $mensagem): void
{
    $_SESSION['flash'][] = [$tipo, $mensagem];
}

function mostrarFlash(): string
{
    $html = '';
    foreach ($_SESSION['flash'] ?? [] as [$tipo, $msg]) {
        $classe = $tipo === 'erro' ? 'mensagem-erro' : 'mensagem-sucesso';
        $html .= "<div class='$classe'>" . e($msg) . '</div>';
    }
    unset($_SESSION['flash']);
    return $html;
}

function redirecionar(string $url): void
{
    header('Location: ' . $url);
    exit;
}

// ---------------------------------------------------------------------
// Notificações e histórico
// ---------------------------------------------------------------------
function notificarCandidato(PDO $pdo, int $idCandidato, string $titulo, string $mensagem, ?string $ligacao = null): void
{
    $pdo->prepare('INSERT INTO notificacoes (id_candidato, titulo, mensagem, ligacao) VALUES (:c,:t,:m,:l)')
        ->execute([':c' => $idCandidato, ':t' => mb_substr($titulo, 0, 120), ':m' => mb_substr($mensagem, 0, 500), ':l' => $ligacao]);

    // Cópia por e-mail (respeita a preferência do candidato em Meu Perfil)
    if (!MAIL_ATIVO) return;
    $s = $pdo->prepare('SELECT nome_completo, email, notificacoes_email FROM candidatos WHERE id_candidato = :id');
    $s->execute([':id' => $idCandidato]);
    $c = $s->fetch();
    if ($c && (int)$c['notificacoes_email'] === 1) {
        enfileirarEmail($pdo, $c['email'], $c['nome_completo'], $titulo,
            modeloEmail($titulo, '<p>Olá, ' . e($c['nome_completo']) . '.</p><p>' . e($mensagem) . '</p>',
                $ligacao ? 'Ver detalhes' : null, $ligacao ? BASE_URL . $ligacao : null,
                'Pode desativar estes e-mails em Meu Perfil → Notificações por e-mail.'));
    }
}

function notificarUtilizador(PDO $pdo, int $idUtilizador, string $titulo, string $mensagem, ?string $ligacao = null): void
{
    $pdo->prepare('INSERT INTO notificacoes (id_utilizador, titulo, mensagem, ligacao) VALUES (:u,:t,:m,:l)')
        ->execute([':u' => $idUtilizador, ':t' => mb_substr($titulo, 0, 120), ':m' => mb_substr($mensagem, 0, 500), ':l' => $ligacao]);
}

/** Notifica todos os utilizadores internos ativos (Administradores e Recrutadores) */
function notificarEquipa(PDO $pdo, string $titulo, string $mensagem, ?string $ligacao = null): void
{
    $pdo->prepare(
        "INSERT INTO notificacoes (id_utilizador, titulo, mensagem, ligacao)
         SELECT id_utilizador, :t, :m, :l FROM utilizadores WHERE estado = 'ativo'"
    )->execute([':t' => mb_substr($titulo, 0, 120), ':m' => mb_substr($mensagem, 0, 500), ':l' => $ligacao]);
}

function contarNotificacoes(PDO $pdo, string $coluna, int $id): int
{
    if (!in_array($coluna, ['id_candidato', 'id_utilizador'], true)) return 0;
    $s = $pdo->prepare("SELECT COUNT(*) FROM notificacoes WHERE $coluna = :id AND lida = 0");
    $s->execute([':id' => $id]);
    return (int)$s->fetchColumn();
}

function registarHistorico(PDO $pdo, int $idCandidatura, ?int $idUtilizador, ?string $anterior, string $novo, ?string $nota = null): void
{
    $pdo->prepare(
        'INSERT INTO historico_candidatura (id_candidatura, id_utilizador, estado_anterior, estado_novo, nota)
         VALUES (:c,:u,:a,:n,:nota)'
    )->execute([':c' => $idCandidatura, ':u' => $idUtilizador, ':a' => $anterior, ':n' => $novo, ':nota' => $nota]);
}

/**
 * Altera o estado de uma candidatura, regista o histórico e notifica o candidato.
 * $idUtilizador = null quando a alteração é feita pelo próprio candidato.
 */
function alterarEstadoCandidatura(PDO $pdo, int $idCandidatura, string $novoEstado, ?int $idUtilizador, ?string $nota = null): bool
{
    if (!in_array($novoEstado, ESTADOS_CANDIDATURA, true)) return false;

    $s = $pdo->prepare(
        'SELECT c.estado, c.id_candidato, v.titulo FROM candidaturas c
         JOIN vagas v ON v.id_vaga = c.id_vaga WHERE c.id_candidatura = :id'
    );
    $s->execute([':id' => $idCandidatura]);
    $c = $s->fetch();
    if (!$c || $c['estado'] === $novoEstado) return false;

    $pdo->prepare('UPDATE candidaturas SET estado = :e WHERE id_candidatura = :id')
        ->execute([':e' => $novoEstado, ':id' => $idCandidatura]);
    registarHistorico($pdo, $idCandidatura, $idUtilizador, $c['estado'], $novoEstado, $nota);

    $mensagens = [
        'em_analise'      => 'A sua candidatura à vaga "%s" está agora em análise.',
        'pre_selecionado' => 'Parabéns! Foi pré-selecionado(a) para a vaga "%s".',
        'entrevista'      => 'A sua candidatura à vaga "%s" avançou para a fase de entrevista.',
        'aprovado'        => 'Parabéns! A sua candidatura à vaga "%s" foi aprovada.',
        'reprovado'       => 'Agradecemos o seu interesse. A candidatura à vaga "%s" não foi selecionada desta vez.',
    ];
    if ($idUtilizador !== null && isset($mensagens[$novoEstado])) {
        notificarCandidato($pdo, (int)$c['id_candidato'], 'Atualização da candidatura',
            sprintf($mensagens[$novoEstado], $c['titulo']), 'candidato/minhas_candidaturas.php');
    }
    return true;
}

// ---------------------------------------------------------------------
// Documentos obrigatórios por vaga
// ---------------------------------------------------------------------
/** Converte "curriculo,bi" em ['curriculo','bi'] filtrando apenas tipos válidos */
function documentosObrigatorios(?string $csv): array
{
    $lista = array_filter(array_map('trim', explode(',', (string)$csv)));
    return array_values(array_filter($lista, fn($t) => isset(DOC_TIPOS[$t])));
}

// ---------------------------------------------------------------------
// Upload seguro de ficheiros
// ---------------------------------------------------------------------
/** Extrai o ficheiro na posição $i de um campo <input type="file" name="campo[]"> */
function ficheiroPorIndice(string $campo, int $i): ?array
{
    if (!isset($_FILES[$campo]['name'][$i])) return null;
    return [
        'name'     => $_FILES[$campo]['name'][$i],
        'type'     => $_FILES[$campo]['type'][$i] ?? '',
        'tmp_name' => $_FILES[$campo]['tmp_name'][$i],
        'error'    => $_FILES[$campo]['error'][$i],
        'size'     => $_FILES[$campo]['size'][$i],
    ];
}

function uploadSemFicheiro(?array $f): bool
{
    return $f === null || (($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE);
}

/**
 * Valida (extensão + tipo MIME real + tamanho) e guarda um ficheiro com nome aleatório.
 * Devolve ['ok'=>bool, 'erro'=>string] ou, em sucesso, ficheiro/mime/tamanho/nome_original.
 */
function processarUpload(array $f, string $dir, array $permitidas = DOC_EXTENSOES, int $max = DOC_MAX_BYTES): array
{
    if (!isset($f['error']) || is_array($f['error'])) {
        return ['ok' => false, 'erro' => 'Envio inválido.'];
    }
    if ($f['error'] === UPLOAD_ERR_INI_SIZE || $f['error'] === UPLOAD_ERR_FORM_SIZE) {
        return ['ok' => false, 'erro' => 'O ficheiro excede o tamanho máximo permitido (' . formatarTamanho($max) . ').'];
    }
    if ($f['error'] !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'erro' => 'Não foi possível receber o ficheiro. Tente novamente.'];
    }
    if ($f['size'] > $max) {
        return ['ok' => false, 'erro' => 'O ficheiro excede o tamanho máximo permitido (' . formatarTamanho($max) . ').'];
    }

    $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
    if (!isset($permitidas[$ext])) {
        return ['ok' => false, 'erro' => 'Tipo de ficheiro não permitido. Formatos aceites: ' . strtoupper(implode(', ', array_keys($permitidas))) . '.'];
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    if (!in_array($mime, $permitidas[$ext], true)) {
        return ['ok' => false, 'erro' => 'O conteúdo do ficheiro não corresponde ao formato indicado.'];
    }
    if (!is_dir($dir) && !mkdir($dir, 0755, true)) {
        return ['ok' => false, 'erro' => 'Pasta de armazenamento indisponível.'];
    }
    $nome = bin2hex(random_bytes(16)) . '.' . $ext;
    if (!move_uploaded_file($f['tmp_name'], $dir . $nome)) {
        return ['ok' => false, 'erro' => 'Falha ao guardar o ficheiro no servidor.'];
    }
    return [
        'ok' => true, 'ficheiro' => $nome, 'mime' => $mime, 'tamanho' => (int)$f['size'],
        'nome_original' => mb_substr(basename($f['name']), 0, 255),
    ];
}

function apagarFicheiro(string $dir, ?string $nome): void
{
    if ($nome) {
        $caminho = $dir . basename($nome);
        if (is_file($caminho)) @unlink($caminho);
    }
}

// ---------------------------------------------------------------------
// Entrevistas
// ---------------------------------------------------------------------
/** Devolve mensagem de conflito (entrevistador ou candidato ocupado) ou null se o horário estiver livre */
function entrevistaConflito(PDO $pdo, int $idEntrevistador, int $idCandidatura, string $inicio, int $duracao, ?int $ignorarId = null): ?string
{
    $fim = (new DateTime($inicio))->modify('+' . $duracao . ' minutes')->format('Y-m-d H:i:s');
    $base = "SELECT COUNT(*) FROM entrevistas e
             JOIN candidaturas c ON c.id_candidatura = e.id_candidatura
             WHERE e.estado IN ('agendada','confirmada','reagendamento_solicitado')
               AND e.data_hora < :fim
               AND DATE_ADD(e.data_hora, INTERVAL e.duracao_min MINUTE) > :inicio
               AND e.id_entrevista <> :ign";
    $ign = $ignorarId ?? 0;

    $s = $pdo->prepare($base . ' AND e.id_entrevistador = :ent');
    $s->execute([':fim' => $fim, ':inicio' => $inicio, ':ign' => $ign, ':ent' => $idEntrevistador]);
    if ((int)$s->fetchColumn() > 0) {
        return 'O entrevistador já tem uma entrevista marcada nesse horário.';
    }

    $s = $pdo->prepare($base . ' AND c.id_candidato = (SELECT id_candidato FROM candidaturas WHERE id_candidatura = :cand)');
    $s->execute([':fim' => $fim, ':inicio' => $inicio, ':ign' => $ign, ':cand' => $idCandidatura]);
    if ((int)$s->fetchColumn() > 0) {
        return 'O candidato já tem outra entrevista marcada nesse horário.';
    }
    return null;
}

// ---------------------------------------------------------------------
// Documentos da candidatura
// ---------------------------------------------------------------------
/** O servidor descarta $_POST/$_FILES quando o pedido excede post_max_size */
function postExcedeuLimite(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && empty($_POST) && empty($_FILES)
        && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0;
}

function inserirDocumento(PDO $pdo, int $idCandidatura, int $idCandidato, string $tipo, ?string $descricao, array $up): int
{
    $pdo->prepare(
        'INSERT INTO documentos_candidatura (id_candidatura, id_candidato, tipo, descricao, nome_original, ficheiro, mime, tamanho)
         VALUES (:cand,:cd,:tipo,:desc,:nome,:fich,:mime,:tam)'
    )->execute([
        ':cand' => $idCandidatura, ':cd' => $idCandidato, ':tipo' => $tipo,
        ':desc' => ($descricao !== null && $descricao !== '') ? mb_substr($descricao, 0, 120) : null,
        ':nome' => $up['nome_original'], ':fich' => $up['ficheiro'], ':mime' => $up['mime'], ':tam' => $up['tamanho'],
    ]);
    return (int)$pdo->lastInsertId();
}

// ---------------------------------------------------------------------
// E-mail: modelo, fila e verificação do endereço
// ---------------------------------------------------------------------
require_once __DIR__ . '/mailer.php';

/** $conteudoHtml deve vir já escapado pelo chamador */
function modeloEmail(string $titulo, string $conteudoHtml, ?string $textoBotao = null, ?string $link = null, ?string $nota = null): string
{
    $botao = '';
    if ($link) {
        $botao = '<p style="margin:24px 0;"><a href="' . e($link) . '" style="background:#0b2559;color:#ffffff;padding:12px 26px;border-radius:8px;text-decoration:none;font-weight:bold;display:inline-block;">'
               . e($textoBotao ?? 'Abrir') . '</a></p><p style="font-size:12px;color:#5b6478;">Se o botão não funcionar, copie este endereço para o navegador:<br>' . e($link) . '</p>';
    }
    return '<!DOCTYPE html><html><body style="margin:0;background:#f4f6fb;font-family:Segoe UI,Arial,sans-serif;color:#1c2333;">'
        . '<table width="100%" cellpadding="0" cellspacing="0"><tr><td align="center" style="padding:24px 12px;">'
        . '<table width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background:#ffffff;border-radius:12px;">'
        . '<tr><td style="background:#0b2559;color:#ffffff;padding:20px 28px;font-size:20px;font-weight:bold;border-radius:12px 12px 0 0;">AZ <span style="color:#e0a92d;">Recrutamento Online</span></td></tr>'
        . '<tr><td style="padding:28px;line-height:1.55;"><h2 style="margin-top:0;color:#0b2559;">' . e($titulo) . '</h2>' . $conteudoHtml . $botao . '</td></tr>'
        . '<tr><td style="background:#f4f6fb;padding:16px 28px;font-size:12px;color:#5b6478;border-radius:0 0 12px 12px;">'
        . 'Mensagem automática do sistema de recrutamento da Empresa AZ. Por favor não responda a este e-mail.'
        . ($nota ? '<br>' . e($nota) : '') . '</td></tr></table></td></tr></table></body></html>';
}

function enfileirarEmail(PDO $pdo, string $para, ?string $nome, string $assunto, string $html): void
{
    if (!MAIL_ATIVO || !filter_var($para, FILTER_VALIDATE_EMAIL)) return;
    $pdo->prepare('INSERT INTO fila_emails (destinatario, nome_destinatario, assunto, corpo_html) VALUES (:p,:n,:a,:c)')
        ->execute([':p' => $para, ':n' => $nome !== null ? mb_substr($nome, 0, 120) : null, ':a' => mb_substr($assunto, 0, 200), ':c' => $html]);

    static $agendado = false;
    if (MAIL_ENVIO_IMEDIATO && !$agendado && PHP_SAPI !== 'cli') {
        $agendado = true;
        register_shutdown_function(function () {      // envia depois de a página estar pronta
            try { processarFilaEmails(getConexao(), 8); } catch (Throwable $e) { /* a tarefa agendada tenta de novo */ }
        });
    }
}

/** @return array{enviados:int,falhados:int} */
function processarFilaEmails(PDO $pdo, int $limite = 10): array
{
    $res = ['enviados' => 0, 'falhados' => 0];
    if (!MAIL_ATIVO) return $res;
    $q = $pdo->prepare("SELECT id_email FROM fila_emails WHERE estado='pendente' AND tentativas < :max ORDER BY id_email ASC LIMIT " . (int)$limite);
    $q->execute([':max' => MAIL_MAX_TENTATIVAS]);
    foreach ($q->fetchAll(PDO::FETCH_COLUMN) as $id) {
        $lock = $pdo->prepare("UPDATE fila_emails SET estado='a_enviar', data_tentativa=NOW() WHERE id_email=:id AND estado='pendente'");
        $lock->execute([':id' => $id]);
        if ($lock->rowCount() !== 1) continue;              // outro processo já pegou neste e-mail

        $m = $pdo->prepare('SELECT * FROM fila_emails WHERE id_email = :id');
        $m->execute([':id' => $id]);
        $mail = $m->fetch();
        [$ok, $erro] = EnviadorEmail::enviar($mail['destinatario'], $mail['nome_destinatario'], $mail['assunto'], $mail['corpo_html']);

        if ($ok) {
            $pdo->prepare("UPDATE fila_emails SET estado='enviado', tentativas=tentativas+1, erro=NULL, data_envio=NOW() WHERE id_email=:id")->execute([':id' => $id]);
            $res['enviados']++;
        } else {
            $tentativas = (int)$mail['tentativas'] + 1;
            $pdo->prepare('UPDATE fila_emails SET estado=:e, tentativas=:t, erro=:err WHERE id_email=:id')
                ->execute([':e' => $tentativas >= MAIL_MAX_TENTATIVAS ? 'falhou' : 'pendente', ':t' => $tentativas, ':err' => mb_substr($erro, 0, 255), ':id' => $id]);
            $res['falhados']++;
        }
    }
    return $res;
}

/** Gera o token, guarda só o seu hash e envia a ligação de confirmação. Sem e-mail ativo, a conta fica verificada. */
function iniciarVerificacaoEmail(PDO $pdo, int $idCandidato): void
{
    if (!MAIL_ATIVO) {
        $pdo->prepare('UPDATE candidatos SET email_verificado = 1 WHERE id_candidato = :id')->execute([':id' => $idCandidato]);
        return;
    }
    $s = $pdo->prepare('SELECT nome_completo, email FROM candidatos WHERE id_candidato = :id');
    $s->execute([':id' => $idCandidato]);
    if (!($c = $s->fetch())) return;
    $token = bin2hex(random_bytes(24));
    $pdo->prepare('UPDATE candidatos SET email_verificado = 0, token_verificacao = :t WHERE id_candidato = :id')
        ->execute([':t' => hash('sha256', $token), ':id' => $idCandidato]);
    enfileirarEmail($pdo, $c['email'], $c['nome_completo'], 'Confirme o seu e-mail',
        modeloEmail('Confirme o seu e-mail', '<p>Olá, ' . e($c['nome_completo']) . '.</p><p>Para poder candidatar-se às nossas vagas, confirme que este endereço de e-mail é seu.</p>',
            'Confirmar e-mail', BASE_URL . 'candidato/verificar_email.php?token=' . $token));
}

// ---------------------------------------------------------------------
// Menu SplitView: ícones e itens
// ---------------------------------------------------------------------
function icone(string $nome): string
{
    static $c = [
        'menu'     => '<path d="M4 6h16M4 12h16M4 18h16"/>',
        'grid'     => '<rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/>',
        'briefcase'=> '<rect x="3" y="7" width="18" height="13" rx="2"/><path d="M9 7V5a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2v2M3 13h18"/>',
        'files'    => '<path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/><path d="M14 3v5h5M9 13h6M9 17h6"/>',
        'calendar' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 11h18"/>',
        'users'    => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c0-3.6 2.9-6 6.5-6s6.5 2.4 6.5 6M16 4.5a3.5 3.5 0 0 1 0 7M18 14.4c2.2.6 3.5 2.5 3.5 5.6"/>',
        'building' => '<rect x="4" y="3" width="16" height="18" rx="1.5"/><path d="M9 7h2M13 7h2M9 11h2M13 11h2M9 15h2M13 15h2M10 21v-3h4v3"/>',
        'key'      => '<circle cx="8" cy="15" r="4"/><path d="M11 12l9-9M16 7l3 3M14 9l2 2"/>',
        'mail'     => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/>',
        'chart'    => '<path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/>',
        'logout'   => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/>',
        'bell'     => '<path d="M6 8a6 6 0 0 1 12 0c0 7 3 8 3 8H3s3-1 3-8M10.3 21a2 2 0 0 0 3.4 0"/>',
        'user'     => '<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 3.6-7 8-7s8 3 8 7"/>',
        'lock'     => '<rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/>',
        'login'    => '<path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4M10 17l5-5-5-5M15 12H3"/>',
        'search'   => '<circle cx="11" cy="11" r="7"/><path d="M21 21l-4.3-4.3"/>',
    ];
    return '<svg class="svg-ico" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
        . ($c[$nome] ?? '') . '</svg>';
}

function itemMenu(string $href, string $icone, string $rotulo, bool $ativo, int $badge = 0): string
{
    return '<li><a href="' . e($href) . '" class="' . ($ativo ? 'ativo' : '') . '" title="' . e($rotulo) . '"' . ($ativo ? ' aria-current="page"' : '') . '>'
        . icone($icone) . '<span class="txt">' . e($rotulo) . '</span>'
        . ($badge > 0 ? '<span class="badge">' . $badge . '</span>' : '') . '</a></li>';
}
