<?php
require_once __DIR__ . '/config/db.php';
require_auth();
$page_title = 'Categorías';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    try {
        if ($action === 'save') {
            $id = (int)($_POST['id'] ?? 0);
            $nombre = trim($_POST['nombre'] ?? '');
            $descripcion = trim($_POST['descripcion'] ?? '');
            $estado = $_POST['estado'] ?? 'ACTIVO';

            if ($nombre === '') {
                throw new Exception('El nombre de la categoría es obligatorio.');
            }

            if ($id > 0) {
                $stmt = $pdo->prepare('UPDATE categorias SET nombre=?, descripcion=?, estado=? WHERE id=?');
                $stmt->execute([$nombre, $descripcion, $estado, $id]);
                set_flash('success', 'Categoría actualizada correctamente.');
            } else {
                $stmt = $pdo->prepare('INSERT INTO categorias (nombre, descripcion, estado) VALUES (?, ?, ?)');
                $stmt->execute([$nombre, $descripcion, $estado]);
                set_flash('success', 'Categoría registrada correctamente.');
            }
        }

        if ($action === 'delete') {
            $id = (int)($_POST['id'] ?? 0);
            $check = $pdo->prepare('SELECT COUNT(*) FROM productos WHERE categoria_id = ?');
            $check->execute([$id]);
            if ((int)$check->fetchColumn() > 0) {
                throw new Exception('No puedes eliminar una categoría que tiene productos.');
            }
            $stmt = $pdo->prepare('DELETE FROM categorias WHERE id=?');
            $stmt->execute([$id]);
            set_flash('success', 'Categoría eliminada correctamente.');
        }
    } catch (Exception $e) {
        set_flash('error', $e->getMessage());
    }

    redirect_to('categorias.php');
}

$edit = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare('SELECT * FROM categorias WHERE id=?');
    $stmt->execute([(int)$_GET['edit']]);
    $edit = $stmt->fetch();
}

$categorias = $pdo->query('SELECT c.*, COUNT(p.id) AS productos
                          FROM categorias c
                          LEFT JOIN productos p ON p.categoria_id = c.id
                          GROUP BY c.id
                          ORDER BY c.id DESC')->fetchAll();

include __DIR__ . '/includes/header.php';
?>

<div class="page-grid">
    <section class="card form-card">
        <div class="section-title">
            <h2><?= $edit ? 'Editar categoría' : 'Nueva categoría' ?></h2>
            <?php if ($edit): ?><a href="<?= app_url('categorias.php') ?>">Cancelar</a><?php endif; ?>
        </div>
        <form method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id" value="<?= e($edit['id'] ?? '') ?>">

            <label>Nombre</label>
            <input type="text" name="nombre" maxlength="80" required value="<?= e($edit['nombre'] ?? '') ?>" placeholder="Ej. Electrónica">

            <label>Descripción</label>
            <textarea name="descripcion" maxlength="255" placeholder="Descripción corta"><?= e($edit['descripcion'] ?? '') ?></textarea>

            <label>Estado</label>
            <select name="estado">
                <option value="ACTIVO" <?= (($edit['estado'] ?? '') === 'ACTIVO') ? 'selected' : '' ?>>Activo</option>
                <option value="INACTIVO" <?= (($edit['estado'] ?? '') === 'INACTIVO') ? 'selected' : '' ?>>Inactivo</option>
            </select>

            <button class="btn primary full" type="submit">Guardar categoría</button>
        </form>
    </section>

    <section class="card table-card">
        <div class="section-title">
            <h2>Listado</h2>
            <span><?= count($categorias) ?> registros</span>
        </div>
        <div class="responsive-table">
            <table>
                <thead>
                <tr>
                    <th>Nombre</th>
                    <th>Productos</th>
                    <th>Estado</th>
                    <th>Acciones</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($categorias as $cat): ?>
                    <tr>
                        <td>
                            <strong><?= e($cat['nombre']) ?></strong><br>
                            <small><?= e($cat['descripcion']) ?></small>
                        </td>
                        <td><?= (int)$cat['productos'] ?></td>
                        <td><span class="badge neutral"><?= e($cat['estado']) ?></span></td>
                        <td class="actions">
                            <a class="btn mini" href="<?= app_url('categorias.php?edit=' . $cat['id']) ?>">Editar</a>
                            <form method="post" class="inline-form" onsubmit="return confirmDelete()">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= (int)$cat['id'] ?>">
                                <button class="btn mini danger" type="submit">Eliminar</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$categorias): ?>
                    <tr><td colspan="4" class="empty">No hay categorías registradas.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
