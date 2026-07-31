<?php
require_once __DIR__ . '/app.php';

// Datos de InfinityFree.
// Cambia estos valores por los datos reales de tu base de datos.
$DB_HOST = 'sqlXXX.infinityfree.com';
$DB_NAME = 'if0_xxxxx_inventario';
$DB_USER = 'if0_xxxxx';
$DB_PASS = 'TU_PASSWORD_DE_BASE_DE_DATOS';

try {
    $pdo = new PDO(
        "mysql:host={$DB_HOST};dbname={$DB_NAME};charset=utf8mb4",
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
