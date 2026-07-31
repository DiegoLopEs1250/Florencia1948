<?php
require_once __DIR__ . '/config/db.php';
require_admin();
$page_title = 'Usuarios';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    try {
        if ($action === 'save') {
            $id = (int)($_POST['id'] ?? 0);
            $nombre = trim($_POST['nombre'] ?? '');
            $usuario = trim($_POST['usuario'] ?? '');
            $password = $_POST['password'] ?? '';
            $rol = $_POST['rol'] ?? 'USUARIO';
            $estado = $_POST['estado'] ?? 'ACTIVO';

            if ($nombre === '' || $usuario === '') {
                throw new Exception('Nombre y usuario son obligatorios.');
            }

            $foto = save_uploaded_image('foto', 'usuarios');

            if ($id > 0) {
                if ($password !== '' && strlen($password) < 6) {
                    throw new Exception('La contraseña debe tener mínimo 6 caracteres.');
                }

                if ($password !== '' && $foto) {
                    $hash = password_hash($password, PASSWORD_DEFAULT);
                    $stmt = $pdo->prepare('UPDATE usuarios SET nombre=?, usuario=?, password=?, rol=?, foto=?, estado=? WHERE id=?');
                    $stmt->execute([$nombre, $usuario, $hash, $rol, $foto, $estado, $id]);
                } elseif ($password !== '') {
                    $hash = password_hash($password, PASSWORD_DEFAULT);
                    $stmt = $pdo->prepare('UPDATE usuarios SET nombre=?, usuario=?, password=?, rol=?, estado=? WHERE id=?');
                    $stmt->execute([$nombre, $usuario, $hash, $rol, $estado, $id]);
                } elseif ($foto) {
                    $stmt = $pdo->prepare('UPDATE usuarios SET nombre=?, usuario=?, rol=?, foto=?, estado=? WHERE id=?');
                    $stmt->execute([$nombre, $usuario, $rol, $foto, $estado, $id]);
                } else {
                    $stmt = $pdo->prepare('UPDATE usuarios SET nombre=?, usuario=?, rol=?, estado=? WHERE id=?');
                    $stmt->execute([$nombre, $usuario, $rol, $estado, $id]);
                }
                set_flash('success', 'Usuario actualizado correctamente.');
            } else {
                if (strlen($password) < 6) {
                    throw new Exception('La contraseña debe tener mínimo 6 caracteres.');
                }
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare('INSERT INTO usuarios (nombre, usuario, password, rol, foto, estado) VALUES (?, ?, ?, ?, ?, ?)');
                $stmt->execute([$nombre, $usuario, $hash, $rol, $foto, $estado]);
                set_flash('success', 'Usuario registrado correctamente.');
            }
        }

        if ($action === 'delete') {
            $id = (int)($_POST['id'] ?? 0);
            if ($id === (int)(current_user()['id'] ?? 0)) {
                throw new Exception('No puedes eliminar tu propio usuario.');
            }
            $stmt = $pdo->prepare('DELETE FROM usuarios WHERE id=?');
            $stmt->execute([$id]);
            set_flash('success', 'Usuario eliminado correctamente.');
        }
    } catch (Exception $e) {
        set_flash('error', $e->getMessage());
    }

    redirect_to('usuarios.php');
}

$edit = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare('SELECT * FROM usuarios WHERE id=?');
    $stmt->execute([(int)$_GET['edit']]);
    $edit = $stmt->fetch();
}

$usuarios = $pdo->query('SELECT * FROM usuarios ORDER BY id DESC')->fetchAll();
include __DIR__ . '/includes/header.php';
?>

<div class="page-grid">
    <section class="card form-card">
        <div class="section-title">
            <h2><?= $edit ? 'Editar usuario' : 'Nuevo usuario' ?></h2>
            <?php if ($edit): ?><a href="<?= app_url('usuarios.php') ?>">Cancelar</a><?php endif; ?>
        </div>
        <form method="post" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id" value="<?= e($edit['id'] ?? '') ?>">

            <label>Nombre</label>
            <input type="text" name="nombre" maxlength="80" required value="<?= e($edit['nombre'] ?? '') ?>">

            <label>Usuario</label>
            <input type="text" name="usuario" maxlength="40" required value="<?= e($edit['usuario'] ?? '') ?>">

            <label>Contraseña <?= $edit ? '(opcional)' : '' ?></label>
            <div class="password-wrap">
                <input id="passwordUser" type="password" name="password" maxlength="80" <?= $edit ? '' : 'required' ?>>
                <button type="button" onclick="togglePassword('passwordUser')">Ver</button>
            </div>

            <label>Foto</label>
            <input type="file" name="foto" accept="image/jpeg,image/png,image/webp">

            <div class="form-row">
                <div>
                    <label>Rol</label>
                    <select name="rol">
                        <option value="ADMIN" <?= (($edit['rol'] ?? '') === 'ADMIN') ? 'selected' : '' ?>>Administrador</option>
                        <option value="USUARIO" <?= (($edit['rol'] ?? '') === 'USUARIO') ? 'selected' : '' ?>>Usuario</option>
                    </select>
                </div>
                <div>
                    <label>Estado</label>
                    <select name="estado">
                        <option value="ACTIVO" <?= (($edit['estado'] ?? '') === 'ACTIVO') ? 'selected' : '' ?>>Activo</option>
                        <option value="INACTIVO" <?= (($edit['estado'] ?? '') === 'INACTIVO') ? 'selected' : '' ?>>Inactivo</option>
                    </select>
                </div>
            </div>

            <button class="btn primary full" type="submit">Guardar usuario</button>
        </form>
    </section>

    <section class="card table-card">
        <div class="section-title">
            <h2>Usuarios registrados</h2>
            <span><?= count($usuarios) ?> registros</span>
        </div>
        <div class="responsive-table">
            <table>
                <thead>
                <tr>
                    <th>Usuario</th>
                    <th>Rol</th>
                    <th>Estado</th>
                    <th>Acciones</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($usuarios as $u): ?>
                    <?php $foto = !empty($u['foto']) ? app_url($u['foto']) : app_url('assets/img/avatar.svg'); ?>
                    <tr>
                        <td class="user-cell">
                            <img src="<?= e($foto) ?>" alt="Foto">
                            <div><strong><?= e($u['nombre']) ?></strong><br><small><?= e($u['usuario']) ?></small></div>
                        </td>
                        <td><?= e($u['rol']) ?></td>
                        <td><span class="badge neutral"><?= e($u['estado']) ?></span></td>
                        <td class="actions">
                            <a class="btn mini" href="<?= app_url('usuarios.php?edit=' . $u['id']) ?>">Editar</a>
                            <form method="post" class="inline-form" onsubmit="return confirmDelete()">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                                <button class="btn mini danger" type="submit">Eliminar</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
