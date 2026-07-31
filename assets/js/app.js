function togglePassword(id) {
    const input = document.getElementById(id);
    if (!input) return;
    input.type = input.type === 'password' ? 'text' : 'password';
}

function confirmDelete() {
    return confirm('¿Seguro que deseas eliminar este registro?');
}

const menuBtn = document.getElementById('menuBtn');
const sidebar = document.getElementById('sidebar');

if (menuBtn && sidebar) {
    menuBtn.addEventListener('click', () => {
        sidebar.classList.toggle('open');
    });

    document.addEventListener('click', (event) => {
        const isInside = sidebar.contains(event.target) || menuBtn.contains(event.target);
        if (!isInside && sidebar.classList.contains('open')) {
            sidebar.classList.remove('open');
        }
    });
}

const productoSelect = document.getElementById('productoSelect');
const tipoMovimiento = document.getElementById('tipoMovimiento');
const precioUnitario = document.getElementById('precioUnitario');

function actualizarPrecioMovimiento() {
    if (!productoSelect || !tipoMovimiento || !precioUnitario) return;
    const option = productoSelect.options[productoSelect.selectedIndex];
    if (!option) return;
    const precio = tipoMovimiento.value === 'SALIDA' ? option.dataset.precio : option.dataset.costo;
    precioUnitario.value = precio || 0;
}

if (productoSelect && tipoMovimiento && precioUnitario) {
    productoSelect.addEventListener('change', actualizarPrecioMovimiento);
    tipoMovimiento.addEventListener('change', actualizarPrecioMovimiento);
}

if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('service-worker.js').catch(() => {});
    });
}
