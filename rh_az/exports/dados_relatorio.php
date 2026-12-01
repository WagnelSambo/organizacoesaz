<?php
require_once __DIR__ . '/../config/database.php';

/**
 * Devolve [titulo, colunas[], linhas[]] consoante o tipo de relatório pedido.
 */
function obterDadosRelatorio(string $tipo, string $estado = ''): array
{
    $pdo = getConexao();

    if ($tipo === 'vagas') {
        $sql = "SELECT v.titulo AS 'Título', d.nome AS 'Departamento', v.tipo_contrato AS 'Contrato',
                       v.localizacao AS 'Localização', v.data_limite AS 'Prazo', v.estado AS 'Estado',
                       (SELECT COUNT(*) FROM candidaturas c WHERE c.id_vaga = v.id_vaga) AS 'Candidaturas'
                FROM vagas v JOIN departamentos d ON d.id_departamento = v.id_departamento
                ORDER BY v.data_publicacao DESC";
        $linhas = $pdo->query($sql)->fetchAll();
        return ['Relatório de Vagas - Organizações AZ', $linhas];
    }

    if ($tipo === 'candidatos') {
        $sql = "SELECT nome_completo AS 'Nome Completo', email AS 'E-mail', telefone AS 'Telefone',
                       nivel_academico AS 'Nível Académico', estado_conta AS 'Estado da Conta',
                       DATE_FORMAT(data_cadastro,'%d/%m/%Y') AS 'Data de Registo'
                FROM candidatos ORDER BY data_cadastro DESC";
        $linhas = $pdo->query($sql)->fetchAll();
        return ['Relatório de Candidatos Registados - Organizações AZ', $linhas];
    }

    if ($tipo === 'candidaturas') {
        $sql = "SELECT cd.nome_completo AS 'Candidato', v.titulo AS 'Vaga',
                       DATE_FORMAT(c.data_candidatura,'%d/%m/%Y') AS 'Data', c.estado AS 'Estado'
                FROM candidaturas c
                JOIN candidatos cd ON cd.id_candidato = c.id_candidato
                JOIN vagas v ON v.id_vaga = c.id_vaga";
        $params = [];
        if ($estado) { $sql .= " WHERE c.estado = :estado"; $params[':estado'] = $estado; }
        $sql .= " ORDER BY c.data_candidatura DESC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return ['Relatório de Candidaturas - Organizações AZ', $stmt->fetchAll()];
    }

    if ($tipo === 'entrevistas') {
        $sql = "SELECT DATE_FORMAT(e.data_hora,'%d/%m/%Y %H:%i') AS 'Data e Hora', cd.nome_completo AS 'Candidato',
                       v.titulo AS 'Vaga', e.tipo AS 'Modalidade', e.local_modalidade AS 'Local / Link',
                       u.nome_completo AS 'Entrevistador', e.estado AS 'Estado', e.resultado AS 'Resultado',
                       e.pontuacao AS 'Pontuação'
                FROM entrevistas e
                JOIN candidaturas c ON c.id_candidatura = e.id_candidatura
                JOIN candidatos cd ON cd.id_candidato = c.id_candidato
                JOIN vagas v ON v.id_vaga = c.id_vaga
                JOIN utilizadores u ON u.id_utilizador = e.id_entrevistador
                ORDER BY e.data_hora DESC";
        return ['Relatório de Entrevistas - Organizações AZ', $pdo->query($sql)->fetchAll()];
    }

    return ['Relatório', []];
}
