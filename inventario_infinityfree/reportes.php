<?php
require_once __DIR__ . '/config/db.php';
require_auth();
$page_title = 'Reportes';

$stockBajo = $pdo->query('SELECT p.*, c.nombre AS categoria
                          FROM productos p
                          LEFT JOIN categorias c ON c.id = p.categoria_id
                          WHERE p.estado = "ACTIVO" AND p.stock_actual <= p.stock_minimo
                          ORDER BY p.stock_actual ASC')->fetchAll();

$topMovidos = $pdo->query('SELECT p.nombre, p.codigo, SUM(m.cantidad) AS total_movido
                           FROM movimientos m
                           JOIN productos p ON p.id = m.producto_id
                           GROUP BY p.id
                           ORDER BY total_movido DESC
                           LIMIT 10')->fetchAll();

$resumen = $pdo->query('SELECT
                        COUNT(*) AS productos,
                        COALESCE(SUM(stock_actual),0) AS unidades,
                        COALESCE(SUM(stock_actual * costo),0) AS valor_costo,
                        COALESCE(SUM(stock_actual * precio),0) AS valor_venta
                        FROM productos
                        WHERE estado = "ACTIVO"')->fetch();

include __DIR__ . '/includes/header.php';
?>

<div class="stats-grid">
    <article class="stat-card">
        <small>Productos activos</small>
        <strong><?= (int)$resumen['productos'] ?></strong>
        <span>En catálogo</span>
    </article>
    <article class="stat-card">
        <small>Unidades</small>
        <strong><?= (int)$resumen['unidades'] ?></strong>
        <span>Stock total</span>
    </article>
    <article class="stat-card">
        <small>Valor costo</small>
        <strong><?= money_format_app($resumen['valor_costo']) ?></strong>
        <span>Inversión aproximada</span>
    </article>
    <article class="stat-card">
        <small>Valor venta</small>
        <strong><?= money_format_app($resumen['valor_venta']) ?></strong>
        <span>Venta potencial</span>
    </article>
</div>

<div class="grid-two">
    <section class="card table-card">
        <div class="section-title">
            <h2>Productos con stock bajo</h2>
            <span><?= count($stockBajo) ?> alertas</span>
        </div>
        <div class="responsive-table">
            <table>
                <thead>
                <tr>
                    <th>Producto</th>
                    <th>Categoría</th>
                    <th>Stock</th>
                    <th>Mínimo</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($stockBajo as $p): ?>
                    <tr>
                        <td><strong><?= e($p['nombre']) ?></strong><br><small><?= e($p['codigo']) ?></small></td>
                        <td><?= e($p['categoria'] ?: 'Sin categoría') ?></td>
                        <td><span class="badge out"><?= (int)$p['stock_actual'] ?></span></td>
                        <td><?= (int)$p['stock_minimo'] ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$stockBajo): ?>
                    <tr><td colspan="4" class="empty">No hay productos con stock bajo.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

    <section class="card table-card">
        <div class="section-title">
            <h2>Productos con más movimiento</h2>
        </div>
        <div class="responsive-table">
            <table>
                <thead>
                <tr>
                    <th>Producto</th>
                    <th>Total movido</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($topMovidos as $p): ?>
                    <tr>
                        <td><strong><?= e($p['nombre']) ?></strong><br><small><?= e($p['codigo']) ?></small></td>
                        <td><?= (int)$p['total_movido'] ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$topMovidos): ?>
                    <tr><td colspan="2" class="empty">Aún no hay suficientes movimientos.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
