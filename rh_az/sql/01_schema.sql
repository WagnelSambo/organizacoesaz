-- =====================================================================
-- SISTEMA DE INFORMAÇÃO PARA GESTÃO DE RECRUTAMENTO ONLINE — EMPRESA AZ
-- Script de criação da base de dados (MySQL 8 / MariaDB)
-- Modelo relacional normalizado até à 3ª Forma Normal (3FN)
-- Autor: Wagnel Sambo | Instituto Politécnico de Cabinda
-- =====================================================================

CREATE DATABASE IF NOT EXISTS rh_az
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE rh_az;

-- ---------------------------------------------------------------------
-- 1. DEPARTAMENTOS
-- ---------------------------------------------------------------------
CREATE TABLE departamentos (
    id_departamento     INT AUTO_INCREMENT PRIMARY KEY,
    nome                VARCHAR(80)  NOT NULL UNIQUE,
    descricao           VARCHAR(255) NULL,
    estado              ENUM('ativo','inativo') NOT NULL DEFAULT 'ativo',
    data_criacao        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 2. PERFIS DE UTILIZADOR (controlo de acesso baseado em papéis)
-- ---------------------------------------------------------------------
CREATE TABLE perfis (
    id_perfil     INT AUTO_INCREMENT PRIMARY KEY,
    nome          VARCHAR(40) NOT NULL UNIQUE   -- Administrador, Recrutador, Candidato
) ENGINE=InnoDB;

INSERT INTO perfis (nome) VALUES ('Administrador'), ('Recrutador'), ('Candidato');

-- ---------------------------------------------------------------------
-- 3. UTILIZADORES INTERNOS (Administradores / Recrutadores)
-- ---------------------------------------------------------------------
CREATE TABLE utilizadores (
    id_utilizador   INT AUTO_INCREMENT PRIMARY KEY,
    id_perfil       INT NOT NULL,
    nome_completo   VARCHAR(120) NOT NULL,
    email           VARCHAR(150) NOT NULL UNIQUE,
    senha_hash      VARCHAR(255) NOT NULL,           -- password_hash() BCRYPT
    telefone        VARCHAR(30)  NULL,
    estado          ENUM('ativo','bloqueado') NOT NULL DEFAULT 'ativo',
    tentativas_login TINYINT NOT NULL DEFAULT 0,
    ultimo_login    DATETIME NULL,
    data_criacao    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_util_perfil FOREIGN KEY (id_perfil) REFERENCES perfis(id_perfil)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 4. CANDIDATOS (autocadastro público)
-- ---------------------------------------------------------------------
CREATE TABLE candidatos (
    id_candidato        INT AUTO_INCREMENT PRIMARY KEY,
    nome_completo        VARCHAR(120) NOT NULL,
    numero_bi            VARCHAR(20)  NOT NULL UNIQUE,
    data_nascimento       DATE NOT NULL,
    genero                ENUM('Masculino','Feminino') NOT NULL,
    email                 VARCHAR(150) NOT NULL UNIQUE,
    senha_hash            VARCHAR(255) NOT NULL,
    telefone              VARCHAR(30) NOT NULL,
    provincia             VARCHAR(60) NULL,
    municipio              VARCHAR(60) NULL,
    endereco              VARCHAR(255) NULL,
    foto                  VARCHAR(255) NULL,
    curriculo_pdf          VARCHAR(255) NULL,        -- caminho do ficheiro CV
    nivel_academico        ENUM('Ensino Médio','Bacharelato','Licenciatura','Mestrado','Doutoramento') NOT NULL,
    estado_conta           ENUM('ativo','bloqueado') NOT NULL DEFAULT 'ativo',
    email_verificado       TINYINT(1) NOT NULL DEFAULT 0,
    token_verificacao      VARCHAR(100) NULL,
    data_cadastro          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;
-- Nota: a validação de idade mínima (16 anos) é feita em PHP no momento do
-- cadastro (candidato/cadastro.php), já que o MySQL não permite funções
-- não-determinísticas como CURDATE() dentro de CHECK CONSTRAINTS.

-- ---------------------------------------------------------------------
-- 5. EXPERIÊNCIA PROFISSIONAL DO CANDIDATO (1:N)
-- ---------------------------------------------------------------------
CREATE TABLE experiencias_profissionais (
    id_experiencia   INT AUTO_INCREMENT PRIMARY KEY,
    id_candidato     INT NOT NULL,
    empresa          VARCHAR(120) NOT NULL,
    cargo            VARCHAR(100) NOT NULL,
    data_inicio      DATE NOT NULL,
    data_fim         DATE NULL,                       -- NULL = emprego atual
    descricao        VARCHAR(500) NULL,
    CONSTRAINT fk_exp_candidato FOREIGN KEY (id_candidato)
        REFERENCES candidatos(id_candidato) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 6. FORMAÇÃO ACADÉMICA DO CANDIDATO (1:N)
-- ---------------------------------------------------------------------
CREATE TABLE formacoes_academicas (
    id_formacao      INT AUTO_INCREMENT PRIMARY KEY,
    id_candidato     INT NOT NULL,
    instituicao      VARCHAR(150) NOT NULL,
    curso            VARCHAR(120) NOT NULL,
    grau             ENUM('Ensino Médio','Bacharelato','Licenciatura','Mestrado','Doutoramento') NOT NULL,
    ano_conclusao    YEAR NOT NULL,
    CONSTRAINT fk_form_candidato FOREIGN KEY (id_candidato)
        REFERENCES candidatos(id_candidato) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 7. COMPETÊNCIAS / SKILLS (catálogo) e associação N:N
-- ---------------------------------------------------------------------
CREATE TABLE competencias (
    id_competencia   INT AUTO_INCREMENT PRIMARY KEY,
    nome             VARCHAR(80) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE candidato_competencia (
    id_candidato     INT NOT NULL,
    id_competencia   INT NOT NULL,
    nivel            ENUM('Básico','Intermédio','Avançado') NOT NULL DEFAULT 'Básico',
    PRIMARY KEY (id_candidato, id_competencia),
    CONSTRAINT fk_cc_candidato FOREIGN KEY (id_candidato)
        REFERENCES candidatos(id_candidato) ON DELETE CASCADE,
    CONSTRAINT fk_cc_competencia FOREIGN KEY (id_competencia)
        REFERENCES competencias(id_competencia) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 8. VAGAS DE EMPREGO
-- ---------------------------------------------------------------------
CREATE TABLE vagas (
    id_vaga            INT AUTO_INCREMENT PRIMARY KEY,
    id_departamento     INT NOT NULL,
    id_utilizador_criador INT NOT NULL,               -- recrutador que publicou
    titulo               VARCHAR(150) NOT NULL,
    descricao            TEXT NOT NULL,
    requisitos           TEXT NOT NULL,
    tipo_contrato        ENUM('Efetivo','Prazo Certo','Estágio','Temporário') NOT NULL,
    regime               ENUM('Presencial','Remoto','Híbrido') NOT NULL DEFAULT 'Presencial',
    localizacao          VARCHAR(120) NOT NULL,
    numero_vagas         SMALLINT NOT NULL DEFAULT 1,
    salario_min          DECIMAL(12,2) NULL,
    salario_max          DECIMAL(12,2) NULL,
    data_publicacao      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    data_limite           DATE NOT NULL,
    estado                ENUM('rascunho','publicada','encerrada','cancelada') NOT NULL DEFAULT 'rascunho',
    CONSTRAINT fk_vaga_dep FOREIGN KEY (id_departamento) REFERENCES departamentos(id_departamento),
    CONSTRAINT fk_vaga_user FOREIGN KEY (id_utilizador_criador) REFERENCES utilizadores(id_utilizador)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 9. CANDIDATURAS (relação N:N entre candidatos e vagas, com atributos)
-- ---------------------------------------------------------------------
CREATE TABLE candidaturas (
    id_candidatura     INT AUTO_INCREMENT PRIMARY KEY,
    id_candidato        INT NOT NULL,
    id_vaga             INT NOT NULL,
    carta_apresentacao  TEXT NULL,
    data_candidatura    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    estado               ENUM('submetida','em_analise','pre_selecionado','entrevista',
                              'aprovado','reprovado','desistiu') NOT NULL DEFAULT 'submetida',
    pontuacao_triagem    DECIMAL(5,2) NULL,
    observacoes_admin    TEXT NULL,
    data_atualizacao     DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uk_candidato_vaga (id_candidato, id_vaga),  -- impede candidatura duplicada
    CONSTRAINT fk_cand_candidato FOREIGN KEY (id_candidato) REFERENCES candidatos(id_candidato),
    CONSTRAINT fk_cand_vaga FOREIGN KEY (id_vaga) REFERENCES vagas(id_vaga)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 10. HISTÓRICO DE ALTERAÇÃO DE ESTADO DA CANDIDATURA (auditoria)
-- ---------------------------------------------------------------------
CREATE TABLE historico_candidatura (
    id_historico       INT AUTO_INCREMENT PRIMARY KEY,
    id_candidatura      INT NOT NULL,
    id_utilizador       INT NOT NULL,      -- quem alterou
    estado_anterior      VARCHAR(30) NULL,
    estado_novo          VARCHAR(30) NOT NULL,
    data_alteracao       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_hist_candidatura FOREIGN KEY (id_candidatura) REFERENCES candidaturas(id_candidatura),
    CONSTRAINT fk_hist_utilizador FOREIGN KEY (id_utilizador) REFERENCES utilizadores(id_utilizador)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 11. ENTREVISTAS
-- ---------------------------------------------------------------------
CREATE TABLE entrevistas (
    id_entrevista      INT AUTO_INCREMENT PRIMARY KEY,
    id_candidatura      INT NOT NULL,
    id_entrevistador     INT NOT NULL,
    data_hora            DATETIME NOT NULL,
    local_modalidade      VARCHAR(150) NOT NULL,       -- sala física ou link (online)
    resultado             ENUM('pendente','aprovado','reprovado') NOT NULL DEFAULT 'pendente',
    parecer                TEXT NULL,
    CONSTRAINT fk_entr_candidatura FOREIGN KEY (id_candidatura) REFERENCES candidaturas(id_candidatura),
    CONSTRAINT fk_entr_utilizador FOREIGN KEY (id_entrevistador) REFERENCES utilizadores(id_utilizador)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 12. NOTIFICAÇÕES (candidatos e utilizadores internos)
-- ---------------------------------------------------------------------
CREATE TABLE notificacoes (
    id_notificacao    INT AUTO_INCREMENT PRIMARY KEY,
    id_candidato       INT NULL,
    id_utilizador      INT NULL,
    titulo             VARCHAR(120) NOT NULL,
    mensagem           VARCHAR(500) NOT NULL,
    lida               TINYINT(1) NOT NULL DEFAULT 0,
    data_criacao       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_notif_candidato FOREIGN KEY (id_candidato) REFERENCES candidatos(id_candidato),
    CONSTRAINT fk_notif_utilizador FOREIGN KEY (id_utilizador) REFERENCES utilizadores(id_utilizador)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 13. LOGS DE ACESSO (segurança / auditoria de sessões)
-- ---------------------------------------------------------------------
CREATE TABLE logs_acesso (
    id_log         INT AUTO_INCREMENT PRIMARY KEY,
    tipo_utilizador ENUM('candidato','interno') NOT NULL,
    id_referencia   INT NOT NULL,          -- id_candidato ou id_utilizador
    endereco_ip     VARCHAR(45) NULL,
    acao            ENUM('login','logout','login_falhado') NOT NULL,
    data_hora       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- ÍNDICES ADICIONAIS PARA DESEMPENHO
-- ---------------------------------------------------------------------
CREATE INDEX idx_vagas_estado ON vagas(estado);
CREATE INDEX idx_candidaturas_estado ON candidaturas(estado);
CREATE INDEX idx_candidatos_email ON candidatos(email);
CREATE INDEX idx_vagas_departamento ON vagas(id_departamento);

-- ---------------------------------------------------------------------
-- UTILIZADOR ADMINISTRADOR PADRÃO
-- senha: Admin@2026  (hash BCRYPT gerado com password_hash())
-- ---------------------------------------------------------------------
INSERT INTO utilizadores (id_perfil, nome_completo, email, senha_hash)
VALUES (1, 'Administrador do Sistema', 'admin@az.co.ao',
        '$2b$10$jmF1uN82ohy9lqf0IvKeOOfrIZ7mdUrNfYSdk913ou6iHjC0P2KoC');
