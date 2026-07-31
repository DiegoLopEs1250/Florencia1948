<?php
// Configuración general del sistema.
// Si subes el proyecto directo en htdocs, deja APP_BASE vacío.
// Si lo subes en una subcarpeta, usa algo como: /inventario

define('APP_NAME', 'Inventario App');
define('APP_BASE', '');
define('APP_VERSION', '1.2.0');

$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => APP_BASE === '' ? '/' : APP_BASE,
        'secure' => $https,
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
    session_start();
}

function app_url(string $path = ''): string
{
    $base = rtrim(APP_BASE, '/');
    $path = ltrim($path, '/');
    return $base . '/' . $path;
}

function e(?string $text): string
{
    return htmlspecialchars($text ?? '', ENT_QUOTES, 'UTF-8');
}

function redirect_to(string $path): void
{
    header('Location: ' . app_url($path));
    exit;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void
{
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $token = $_POST['csrf_token'] ?? '';

        if (!$token || !hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
            $_SESSION['flash_error'] = 'La sesión del formulario expiró. Intenta de nuevo.';
            redirect_to('error.php?code=403');
        }
    }
}

function set_flash(string $type, string $message): void
{
    $_SESSION['flash_' . $type] = $message;
}

function get_flash(string $type): ?string
{
    $key = 'flash_' . $type;

    if (!empty($_SESSION[$key])) {
        $message = $_SESSION[$key];
        unset($_SESSION[$key]);
        return $message;
    }

    return null;
}

function is_logged(): bool
{
    return !empty($_SESSION['user']);
}

function current_user(): array
{
    return $_SESSION['user'] ?? [];
}

function is_admin(): bool
{
    return (current_user()['rol'] ?? '') === 'ADMIN';
}

function require_auth(): void
{
    if (!is_logged()) {
        redirect_to('login.php');
    }
}

function require_admin(): void
{
    require_auth();

    if (!is_admin()) {
        set_flash('error', 'No tienes permisos para entrar a esta sección.');
        redirect_to('dashboard.php');
    }
}

function money_format_app($amount): string
{
    return '$' . number_format((float) $amount, 2);
}

function active_class(string $page): string
{
    $current = basename($_SERVER['PHP_SELF']);
    return $current === $page ? 'active' : '';
}

function save_uploaded_image(string $field, string $folder): ?string
{
    if (empty($_FILES[$field]['name']) || $_FILES[$field]['error'] !== UPLOAD_ERR_OK) {
        return null;
    }

    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp'
    ];

    $tmp = $_FILES[$field]['tmp_name'];
    $mime = mime_content_type($tmp);

    if (!isset($allowed[$mime])) {
        set_flash('error', 'Solo se permiten imágenes JPG, PNG o WEBP.');
        return null;
    }

    if ($_FILES[$field]['size'] > 2 * 1024 * 1024) {
        set_flash('error', 'La imagen no debe pesar más de 2 MB.');
        return null;
    }

    $dir = __DIR__ . '/../uploads/' . trim($folder, '/');

    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }

    $filename = date('YmdHis') . '_' . bin2hex(random_bytes(6)) . '.' . $allowed[$mime];
    $target = $dir . '/' . $filename;

    if (!move_uploaded_file($tmp, $target)) {
        set_flash('error', 'No se pudo subir la imagen.');
        return null;
    }

    return 'uploads/' . trim($folder, '/') . '/' . $filename;
}