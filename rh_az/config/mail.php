<?php
// =====================================================================
// CONFIGURAÇÃO DE E-MAIL — RH AZ
// 1) Preencha os dados do seu servidor SMTP e ponha MAIL_ATIVO = true.
// 2) Teste em Administração → E-mails → "Enviar e-mail de teste".
//
// Exemplos de servidor:
//   Gmail:     host smtp.gmail.com | porta 587 | segurança 'tls' | utilizador = o seu Gmail
//              senha = "Palavra-passe de aplicação" (Conta Google → Segurança → Verificação em 2 passos)
//   Outlook:   host smtp.office365.com | porta 587 | 'tls'
//   Domínio AZ: use os dados SMTP fornecidos pelo alojamento (porta 465 + 'ssl', ou 587 + 'tls')
// Deixe MAIL_HOST vazio para usar a função mail() do PHP (só funciona com sendmail configurado).
// NUNCA partilhe este ficheiro com a senha preenchida.
// =====================================================================
define('MAIL_ATIVO', false);

define('MAIL_HOST', 'smtp.gmail.com');
define('MAIL_PORTA', 587);
define('MAIL_SEGURANCA', 'tls');            // 'tls' (STARTTLS), 'ssl' ou '' (sem cifra, só para testes locais)
define('MAIL_UTILIZADOR', '');
define('MAIL_SENHA', '');

define('MAIL_REMETENTE', 'recrutamento@az.co.ao');
define('MAIL_REMETENTE_NOME', 'AZ — Recrutamento Online');

define('MAIL_VERIFICAR_CERT', true);        // ponha false apenas em servidores de teste com certificado próprio
define('MAIL_ENVIO_IMEDIATO', true);        // false = enviar só pela tarefa agendada (cron/tarefas.php)
define('MAIL_MAX_TENTATIVAS', 3);
