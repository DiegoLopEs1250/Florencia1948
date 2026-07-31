<?php
require_once __DIR__ . '/config/app.php';
$next = is_logged() ? 'dashboard.php' : 'login.php';
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#d56fbf">
    <meta http-equiv="refresh" content="1;url=<?= e(app_url($next)) ?>">
    <title><?= e(APP_NAME) ?> - Cargando</title>
    <link rel="manifest" href="<?= app_url('manifest.json') ?>">
    <link rel="stylesheet" href="<?= app_url('assets/css/app.css?v=' . APP_VERSION) ?>">
</head>
<body class="splash-body">
    <div class="splash-card">
        <div class="splash-logo">I</div>
        <h1><?= e(APP_NAME) ?></h1>
        <p>Cargando inventario...</p>
        <div class="loader"></div>
    </div>
</body>
</html>
