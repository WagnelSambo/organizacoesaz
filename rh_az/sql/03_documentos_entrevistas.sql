-- =====================================================================
-- MIGRAÇÃO 03 — Documentos da candidatura, entrevistas avançadas,
-- notificações com ligação e histórico por candidato.
-- Executar UMA vez, depois de 01_schema.sql e 02_dados_exemplo.sql.
-- =====================================================================
USE rh_az;

-- 1) Vagas: documentos exigidos em cada vaga (lista separada por vírgulas)
ALTER TABLE vagas
    ADD COLUMN documentos_obrigatorios VARCHAR(150) NOT NULL DEFAULT 'curriculo,bi' AFTER estado;

-- 2) Documentos anexados a cada candidatura
CREATE TABLE documentos_candidatura (
    id_documento      INT AUTO_INCREMENT PRIMARY KEY,
    id_candidatura    INT NOT NULL,
    id_candidato      INT NOT NULL,
    tipo              ENUM('curriculo','bi','certificado','carta_recomendacao','registo_criminal','outro') NOT NULL,
    descricao         VARCHAR(120) NULL,
    nome_original     VARCHAR(255) NOT NULL,
    ficheiro          VARCHAR(255) NOT NULL,           -- nome aleatório guardado em uploads/documentos/
    mime              VARCHAR(100) NOT NULL,
    tamanho           INT UNSIGNED NOT NULL,
    estado_validacao  ENUM('pendente','validado','rejeitado') NOT NULL DEFAULT 'pendente',
    observacao        VARCHAR(255) NULL,
    id_validador      INT NULL,
    data_validacao    DATETIME NULL,
    data_upload       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_doc_candidatura FOREIGN KEY (id_candidatura) REFERENCES candidaturas(id_candidatura) ON DELETE CASCADE,
    CONSTRAINT fk_doc_candidato   FOREIGN KEY (id_candidato)   REFERENCES candidatos(id_candidato)    ON DELETE CASCADE,
    CONSTRAINT fk_doc_validador   FOREIGN KEY (id_validador)   REFERENCES utilizadores(id_utilizador) ON DELETE SET NULL
) ENGINE=InnoDB;
CREATE INDEX idx_doc_candidatura ON documentos_candidatura(id_candidatura);

-- 3) Entrevistas: modalidade, duração, estado, confirmação e reagendamento
ALTER TABLE entrevistas
    ADD COLUMN tipo ENUM('presencial','online','telefone') NOT NULL DEFAULT 'presencial' AFTER data_hora,
    ADD COLUMN duracao_min SMALLINT NOT NULL DEFAULT 30 AFTER tipo,
    ADD COLUMN estado ENUM('agendada','confirmada','reagendamento_solicitado','realizada','cancelada','nao_compareceu')
        NOT NULL DEFAULT 'agendada' AFTER local_modalidade,
    ADD COLUMN instrucoes VARCHAR(500) NULL,
    ADD COLUMN nova_data_proposta DATETIME NULL,
    ADD COLUMN motivo_candidato VARCHAR(300) NULL,
    ADD COLUMN pontuacao TINYINT NULL,                    -- 1 a 10, validada em PHP
    ADD COLUMN data_criacao DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    ADD COLUMN data_atualizacao DATETIME NULL ON UPDATE CURRENT_TIMESTAMP;
CREATE INDEX idx_entrevistas_data ON entrevistas(data_hora);

-- 4) Notificações com ligação para a página relevante
ALTER TABLE notificacoes
    ADD COLUMN ligacao VARCHAR(200) NULL AFTER mensagem;
CREATE INDEX idx_notif_candidato ON notificacoes(id_candidato, lida);
CREATE INDEX idx_notif_utilizador ON notificacoes(id_utilizador, lida);

-- 5) Histórico: permite registar alterações feitas pelo próprio candidato
ALTER TABLE historico_candidatura
    MODIFY id_utilizador INT NULL,
    ADD COLUMN nota VARCHAR(255) NULL;
