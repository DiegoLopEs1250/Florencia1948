<?php
require_once __DIR__ . '/config/db.php';
require_auth();
$page_title = 'Inicio';

$totalProductos = (int)$pdo->query('SELECT COUNT(*) FROM productos')->fetchColumn();
$totalCategorias = (int)$pdo->query('SELECT COUNT(*) FROM categorias')->fetchColumn();
$stockBajo = (int)$pdo->query('SELECT COUNT(*) FROM productos WHERE stock_actual <= stock_minimo AND estado = "ACTIVO"')->fetchColumn();
$valorInventario = (float)$pdo->query('SELECT COALESCE(SUM(stock_actual * costo),0) FROM productos WHERE estado = "ACTIVO"')->fetchColumn();

$stmt = $pdo->query('SELECT m.*, p.nombre AS producto, u.nombre AS usuario_nombre
                    FROM movimientos m
                    JOIN productos p ON p.id = m.producto_id
                    LEFT JOIN usuarios u ON u.id = m.usuario_id
                    ORDER BY m.id DESC LIMIT 6');
$movimientos = $stmt->fetchAll();

include __DIR__ . '/includes/header.php';
?>

<div class="welcome-card">
    <div>
        <span class="eyebrow">Panel principal</span>
        <h1>Hola, <?= e(current_user()['nombre'] ?? 'Usuario') ?> 👋</h1>
        <p>Desde aquí puedes revisar productos, registrar entradas y salidas, controlar stock bajo y consultar reportes.</p>
    </div>
    <div class="welcome-illustration">📦</div>
</div>

<div class="stats-grid">
    <article class="stat-card">
        <small>Productos</small>
        <strong><?= $totalProductos ?></strong>
        <span>Total registrados</span>
    </article>
    <article class="stat-card">
        <small>Categorías</small>
        <strong><?= $totalCategorias ?></strong>
        <span>Clasificación</span>
    </article>
    <article class="stat-card warning">
        <small>Stock bajo</small>
        <strong><?= $stockBajo ?></strong>
        <span>Requieren revisión</span>
    </article>
    <article class="stat-card">
        <small>Valor inventario</small>
        <strong><?= money_format_app($valorInventario) ?></strong>
        <span>Costo estimado</span>
    </article>
</div>

<div class="grid-two">
    <section class="card">
        <div class="section-title">
            <h2>Acciones rápidas</h2>
        </div>
        <div class="quick-actions">
            <a href="<?= app_url('productos.php') ?>" class="quick-btn">➕ Nuevo producto</a>
            <a href="<?= app_url('movimientos.php') ?>" class="quick-btn">📥 Registrar entrada</a>
            <a href="<?= app_url('movimientos.php') ?>" class="quick-btn">📤 Registrar salida</a>
            <a href="<?= app_url('reportes.php') ?>" class="quick-btn">📊 Ver reportes</a>
        </div>
    </section>

    <section class="card">
        <div class="section-title">
            <h2>Últimos movimientos</h2>
            <a href="<?= app_url('movimientos.php') ?>">Ver todo</a>
        </div>
        <div class="movement-list">
            <?php if (!$movimientos): ?>
                <p class="empty">Aún no hay movimientos.</p>
            <?php endif; ?>
            <?php foreach ($movimientos as $m): ?>
                <div class="movement-item">
                    <div>
                        <strong><?= e($m['producto']) ?></strong>
                        <small><?= e($m['motivo'] ?: 'Sin motivo') ?> · <?= e($m['usuario_nombre'] ?: 'Sistema') ?></small>
                    </div>
                    <span class="badge <?= $m['tipo'] === 'ENTRADA' ? 'in' : 'out' ?>">
                        <?= e($m['tipo']) ?> <?= (int)$m['cantidad'] ?>
                    </span>
                </div>
            <?php endforeach; ?>
        </div>
    </section>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
