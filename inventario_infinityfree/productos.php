<?php
require_once __DIR__ . '/config/db.php';
require_auth();
$page_title = 'Productos';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    try {
        if ($action === 'save') {
            $id = (int)($_POST['id'] ?? 0);
            $categoria_id = !empty($_POST['categoria_id']) ? (int)$_POST['categoria_id'] : null;
            $codigo = strtoupper(trim($_POST['codigo'] ?? ''));
            $nombre = trim($_POST['nombre'] ?? '');
            $descripcion = trim($_POST['descripcion'] ?? '');
            $costo = (float)($_POST['costo'] ?? 0);
            $precio = (float)($_POST['precio'] ?? 0);
            $stock_actual = (int)($_POST['stock_actual'] ?? 0);
            $stock_minimo = (int)($_POST['stock_minimo'] ?? 1);
            $estado = $_POST['estado'] ?? 'ACTIVO';

            if ($codigo === '' || $nombre === '') {
                throw new Exception('El código y el nombre son obligatorios.');
            }
            if ($costo < 0 || $precio < 0 || $stock_actual < 0 || $stock_minimo < 0) {
                throw new Exception('Los valores numéricos no pueden ser negativos.');
            }

            $imagen = save_uploaded_image('imagen', 'productos');

            if ($id > 0) {
                if ($imagen) {
                    $stmt = $pdo->prepare('UPDATE productos SET categoria_id=?, codigo=?, nombre=?, descripcion=?, costo=?, precio=?, stock_actual=?, stock_minimo=?, imagen=?, estado=? WHERE id=?');
                    $stmt->execute([$categoria_id, $codigo, $nombre, $descripcion, $costo, $precio, $stock_actual, $stock_minimo, $imagen, $estado, $id]);
                } else {
                    $stmt = $pdo->prepare('UPDATE productos SET categoria_id=?, codigo=?, nombre=?, descripcion=?, costo=?, precio=?, stock_actual=?, stock_minimo=?, estado=? WHERE id=?');
                    $stmt->execute([$categoria_id, $codigo, $nombre, $descripcion, $costo, $precio, $stock_actual, $stock_minimo, $estado, $id]);
                }
                set_flash('success', 'Producto actualizado correctamente.');
            } else {
                $stmt = $pdo->prepare('INSERT INTO productos (categoria_id, codigo, nombre, descripcion, costo, precio, stock_actual, stock_minimo, imagen, estado) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
                $stmt->execute([$categoria_id, $codigo, $nombre, $descripcion, $costo, $precio, $stock_actual, $stock_minimo, $imagen, $estado]);
                set_flash('success', 'Producto registrado correctamente.');
            }
        }

        if ($action === 'delete') {
            $id = (int)($_POST['id'] ?? 0);
            $stmt = $pdo->prepare('DELETE FROM productos WHERE id=?');
            $stmt->execute([$id]);
            set_flash('success', 'Producto eliminado correctamente.');
        }
    } catch (Exception $e) {
        set_flash('error', $e->getMessage());
    }

    redirect_to('productos.php');
}

$edit = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare('SELECT * FROM productos WHERE id=?');
    $stmt->execute([(int)$_GET['edit']]);
    $edit = $stmt->fetch();
}

$categorias = $pdo->query('SELECT * FROM categorias WHERE estado = "ACTIVO" ORDER BY nombre ASC')->fetchAll();
$buscar = trim($_GET['buscar'] ?? '');

