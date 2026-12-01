<?php
// =====================================================================
// CONSTANTES GLOBAIS DO SISTEMA — RH AZ
// =====================================================================

// Ajustar consoante a pasta do projeto dentro de htdocs (XAMPP)
define('BASE_URL', 'http://localhost/rh_az/');

define('DB_HOST', 'localhost');
define('DB_NAME', 'rh_az');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

define('UPLOAD_CV_DIR', __DIR__ . '/../uploads/cv/');
define('UPLOAD_FOTO_DIR', __DIR__ . '/../uploads/fotos/');
define('UPLOAD_CV_URL', BASE_URL . 'uploads/cv/');
define('UPLOAD_FOTO_URL', BASE_URL . 'uploads/fotos/');
// Documentos anexados às candidaturas (fora de acesso directo — servidos por download.php)
define('UPLOAD_DOC_DIR', __DIR__ . '/../uploads/documentos/');

define('NOME_EMPRESA', 'AZ — Recrutamento Online');
define('MAX_TENTATIVAS_LOGIN', 5);

// Fusos horário
date_default_timezone_set('Africa/Luanda');

require_once __DIR__ . '/mail.php';
