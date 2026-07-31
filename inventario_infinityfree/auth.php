<?php
require_once __DIR__ . '/config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect_to('login.php');
}

verify_csrf();

$usuario = trim($_POST['usuario'] ?? '');
$password = $_POST['password'] ?? '';

if ($usuario === '' || $password === '') {
    set_flash('error', 'Escribe usuario y contraseña.');
    redirect_to('login.php');
}

$stmt = $pdo->prepare('SELECT * FROM usuarios WHERE usuario = ? AND estado = "ACTIVO" LIMIT 1');
$stmt->execute([$usuario]);
$user = $stmt->fetch();

if (!$user || !password_verify($password, $user['password'])) {
    set_flash('error', 'Usuario o contraseña incorrectos.');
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
