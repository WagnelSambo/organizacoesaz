<?php
require_once __DIR__ . '/../config/auth.php';
exigirLoginCandidato();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_validar();
    $pdo = getConexao();
    $s = $pdo->prepare('SELECT email_verificado FROM candidatos WHERE id_candidato = :id');
    $s->execute([':id' => (int)$_SESSION['candidato_id']]);
    if ((int)$s->fetchColumn() === 1) {
        flash('sucesso', 'O seu e-mail já está confirmado.');
    } elseif (!empty($_SESSION['verif_reenviada']) && time() - $_SESSION['verif_reenviada'] < 120) {
        flash('erro', 'Aguarde 2 minutos antes de pedir um novo e-mail.');
    } else {
        iniciarVerificacaoEmail($pdo, (int)$_SESSION['candidato_id']);
        $_SESSION['verif_reenviada'] = time();
        flash('sucesso', 'Enviámos um novo e-mail de confirmação. Verifique também a pasta de spam.');
    }
}
redirecionar('dashboard.php');