if ($buscar !== '') {
    $stmt = $pdo->prepare('SELECT p.*, c.nombre AS categoria
                           FROM productos p
                           LEFT JOIN categorias c ON c.id = p.categoria_id
                           WHERE p.nombre LIKE ? OR p.codigo LIKE ? OR c.nombre LIKE ?
                           ORDER BY p.id DESC');
    $like = '%' . $buscar . '%';
    $stmt->execute([$like, $like, $like]);
    $productos = $stmt->fetchAll();
} else {
    $productos = $pdo->query('SELECT p.*, c.nombre AS categoria
                              FROM productos p
                              LEFT JOIN categorias c ON c.id = p.categoria_id
                              ORDER BY p.id DESC')->fetchAll();
}

include __DIR__ . '/includes/header.php';
?>

<div class="page-grid">
    <section class="card form-card">
        <div class="section-title">
            <h2><?= $edit ? 'Editar producto' : 'Nuevo producto' ?></h2>
            <?php if ($edit): ?><a href="<?= app_url('productos.php') ?>">Cancelar</a><?php endif; ?>
        </div>
        <form method="post" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id" value="<?= e($edit['id'] ?? '') ?>">

            <label>Categoría</label>
            <select name="categoria_id">
                <option value="">Sin categoría</option>
                <?php foreach ($categorias as $cat): ?>
                    <option value="<?= (int)$cat['id'] ?>" <?= ((int)($edit['categoria_id'] ?? 0) === (int)$cat['id']) ? 'selected' : '' ?>>
                        <?= e($cat['nombre']) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label>Código</label>
            <input type="text" name="codigo" maxlength="40" required value="<?= e($edit['codigo'] ?? '') ?>" placeholder="PROD-001">

            <label>Nombre</label>
            <input type="text" name="nombre" maxlength="120" required value="<?= e($edit['nombre'] ?? '') ?>" placeholder="Nombre del producto">

            <label>Descripción</label>
            <textarea name="descripcion" placeholder="Detalle del producto"><?= e($edit['descripcion'] ?? '') ?></textarea>

            <div class="form-row">
                <div>
                    <label>Costo</label>
                    <input type="number" step="0.01" min="0" name="costo" value="<?= e($edit['costo'] ?? '0') ?>">
                </div>
                <div>
                    <label>Precio</label>
                    <input type="number" step="0.01" min="0" name="precio" value="<?= e($edit['precio'] ?? '0') ?>">
                </div>
            </div>

            <div class="form-row">
                <div>
                    <label>Stock actual</label>
                    <input type="number" min="0" name="stock_actual" value="<?= e($edit['stock_actual'] ?? '0') ?>">
                </div>
                <div>
                    <label>Stock mínimo</label>
                    <input type="number" min="0" name="stock_minimo" value="<?= e($edit['stock_minimo'] ?? '1') ?>">
                </div>
            </div>

            <label>Imagen</label>
            <input type="file" name="imagen" accept="image/jpeg,image/png,image/webp">

            <label>Estado</label>
            <select name="estado">
                <option value="ACTIVO" <?= (($edit['estado'] ?? '') === 'ACTIVO') ? 'selected' : '' ?>>Activo</option>
                <option value="INACTIVO" <?= (($edit['estado'] ?? '') === 'INACTIVO') ? 'selected' : '' ?>>Inactivo</option>
            </select>

            <button class="btn primary full" type="submit">Guardar producto</button>
        </form>
    </section>

    <section class="card table-card">
        <div class="section-title wrap-title">
            <h2>Listado de productos</h2>
            <form method="get" class="search-form">
                <input type="search" name="buscar" value="<?= e($buscar) ?>" placeholder="Buscar producto...">
                <button class="btn mini" type="submit">Buscar</button>
            </form>
        </div>

        <div class="product-grid">
            <?php foreach ($productos as $p): ?>
                <?php $img = !empty($p['imagen']) ? app_url($p['imagen']) : app_url('assets/img/product.svg'); ?>
                <article class="product-card">
                    <img src="<?= e($img) ?>" alt="Producto">
                    <div class="product-info">
                        <small><?= e($p['codigo']) ?> · <?= e($p['categoria'] ?: 'Sin categoría') ?></small>
                        <h3><?= e($p['nombre']) ?></h3>
                        <p><?= e($p['descripcion']) ?></p>
                        <div class="product-meta">
                            <span>Stock: <strong><?= (int)$p['stock_actual'] ?></strong></span>
                            <span><?= money_format_app($p['precio']) ?></span>
                        </div>
                        <?php if ((int)$p['stock_actual'] <= (int)$p['stock_minimo']): ?>
                            <span class="badge out">Stock bajo</span>
                        <?php else: ?>
                            <span class="badge in">Disponible</span>
                        <?php endif; ?>
                        <div class="actions product-actions">
                            <a class="btn mini" href="<?= app_url('productos.php?edit=' . $p['id']) ?>">Editar</a>
                            <form method="post" class="inline-form" onsubmit="return confirmDelete()">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                                <button class="btn mini danger" type="submit">Eliminar</button>
                            </form>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
            <?php if (!$productos): ?>
                <p class="empty">No hay productos registrados.</p>
            <?php endif; ?>
        </div>
    </section>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
