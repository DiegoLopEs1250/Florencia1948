<?php
require_once __DIR__ . '/app.php';

// Datos reales de MySQL en InfinityFree.
$DB_HOST = 'sql305.infinityfree.com';
$DB_PORT = '3306';
$DB_NAME = 'if0_41861219_florenciaa';
$DB_USER = 'if0_41861219';
$DB_PASS = '100PREosaaa';

try {
    $pdo = new PDO(
        "mysql:host={$DB_HOST};port={$DB_PORT};dbname={$DB_NAME};charset=utf8mb4",
        $DB_USER,
        $DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
} catch (PDOException $e) {
    http_response_code(500);
    $_SESSION['flash_error'] = 'No se pudo conectar a la base de datos. Revisa config/db.php.';
    require __DIR__ . '/../error.php';
    exit;
}