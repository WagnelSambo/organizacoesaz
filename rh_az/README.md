# Sistema de Gestão de Recrutamento Online — Empresa AZ

Sistema desenvolvido em **PHP nativo (PDO) + MySQL**, pronto para correr em **XAMPP**.

## 1. Instalação

1. Copie a pasta `rh_az` para `C:\xampp\htdocs\` (ou equivalente no Linux/Mac).
2. Abra o **phpMyAdmin** e importe, por esta ordem:
   - `sql/01_schema.sql` (cria a base de dados e as tabelas)
   - `sql/02_dados_exemplo.sql` (departamentos e competências de exemplo)
   - `sql/03_documentos_entrevistas.sql` (**novo** — documentos, entrevistas, notificações; executar uma única vez)
3. Confirme em `config/constants.php` que `BASE_URL`, `DB_USER` e `DB_PASS` correspondem
   ao seu ambiente XAMPP (por omissão: utilizador `root`, sem senha).
4. Aceda a `http://localhost/rh_az/`.

## 2. Acessos

- **Site público / candidatos**: `http://localhost/rh_az/index.php`
  - Registo de candidatos: `candidato/cadastro.php`
- **Administração**: `http://localhost/rh_az/admin/login.php`
  - Utilizador padrão: `admin@az.co.ao`
  - Senha padrão: `Admin@2026`
  - **Altere esta senha após o primeiro acesso.**

### Requisitos PHP (XAMPP)

PHP 7.4 ou superior com as extensões `pdo_mysql`, `mbstring` e `fileinfo` (ativas por omissão no XAMPP).
Para anexos até 5 MB, confirme no `php.ini`: `upload_max_filesize` e `post_max_size` com, pelo menos, `12M`
(a candidatura pode conter até 5 ficheiros).

## 2.1 Novas funcionalidades

**Documentos na candidatura**
- Cada vaga define os documentos obrigatórios (CV, BI, certificados, registo criminal…) ao ser publicada.
- O candidato anexa-os ao candidatar-se (PDF, JPG, PNG, DOC, DOCX; máx. 5 MB). Se a vaga exige CV e o perfil já tem um, é reutilizado.
- Depois de submeter, o candidato pode enviar/remover documentos em *Minhas Candidaturas → Documentos*.
- O recrutador valida ou rejeita cada documento (com motivo); o candidato é notificado e substitui o rejeitado.
- Os ficheiros ficam em `uploads/` com nome aleatório, bloqueados por `.htaccess` e entregues apenas por `download.php`
  (verifica a sessão e a posse do ficheiro; valida extensão **e** tipo MIME real).

**Entrevistas**
- Agenda em `admin/entrevistas.php`: marcar, editar, cancelar, registar resultado/parecer/pontuação (1–10).
- Deteção de conflitos de horário (entrevistador **e** candidato), horário permitido 07:00–20:00, duração e modalidade (presencial/online/telefone), instruções.
- O candidato recebe notificação, confirma presença ou pede outro horário; o recrutador aceita ou recusa a proposta.
- Exportação de cada entrevista para calendário (`.ics`) e relatório de entrevistas (PDF/Excel/Word).

**Outras melhorias**
- Ficha completa da candidatura (`admin/candidatura_ver.php`): perfil, documentos, entrevistas, histórico e avaliação interna (pontuação + observações).
- Notificações internas para candidatos e equipa (com contador na barra lateral).
- Perfil do candidato (`candidato/perfil.php`): dados, fotografia, CV, senha, experiência, formação e competências.
- Lista de vagas com pesquisa e filtros (`candidato/vagas_disponiveis.php`); desistência de candidaturas.
- Painel com entrevistas de hoje, documentos por validar e pedidos de reagendamento.
- Segurança: tokens CSRF, ações destrutivas por POST (antes eram ligações GET), `session_regenerate_id()` no login, cookies `HttpOnly`/`SameSite`.

