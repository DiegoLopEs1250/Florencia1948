<?php
require_once __DIR__ . '/config/app.php';
$code = (int)($_GET['code'] ?? http_response_code());
if ($code < 400) {
    $code = 500;
}
http_response_code($code);

$titles = [
    403 => 'Acceso no permitido',
    404 => 'Página no encontrada',
    500 => 'Error interno',
];
$title = $titles[$code] ?? 'Ocurrió un error';
$message = get_flash('error') ?: 'No se pudo completar la solicitud. Revisa la ruta o intenta nuevamente.';
$back = is_logged() ? 'dashboard.php' : 'login.php';
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> - <?= e(APP_NAME) ?></title>
    <link rel="stylesheet" href="<?= app_url('assets/css/app.css?v=' . APP_VERSION) ?>">
</head>
<body class="error-body">
    <section class="error-card">
        <div class="error-code"><?= e((string)$code) ?></div>
        <h1><?= e($title) ?></h1>
        <p><?= e($message) ?></p>
        <a class="btn primary" href="<?= app_url($back) ?>">Volver</a>
    </section>
</body>
</html>
