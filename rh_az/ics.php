<?php
// Exporta uma entrevista como evento de calendário (.ics) — Google Calendar, Outlook, telemóvel.
require_once __DIR__ . '/config/auth.php';

$interno   = !empty($_SESSION['utilizador_id']);
$idCandSes = (int)($_SESSION['candidato_id'] ?? 0);
if (!$interno && !$idCandSes) { http_response_code(403); exit('Acesso negado.'); }

$pdo = getConexao();
$s = $pdo->prepare(
    'SELECT e.*, v.titulo, c.id_candidato, cd.nome_completo
     FROM entrevistas e
     JOIN candidaturas c ON c.id_candidatura = e.id_candidatura
     JOIN vagas v ON v.id_vaga = c.id_vaga
     JOIN candidatos cd ON cd.id_candidato = c.id_candidato
     WHERE e.id_entrevista = :id'
);
$s->execute([':id' => (int)($_GET['id'] ?? 0)]);
$en = $s->fetch();
if (!$en || (!$interno && (int)$en['id_candidato'] !== $idCandSes)) { http_response_code(404); exit('Entrevista não encontrada.'); }

function icsTexto(string $t): string
{
    return str_replace(["\\", ";", ",", "\r\n", "\n"], ["\\\\", "\\;", "\\,", "\\n", "\\n"], $t);
}

$ini = new DateTime($en['data_hora'], new DateTimeZone('Africa/Luanda'));
$fim = (clone $ini)->modify('+' . (int)$en['duracao_min'] . ' minutes');
$descricao = icsTexto('Entrevista para a vaga: ' . $en['titulo'] . ' (' . ucfirst($en['tipo']) . ')');
if ($en['instrucoes']) $descricao .= '\\n' . icsTexto($en['instrucoes']);

$linhas = [
    'BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//RH AZ//Recrutamento//PT', 'CALSCALE:GREGORIAN', 'METHOD:PUBLISH',
    'BEGIN:VEVENT',
    'UID:entrevista-' . (int)$en['id_entrevista'] . '@rh-az',
    'DTSTAMP:' . gmdate('Ymd\THis\Z'),
    'DTSTART;TZID=Africa/Luanda:' . $ini->format('Ymd\THis'),
    'DTEND;TZID=Africa/Luanda:' . $fim->format('Ymd\THis'),
    'SUMMARY:' . icsTexto('Entrevista — ' . $en['titulo']),
    'LOCATION:' . icsTexto($en['local_modalidade']),
    'DESCRIPTION:' . $descricao,
    'BEGIN:VALARM', 'TRIGGER:-PT1H', 'ACTION:DISPLAY', 'DESCRIPTION:Entrevista dentro de 1 hora', 'END:VALARM',
    'END:VEVENT', 'END:VCALENDAR',
];

header('Content-Type: text/calendar; charset=utf-8');
header('Content-Disposition: attachment; filename="entrevista_' . (int)$en['id_entrevista'] . '.ics"');
echo implode("\r\n", $linhas) . "\r\n";