**Versão 6 — segurança e gestão**
- Edição completa de vagas (`admin/vaga_editar.php`): estado, datas, salário, documentos exigidos; ligação direta às candidaturas de cada vaga.
- Funil de recrutamento e ranking de vagas no dashboard.
- Reposição de senha pelo administrador (senha temporária) para candidatos e utilizadores internos; um administrador não pode bloquear a própria conta.
- Bloqueio temporário do login do candidato (5 falhas em 15 minutos); CSRF nos formulários de login e registo.
- Consentimento para tratamento de dados pessoais no registo; senhas novas com mínimo de 8 caracteres.
- Utilizadores e departamentos passaram a usar POST + CSRF, validação de e-mail e nomes duplicados, e reativação de departamentos.
- `limpar()` já não escapa HTML ao guardar (evita `&amp;amp;`); o escape faz-se sempre na saída.

## 2.2 E-mail (opcional)

1. Importe `sql/04_email.sql` (uma vez). Contas já existentes ficam marcadas como verificadas.
2. Edite `config/mail.php`: dados SMTP, remetente e `MAIL_ATIVO = true`. (Gmail: use uma *palavra-passe de aplicação*.)
3. Em **Administração → E-mails** envie um e-mail de teste e acompanhe a fila (reenvio de falhados incluído).
4. Agende `cron/tarefas.php` de hora a hora (Agendador de Tarefas do Windows: `C:\xampp\php\php.exe C:\xampp\htdocs\rh_az\cron\tarefas.php`).

O que passa a funcionar: cópia por e-mail de todas as notificações aos candidatos (com opção de as desativar em Meu Perfil),
confirmação do e-mail no registo (obrigatória para candidatar-se), recuperação de senha por ligação de 1 hora,
lembrete de entrevista 24 h antes (candidato e entrevistador) e fila com 3 tentativas por e-mail.
Com `MAIL_ATIVO = false` o sistema funciona como antes, sem e-mails.

## 3. Exportação de Relatórios

- **Excel (.xls)** e **Word (.doc)**: funcionam imediatamente, sem instalação adicional.
- **PDF**: para gerar PDF nativo (recomendado), instale o Dompdf via Composer, na pasta do projeto:
  ```
  composer require dompdf/dompdf
  ```
  Sem o Dompdf instalado, o botão "PDF" abre uma página pronta para
  **Imprimir → Guardar como PDF** no navegador (funciona sem qualquer instalação).
- **Impressão direta**: botão "🖨 Imprimir" em cada listagem.

## 4. Estrutura de Pastas

```
rh_az/
├── admin/          páginas da área administrativa (RBAC: Administrador/Recrutador)
├── candidato/       páginas da área do candidato (autocadastro, candidaturas)
├── config/          configuração, ligação PDO e funções de autenticação
├── includes/        menus e funções partilhadas (funcoes.php: CSRF, uploads, notificações, entrevistas)
├── exports/         geração de relatórios (PDF, Excel, Word)
├── assets/css/      interface visual
├── uploads/         ficheiros enviados (documentos, CV, fotos) — acesso direto bloqueado
├── download.php     entrega segura de ficheiros      ics.php  exportação de entrevistas para calendário
└── sql/             scripts de criação e povoamento da base de dados
```

## 5. Segurança implementada

- Palavras-passe cifradas com `password_hash()` (BCRYPT).
- Consultas parametrizadas via PDO (proteção contra SQL Injection).
- Controlo de acesso baseado em papéis (RBAC): Administrador, Recrutador, Candidato.
- Bloqueio de conta após tentativas de login falhadas.
- Registo de auditoria (`logs_acesso`, `historico_candidatura`).
- Proteção CSRF em todos os formulários novos e nas ações de vagas e candidatos.
- Uploads validados (extensão, MIME real, tamanho), nomes aleatórios e acesso apenas via `download.php`.
