<?php
require_once __DIR__ . '/config/app.php';
if (is_logged()) {
    redirect_to('dashboard.php');
}
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#d56fbf">
    <title>Entrar - <?= e(APP_NAME) ?></title>
    <link rel="manifest" href="<?= app_url('manifest.json') ?>">
    <link rel="stylesheet" href="<?= app_url('assets/css/app.css?v=' . APP_VERSION) ?>">
</head>
<body class="login-body">
    <section class="login-card">
        <div class="login-hero">
            <div class="login-logo">I</div>
            <h1>Inventario móvil</h1>
            <p>Controla productos, entradas, salidas y stock desde el navegador como si fuera una app.</p>
        </div>

        <form class="login-form" method="post" action="<?= app_url('auth.php') ?>" autocomplete="off">
            <h2>Iniciar sesión</h2>
            <?php if ($msg = get_flash('error')): ?>
                <div class="alert error"><?= e($msg) ?></div>
            <?php endif; ?>
            <?= csrf_field() ?>
            <label>Usuario</label>
            <input type="text" name="usuario" maxlength="40" required placeholder="admin">

            <label>Contraseña</label>
            <div class="password-wrap">
                <input id="password" type="password" name="password" maxlength="80" required placeholder="Admin123">
                <button type="button" onclick="togglePassword('password')">Ver</button>
            </div>

            <button class="btn primary full" type="submit">Entrar</button>
            <small class="muted">Usuario inicial: admin / Admin123</small>
        </form>
    </section>
</body>
</html>
