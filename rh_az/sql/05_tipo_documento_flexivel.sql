-- =====================================================================
-- MIGRAÇÃO 05 — Tipo de documento flexível.
-- O tipo passa de ENUM a VARCHAR, para novos tipos (ex.: carta_conducao) poderem ser
-- acrescentados apenas em includes/funcoes.php (constante DOC_TIPOS), sem alterar a BD.
-- Também repara registos que ficaram com tipo vazio (causa do aviso "Undefined array key").
-- =====================================================================
USE rh_az;
ALTER TABLE documentos_candidatura MODIFY tipo VARCHAR(40) NOT NULL;
UPDATE documentos_candidatura SET tipo = 'carta_conducao' WHERE tipo = '' AND nome_original LIKE '%ondu%';
UPDATE documentos_candidatura SET tipo = 'outro'          WHERE tipo = '';
