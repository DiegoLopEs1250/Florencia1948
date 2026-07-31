<?php
require_once __DIR__ . '/config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect_to('login.php');
}

try {
    verify_csrf();

    $usuario = trim($_POST['usuario'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($usuario === '' || $password === '') {
        set_flash('error', 'Escribe usuario y contraseña.');
        redirect_to('login.php');
    }

    $stmt = $pdo->prepare("
        SELECT id, nombre, usuario, password, rol, foto, estado
        FROM usuarios
        WHERE usuario = :usuario
        AND estado = 'ACTIVO'
        LIMIT 1
    ");

    $stmt->execute([
        ':usuario' => $usuario
    ]);

    $user = $stmt->fetch();

    if (!$user) {
        set_flash('error', 'El usuario no existe o está inactivo.');
        redirect_to('login.php');
    }

    if (!password_verify($password, $user['password'])) {
        set_flash('error', 'Contraseña incorrecta.');
        redirect_to('login.php');
    }

    session_regenerate_id(true);

    $_SESSION['user'] = [
        'id' => $user['id'],
        'nombre' => $user['nombre'],
        'usuario' => $user['usuario'],
        'rol' => $user['rol'],
        'foto' => $user['foto'],
    ];

    redirect_to('dashboard.php');

} catch (Throwable $e) {
    set_flash('error', 'Error en login: ' . $e->getMessage());
    redirect_to('login.php');
}