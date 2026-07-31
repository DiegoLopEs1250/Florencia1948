<?php
require_once __DIR__ . '/config/db.php';
require_auth();
$page_title = 'Movimientos';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    try {
        $producto_id = (int)($_POST['producto_id'] ?? 0);
        $tipo = $_POST['tipo'] ?? '';
        $cantidad = (int)($_POST['cantidad'] ?? 0);
        $precio_unitario = (float)($_POST['precio_unitario'] ?? 0);
        $motivo = trim($_POST['motivo'] ?? '');

        if ($producto_id <= 0 || !in_array($tipo, ['ENTRADA', 'SALIDA'], true) || $cantidad <= 0) {
            throw new Exception('Selecciona producto, tipo y una cantidad válida.');
        }

        $pdo->beginTransaction();

        $stmt = $pdo->prepare('SELECT * FROM productos WHERE id=? FOR UPDATE');
        $stmt->execute([$producto_id]);
        $producto = $stmt->fetch();

        if (!$producto) {
            throw new Exception('Producto no encontrado.');
        }

        if ($tipo === 'SALIDA' && (int)$producto['stock_actual'] < $cantidad) {
            throw new Exception('No hay stock suficiente para registrar la salida.');
        }

        $nuevo_stock = $tipo === 'ENTRADA'
            ? (int)$producto['stock_actual'] + $cantidad
            : (int)$producto['stock_actual'] - $cantidad;

        $total = $cantidad * $precio_unitario;

        $stmt = $pdo->prepare('INSERT INTO movimientos (producto_id, usuario_id, tipo, cantidad, precio_unitario, total, motivo) VALUES (?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute([$producto_id, current_user()['id'] ?? null, $tipo, $cantidad, $precio_unitario, $total, $motivo]);

        $stmt = $pdo->prepare('UPDATE productos SET stock_actual=? WHERE id=?');
        $stmt->execute([$nuevo_stock, $producto_id]);

        $pdo->commit();
        set_flash('success', 'Movimiento registrado correctamente.');
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        set_flash('error', $e->getMessage());
    }

    redirect_to('movimientos.php');
}

$productos = $pdo->query('SELECT id, codigo, nombre, stock_actual, precio, costo FROM productos WHERE estado = "ACTIVO" ORDER BY nombre ASC')->fetchAll();
$movimientos = $pdo->query('SELECT m.*, p.codigo, p.nombre AS producto, u.nombre AS usuario_nombre
                            FROM movimientos m
                            JOIN productos p ON p.id = m.producto_id
                            LEFT JOIN usuarios u ON u.id = m.usuario_id
                            ORDER BY m.id DESC LIMIT 100')->fetchAll();

include __DIR__ . '/includes/header.php';
?>

<div class="page-grid">
    <section class="card form-card">
        <div class="section-title">
            <h2>Registrar movimiento</h2>
        </div>
        <form method="post">
            <?= csrf_field() ?>

            <label>Producto</label>
            <select name="producto_id" required id="productoSelect">
                <option value="">Selecciona un producto</option>
                <?php foreach ($productos as $p): ?>
                    <option value="<?= (int)$p['id'] ?>" data-precio="<?= e($p['precio']) ?>" data-costo="<?= e($p['costo']) ?>" data-stock="<?= (int)$p['stock_actual'] ?>">
                        <?= e($p['codigo'] . ' - ' . $p['nombre'] . ' / Stock: ' . $p['stock_actual']) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label>Tipo</label>
            <select name="tipo" required id="tipoMovimiento">
                <option value="ENTRADA">Entrada</option>
                <option value="SALIDA">Salida</option>
            </select>

            <div class="form-row">
                <div>
                    <label>Cantidad</label>
                    <input type="number" min="1" name="cantidad" required value="1">
                </div>
                <div>
                    <label>Precio unitario</label>
                    <input type="number" step="0.01" min="0" name="precio_unitario" id="precioUnitario" value="0">
                </div>
            </div>

            <label>Motivo</label>
            <textarea name="motivo" maxlength="255" placeholder="Ej. Compra, venta, ajuste, merma..."></textarea>

            <button class="btn primary full" type="submit">Guardar movimiento</button>
        </form>
    </section>

    <section class="card table-card">
        <div class="section-title">
            <h2>Historial</h2>
            <span>Últimos 100</span>
        </div>
        <div class="responsive-table">
            <table>
                <thead>
                <tr>
                    <th>Fecha</th>
                    <th>Producto</th>
                    <th>Tipo</th>
                    <th>Cantidad</th>
                    <th>Total</th>
                    <th>Usuario</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($movimientos as $m): ?>
                    <tr>
                        <td><?= e(date('d/m/Y H:i', strtotime($m['creado_en']))) ?></td>
                        <td>
                            <strong><?= e($m['producto']) ?></strong><br>
                            <small><?= e($m['codigo']) ?> · <?= e($m['motivo']) ?></small>
                        </td>
                        <td><span class="badge <?= $m['tipo'] === 'ENTRADA' ? 'in' : 'out' ?>"><?= e($m['tipo']) ?></span></td>
                        <td><?= (int)$m['cantidad'] ?></td>
                        <td><?= money_format_app($m['total']) ?></td>
                        <td><?= e($m['usuario_nombre'] ?: 'Sistema') ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$movimientos): ?>
                    <tr><td colspan="6" class="empty">Aún no hay movimientos.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
