<?php
// =====================================================================
// TAREFAS AGENDADAS — executar de hora a hora (linha de comandos apenas)
//
// Windows (XAMPP) — Agendador de Tarefas, repetir a cada 1 hora:
//   Programa:  C:\xampp\php\php.exe
//   Argumentos: C:\xampp\htdocs\rh_az\cron\tarefas.php
// Linux:  0 * * * *  php /var/www/html/rh_az/cron/tarefas.php
//
// O que faz: (1) recoloca e-mails "presos"; (2) envia a fila pendente;
// (3) envia lembretes de entrevista (24 h antes); (4) limpa pedidos de recuperação expirados.
// =====================================================================
if (PHP_SAPI !== 'cli') { http_response_code(403); exit('Apenas linha de comandos.'); }

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/funcoes.php';
$pdo = getConexao();

// 1) E-mails que ficaram "a enviar" há mais de 10 minutos (processo interrompido)
$pdo->exec("UPDATE fila_emails SET estado='pendente' WHERE estado='a_enviar' AND data_tentativa < (NOW() - INTERVAL 10 MINUTE)");

// 3) Lembretes de entrevista
$lembretes = 0;
$q = $pdo->query(
    "SELECT e.*, c.id_candidato, v.titulo, u.nome_completo AS entrevistador, u.email AS email_entrevistador,
            cd.nome_completo AS candidato
     FROM entrevistas e
     JOIN candidaturas c ON c.id_candidatura = e.id_candidatura
     JOIN vagas v ON v.id_vaga = c.id_vaga
     JOIN candidatos cd ON cd.id_candidato = c.id_candidato
     JOIN utilizadores u ON u.id_utilizador = e.id_entrevistador
     WHERE e.estado IN ('agendada','confirmada') AND e.lembrete_enviado = 0
       AND e.data_hora > NOW() AND e.data_hora <= DATE_ADD(NOW(), INTERVAL 24 HOUR)"
);
foreach ($q->fetchAll() as $en) {
    notificarCandidato($pdo, (int)$en['id_candidato'], 'Lembrete de entrevista',
        'Lembrete: tem uma entrevista para "' . $en['titulo'] . '" em ' . date('d/m/Y', strtotime($en['data_hora'])) . ' às ' . date('H:i', strtotime($en['data_hora']))
        . '. Local: ' . $en['local_modalidade'] . '.' . ($en['estado'] === 'agendada' ? ' Não se esqueça de confirmar a presença.' : ''),
        'candidato/entrevistas.php');
    notificarUtilizador($pdo, (int)$en['id_entrevistador'], 'Lembrete de entrevista',
        'Entrevista com ' . $en['candidato'] . ' (' . $en['titulo'] . ') em ' . date('d/m/Y', strtotime($en['data_hora'])) . ' às ' . date('H:i', strtotime($en['data_hora'])) . '.',
        'admin/entrevistas.php');
    enfileirarEmail($pdo, $en['email_entrevistador'], $en['entrevistador'], 'Lembrete: entrevista em 24 horas',
        modeloEmail('Lembrete de entrevista',
            '<p>Olá, ' . e($en['entrevistador']) . '.</p><p>Tem uma entrevista com <strong>' . e($en['candidato']) . '</strong> para a vaga "' . e($en['titulo']) . '" em <strong>'
            . e(date('d/m/Y', strtotime($en['data_hora']))) . ' às ' . e(date('H:i', strtotime($en['data_hora']))) . '</strong>.<br>Local: ' . e($en['local_modalidade']) . '</p>',
            'Abrir agenda', BASE_URL . 'admin/entrevistas.php'));
    $pdo->prepare('UPDATE entrevistas SET lembrete_enviado = 1 WHERE id_entrevista = :id')->execute([':id' => $en['id_entrevista']]);
    $lembretes++;
}

// 2) Envio da fila (inclui os e-mails dos lembretes)
$envio = processarFilaEmails($pdo, 100);

// 4) Limpeza
$pdo->exec("DELETE FROM recuperacao_senha WHERE expira_em < (NOW() - INTERVAL 1 DAY)");

echo date('Y-m-d H:i:s') . " — lembretes: $lembretes | e-mails enviados: {$envio['enviados']} | com erro: {$envio['falhados']}\n";
