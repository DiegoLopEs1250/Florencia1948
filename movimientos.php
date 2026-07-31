<?php
require_once __DIR__ . '/config/db.php';
require_auth();

$page_title = 'Movimientos';

/*
|--------------------------------------------------------------------------
| Buscador AJAX de productos
|--------------------------------------------------------------------------
| Esto evita cargar 2000 productos en un <select>.
| Ahora el formulario busca productos conforme escribes.
*/
if (isset($_GET['ajax']) && $_GET['ajax'] === 'productos') {
    header('Content-Type: application/json; charset=utf-8');

    try {
        $q = trim($_GET['q'] ?? '');
        $q = substr($q, 0, 80);

        if ($q === '') {
            $stmt = $pdo->prepare("
                SELECT id, codigo, nombre, stock_actual, precio, costo
                FROM productos
                WHERE estado = 'ACTIVO'
                ORDER BY nombre ASC
                LIMIT 20
            ");
            $stmt->execute();
        } else {
            $like = '%' . $q . '%';
            $start = $q . '%';

            $stmt = $pdo->prepare("
                SELECT id, codigo, nombre, stock_actual, precio, costo
                FROM productos
                WHERE estado = 'ACTIVO'
                AND (
                    codigo LIKE ?
                    OR nombre LIKE ?
                )
                ORDER BY
                    CASE
                        WHEN codigo LIKE ? THEN 1
                        WHEN nombre LIKE ? THEN 2
                        ELSE 3
                    END,
                    nombre ASC
                LIMIT 25
            ");
            $stmt->execute([$like, $like, $start, $start]);
        }

        $productos_ajax = $stmt->fetchAll();

        echo json_encode([
            'ok' => true,
            'productos' => $productos_ajax
        ], JSON_UNESCAPED_UNICODE);
    } catch (Throwable $e) {
        http_response_code(500);

        echo json_encode([
            'ok' => false,
            'message' => 'No se pudieron buscar productos.'
        ], JSON_UNESCAPED_UNICODE);
    }

    exit;
}

/*
|--------------------------------------------------------------------------
| Guardar movimiento
|--------------------------------------------------------------------------
*/
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    try {
        $producto_id = (int)($_POST['producto_id'] ?? 0);
        $tipo = $_POST['tipo'] ?? '';
        $cantidad = (int)($_POST['cantidad'] ?? 0);
        $precio_unitario = (float)($_POST['precio_unitario'] ?? 0);
        $motivo = trim($_POST['motivo'] ?? '');

        if ($producto_id <= 0) {
            throw new Exception('Selecciona un producto válido.');
        }

        if (!in_array($tipo, ['ENTRADA', 'SALIDA'], true)) {
            throw new Exception('Selecciona un tipo de movimiento válido.');
        }

        if ($cantidad <= 0) {
            throw new Exception('La cantidad debe ser mayor a cero.');
        }

        if ($precio_unitario < 0) {
            throw new Exception('El precio unitario no puede ser negativo.');
        }

        $pdo->beginTransaction();

        $stmt = $pdo->prepare("
            SELECT *
            FROM productos
            WHERE id = ?
            AND estado = 'ACTIVO'
            FOR UPDATE
        ");
        $stmt->execute([$producto_id]);
        $producto = $stmt->fetch();

        if (!$producto) {
            throw new Exception('Producto no encontrado o inactivo.');
        }

        if ($tipo === 'SALIDA' && (int)$producto['stock_actual'] < $cantidad) {
            throw new Exception('No hay stock suficiente para registrar la salida.');
        }

        $nuevo_stock = $tipo === 'ENTRADA'
            ? (int)$producto['stock_actual'] + $cantidad
            : (int)$producto['stock_actual'] - $cantidad;

        $total = $cantidad * $precio_unitario;

        $stmt = $pdo->prepare("
            INSERT INTO movimientos
            (producto_id, usuario_id, tipo, cantidad, precio_unitario, total, motivo)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");

        $stmt->execute([
            $producto_id,
            current_user()['id'] ?? null,
            $tipo,
            $cantidad,
            $precio_unitario,
            $total,
            $motivo
        ]);

        $stmt = $pdo->prepare("
            UPDATE productos
            SET stock_actual = ?
            WHERE id = ?
        ");

        $stmt->execute([
            $nuevo_stock,
            $producto_id
        ]);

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

/*
|--------------------------------------------------------------------------
| Historial de movimientos
|--------------------------------------------------------------------------
*/
$movimientos = $pdo->query("
    SELECT 
        m.*,
        p.codigo,
        p.nombre AS producto,
        u.nombre AS usuario_nombre
    FROM movimientos m
    JOIN productos p ON p.id = m.producto_id
    LEFT JOIN usuarios u ON u.id = m.usuario_id
    ORDER BY m.id DESC
    LIMIT 100
")->fetchAll();

include __DIR__ . '/includes/header.php';
?>

<style>
    .product-search-box {
        position: relative;
    }

    .product-search-input {
        padding-right: 44px;
    }

    .product-search-icon {
        position: absolute;
        right: 14px;
        top: 50%;
        transform: translateY(-50%);
        pointer-events: none;
        font-size: 1.1rem;
        color: var(--primary-dark);
    }

    .product-results {
        position: absolute;
        left: 0;
        right: 0;
        top: calc(100% + 8px);
        z-index: 50;
        background: rgba(255, 253, 248, .98);
        border: 1px solid var(--line);
        border-radius: 22px;
        box-shadow: var(--shadow);
        overflow: hidden;
        display: none;
        max-height: 320px;
        overflow-y: auto;
    }

    .product-results.show {
        display: block;
    }

    .product-result-btn {
        width: 100%;
        border: 0;
        background: transparent;
        padding: 14px 16px;
        text-align: left;
        cursor: pointer;
        border-bottom: 1px solid rgba(174, 126, 158, .20);
        display: grid;
        gap: 4px;
        color: var(--text);
    }

    .product-result-btn:hover {
        background: rgba(252, 228, 243, .70);
    }

    .product-result-btn:last-child {
        border-bottom: 0;
    }

    .product-result-btn strong {
        font-size: .96rem;
        color: #2d2a2a;
    }

    .product-result-btn small {
        font-weight: 700;
        color: var(--muted);
    }

    .product-selected {
        margin-top: 10px;
        padding: 13px 14px;
        border-radius: 18px;
        background: rgba(252, 228, 243, .58);
        border: 1px solid rgba(213, 111, 191, .25);
        display: none;
        gap: 4px;
    }

    .product-selected.show {
        display: grid;
    }

    .product-selected strong {
        color: var(--primary-dark);
    }

    .product-empty,
    .product-loading {
        padding: 14px 16px;
        color: var(--muted);
        font-weight: 700;
    }

    @media (max-width: 820px) {
        .product-results {
            position: fixed;
            left: 14px;
            right: 14px;
            top: auto;
            bottom: 96px;
            max-height: 45vh;
            border-radius: 26px;
        }

        .product-result-btn {
            padding: 16px;
        }

        .product-result-btn strong {
            font-size: 1rem;
        }
    }
</style>

<div class="page-grid">
    <section class="card form-card">
        <div class="section-title">
            <h2>Registrar movimiento</h2>
        </div>

        <form method="post" id="movimientoForm">
            <?= csrf_field() ?>

            <label>Producto</label>

            <input type="hidden" name="producto_id" id="productoId">

            <div class="product-search-box">
                <input
                    type="text"
                    id="productoBuscador"
                    class="product-search-input"
                    placeholder="Busca por código o nombre..."
                    autocomplete="off"
                >
                <span class="product-search-icon">🔍</span>

                <div class="product-results" id="productoResultados"></div>
            </div>

            <div class="product-selected" id="productoSeleccionado"></div>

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

                            <td>
                                <span class="badge <?= $m['tipo'] === 'ENTRADA' ? 'in' : 'out' ?>">
                                    <?= e($m['tipo']) ?>
                                </span>
                            </td>

                            <td><?= (int)$m['cantidad'] ?></td>

                            <td><?= money_format_app($m['total']) ?></td>

                            <td><?= e($m['usuario_nombre'] ?: 'Sistema') ?></td>
                        </tr>
                    <?php endforeach; ?>

                    <?php if (!$movimientos): ?>
                        <tr>
                            <td colspan="6" class="empty">Aún no hay movimientos.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>

<script>
    const productoBuscador = document.getElementById('productoBuscador');
    const productoResultados = document.getElementById('productoResultados');
    const productoId = document.getElementById('productoId');
    const productoSeleccionado = document.getElementById('productoSeleccionado');
    const tipoMovimientoBuscador = document.getElementById('tipoMovimiento');
    const precioUnitarioBuscador = document.getElementById('precioUnitario');
    const movimientoForm = document.getElementById('movimientoForm');

    let productoTimer = null;
    let productoActual = null;

    function escapeHtml(text) {
        return String(text ?? '')
            .replaceAll('&', '&amp;')
            .replaceAll('<', '&lt;')
            .replaceAll('>', '&gt;')
            .replaceAll('"', '&quot;')
            .replaceAll("'", '&#039;');
    }

    function money(value) {
        const number = Number(value || 0);

        return number.toLocaleString('es-MX', {
            style: 'currency',
            currency: 'MXN'
        });
    }

    function mostrarResultados(html) {
        productoResultados.innerHTML = html;
        productoResultados.classList.add('show');
    }

    function ocultarResultados() {
        productoResultados.classList.remove('show');
    }

    function actualizarPrecioDesdeProducto() {
        if (!productoActual) {
            precioUnitarioBuscador.value = '0';
            return;
        }

        const tipo = tipoMovimientoBuscador.value;
        const precio = tipo === 'SALIDA'
            ? productoActual.precio
            : productoActual.costo;

        precioUnitarioBuscador.value = Number(precio || 0).toFixed(2);
    }

    function seleccionarProducto(producto) {
        productoActual = producto;
        productoId.value = producto.id;

        productoBuscador.value = `${producto.codigo} - ${producto.nombre}`;

        productoSeleccionado.innerHTML = `
            <strong>${escapeHtml(producto.codigo)} - ${escapeHtml(producto.nombre)}</strong>
            <small>
                Stock actual: ${escapeHtml(producto.stock_actual)}
                · Costo: ${money(producto.costo)}
                · Precio: ${money(producto.precio)}
            </small>
        `;

        productoSeleccionado.classList.add('show');

        actualizarPrecioDesdeProducto();
        ocultarResultados();
    }

    async function buscarProductos(q = '') {
        mostrarResultados('<div class="product-loading">Buscando productos...</div>');

        try {
            const url = `<?= app_url('movimientos.php') ?>?ajax=productos&q=${encodeURIComponent(q)}`;

            const response = await fetch(url, {
                method: 'GET',
                credentials: 'same-origin',
                headers: {
                    'Accept': 'application/json'
                }
            });

            const data = await response.json();

            if (!data.ok) {
                mostrarResultados('<div class="product-empty">No se pudieron cargar los productos.</div>');
                return;
            }

            if (!data.productos || data.productos.length === 0) {
                mostrarResultados('<div class="product-empty">No se encontraron productos.</div>');
                return;
            }

            const html = data.productos.map((producto) => {
                const json = escapeHtml(JSON.stringify(producto));

                return `
                    <button type="button" class="product-result-btn" data-producto="${json}">
                        <strong>${escapeHtml(producto.codigo)} - ${escapeHtml(producto.nombre)}</strong>
                        <small>
                            Stock: ${escapeHtml(producto.stock_actual)}
                            · Costo: ${money(producto.costo)}
                            · Precio: ${money(producto.precio)}
                        </small>
                    </button>
                `;
            }).join('');

            mostrarResultados(html);
        } catch (error) {
            mostrarResultados('<div class="product-empty">Error al buscar productos.</div>');
        }
    }

    productoBuscador.addEventListener('focus', () => {
        buscarProductos(productoBuscador.value.trim());
    });

    productoBuscador.addEventListener('input', () => {
        productoId.value = '';
        productoActual = null;
        productoSeleccionado.classList.remove('show');
        precioUnitarioBuscador.value = '0';

        clearTimeout(productoTimer);

        productoTimer = setTimeout(() => {
            buscarProductos(productoBuscador.value.trim());
        }, 250);
    });

    productoResultados.addEventListener('click', (event) => {
        const btn = event.target.closest('.product-result-btn');

        if (!btn) {
            return;
        }

        const producto = JSON.parse(btn.dataset.producto);
        seleccionarProducto(producto);
    });

    tipoMovimientoBuscador.addEventListener('change', actualizarPrecioDesdeProducto);

    document.addEventListener('click', (event) => {
        const clickDentro = productoBuscador.contains(event.target) || productoResultados.contains(event.target);

        if (!clickDentro) {
            ocultarResultados();
        }
    });

    movimientoForm.addEventListener('submit', (event) => {
        if (!productoId.value) {
            event.preventDefault();
            alert('Busca y selecciona un producto antes de guardar el movimiento.');
            productoBuscador.focus();
        }
    });
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>