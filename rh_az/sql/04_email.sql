-- =====================================================================
-- MIGRAÇÃO 04 — E-mail: fila de envio, recuperação de senha,
-- confirmação de e-mail e lembretes de entrevista.
-- Executar UMA vez, depois de 03_documentos_entrevistas.sql.
-- =====================================================================
USE rh_az;

-- Preferência do candidato; contas já existentes consideram-se verificadas
ALTER TABLE candidatos
    ADD COLUMN notificacoes_email TINYINT(1) NOT NULL DEFAULT 1 AFTER email_verificado;
UPDATE candidatos SET email_verificado = 1;

ALTER TABLE entrevistas
    ADD COLUMN lembrete_enviado TINYINT(1) NOT NULL DEFAULT 0;

CREATE TABLE fila_emails (
    id_email           INT AUTO_INCREMENT PRIMARY KEY,
    destinatario       VARCHAR(150) NOT NULL,
    nome_destinatario  VARCHAR(120) NULL,
    assunto            VARCHAR(200) NOT NULL,
    corpo_html         MEDIUMTEXT NOT NULL,
    estado             ENUM('pendente','a_enviar','enviado','falhou') NOT NULL DEFAULT 'pendente',
    tentativas         TINYINT NOT NULL DEFAULT 0,
    erro               VARCHAR(255) NULL,
    data_criacao       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    data_tentativa     DATETIME NULL,
    data_envio         DATETIME NULL
) ENGINE=InnoDB;
CREATE INDEX idx_fila_estado ON fila_emails(estado, id_email);

CREATE TABLE recuperacao_senha (
    id_recuperacao  INT AUTO_INCREMENT PRIMARY KEY,
    id_candidato    INT NOT NULL,
    token_hash      CHAR(64) NOT NULL UNIQUE,          -- SHA-256 do token enviado por e-mail
    expira_em       DATETIME NOT NULL,
    usado           TINYINT(1) NOT NULL DEFAULT 0,
    endereco_ip     VARCHAR(45) NULL,
    data_criacao    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_rec_candidato FOREIGN KEY (id_candidato) REFERENCES candidatos(id_candidato) ON DELETE CASCADE
) ENGINE=InnoDB;
