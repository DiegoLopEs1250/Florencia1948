<?php
require_once __DIR__ . '/../config/app.php';
$user = current_user();
$avatar = !empty($user['foto']) ? app_url($user['foto']) : app_url('assets/img/avatar.svg');
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#d56fbf">
    <title><?= e(APP_NAME) ?></title>
    <link rel="manifest" href="<?= app_url('manifest.json') ?>">
    <link rel="icon" href="<?= app_url('assets/img/icon-192.png') ?>">
    <link rel="apple-touch-icon" href="<?= app_url('assets/img/icon-192.png') ?>">
    <link rel="stylesheet" href="<?= app_url('assets/css/app.css?v=' . APP_VERSION) ?>">
</head>
<body>
<div class="app-shell">
    <aside class="sidebar" id="sidebar">
        <div class="brand">
            <div class="brand-icon">I</div>
            <div>
                <strong><?= e(APP_NAME) ?></strong>
                <small>PWA inventario</small>
            </div>
        </div>

        <nav class="side-nav">
            <a class="<?= active_class('dashboard.php') ?>" href="<?= app_url('dashboard.php') ?>">🏠 <span>Inicio</span></a>
            <a class="<?= active_class('productos.php') ?>" href="<?= app_url('productos.php') ?>">📦 <span>Productos</span></a>
            <a class="<?= active_class('categorias.php') ?>" href="<?= app_url('categorias.php') ?>">🏷️ <span>Categorías</span></a>
            <a class="<?= active_class('movimientos.php') ?>" href="<?= app_url('movimientos.php') ?>">🔁 <span>Movimientos</span></a>
            <a class="<?= active_class('reportes.php') ?>" href="<?= app_url('reportes.php') ?>">📊 <span>Reportes</span></a>
            <?php if (is_admin()): ?>
                <a class="<?= active_class('usuarios.php') ?>" href="<?= app_url('usuarios.php') ?>">👤 <span>Usuarios</span></a>
            <?php endif; ?>
        </nav>

        <a class="logout-link" href="<?= app_url('logout.php') ?>">Cerrar sesión</a>
    </aside>

    <main class="main-content">
        <header class="topbar">
            <button class="menu-btn" id="menuBtn" type="button">☰</button>
            <div class="top-title">
                <strong><?= e($page_title ?? 'Panel') ?></strong>
                <small><?= date('d/m/Y') ?></small>
            </div>
            <div class="user-pill">
                <img src="<?= e($avatar) ?>" alt="Avatar">
                <div>
                    <strong><?= e($user['nombre'] ?? 'Usuario') ?></strong>
                    <small><?= e($user['rol'] ?? '') ?></small>
                </div>
            </div>
        </header>

        <section class="content-wrap">
            <?php if ($msg = get_flash('success')): ?>
                <div class="alert success"><?= e($msg) ?></div>
            <?php endif; ?>
            <?php if ($msg = get_flash('error')): ?>
                <div class="alert error"><?= e($msg) ?></div>
            <?php endif; ?>
