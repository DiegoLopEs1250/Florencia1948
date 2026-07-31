        </section>
    </main>
</div>

<nav class="mobile-tabs">
    <a class="<?= active_class('dashboard.php') ?>" href="<?= app_url('dashboard.php') ?>">🏠<span>Inicio</span></a>
    <a class="<?= active_class('productos.php') ?>" href="<?= app_url('productos.php') ?>">📦<span>Productos</span></a>
    <a class="<?= active_class('movimientos.php') ?>" href="<?= app_url('movimientos.php') ?>">🔁<span>Stock</span></a>
    <a class="<?= active_class('reportes.php') ?>" href="<?= app_url('reportes.php') ?>">📊<span>Reportes</span></a>
</nav>

<script src="<?= app_url('assets/js/app.js?v=' . APP_VERSION) ?>"></script>
</body>
</html>
