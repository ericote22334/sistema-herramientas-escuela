const form = document.getElementById('form');
const mensaje = document.getElementById('mensaje');
let prestadas = 0;

function panel() {
  const total = parseInt(form.stock_total.value, 10) || 0;
  document.getElementById('stock-disp').textContent = Math.max(0, total - prestadas);
  if (window.APP.id) document.getElementById('stock-nota').textContent = `${total} totales · ${prestadas} en préstamo. El stock disponible se calcula automáticamente.`;
}

async function cargarDatos() {
  if (!window.APP.id) return panel();
  try {
    const { dato } = await pedir(`api/herramientas.php?accion=obtener&id=${window.APP.id}`);
    for (const k of ['nombre', 'codigo', 'categoria', 'ubicacion', 'stock_total', 'stock_minimo', 'descripcion']) form[k].value = dato[k] ?? '';
    prestadas = dato.prestadas;
    panel();
  } catch (e) { avisar(mensaje, e.message, 'danger'); }
}

form.stock_total.addEventListener('input', panel);
form.addEventListener('submit', async (ev) => {
  ev.preventDefault();
  try {
    await enviarFormulario(form, 'guardar', 'api/herramientas.php');
    window.location.href = 'inventario.php';
  } catch (e) { avisar(mensaje, e.message, 'danger'); }
});

const eliminar = document.getElementById('btn-eliminar');
if (eliminar) eliminar.addEventListener('click', async () => {
  if (!confirm('¿Eliminar esta herramienta? El historial de movimientos se conserva.')) return;
  const datos = new FormData();
  datos.append('accion', 'eliminar'); datos.append('id', window.APP.id); datos.append('csrf', window.APP.csrf);
  try {
    await pedir('api/herramientas.php', { method: 'POST', body: datos });
    window.location.href = 'inventario.php';
  } catch (e) { avisar(mensaje, e.message, 'danger'); }
});
cargarDatos();
