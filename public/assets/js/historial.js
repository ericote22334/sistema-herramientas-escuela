// Historial de retiros / devoluciones: filtros, búsqueda y paginación por AJAX
const tab = window.APP.tab;
const form = document.getElementById('filtros');
const tabla = document.getElementById('tabla');
const mensaje = document.getElementById('mensaje');
let pagina = 1;

function fila(f) {
  const persona = `${esc(f.persona)}<br><small>${esc(f.detalle)}</small>`;
  const registro = `${esc(f.registro)}<br><small>${esc(f.fecha)}</small>`;
  const estado = `<span class="est ${esc(f.estado_clase)}">${esc(f.estado_texto)}</span>`;
  const ultima = tab === 'retiros' ? esc(f.encargado) : esc(f.prestamo);
  return `<tr><td>${registro}</td><td>${persona}</td><td>${esc(f.herramienta)}</td><td>${f.cantidad}</td><td>${ultima}</td><td>${estado}</td></tr>`;
}

function fechaLegible(iso) {
  const [a, m, d] = iso.split('-');
  return `${d}/${m}/${a}`;
}

async function cargar() {
  const desde = form.desde.value, hasta = form.hasta.value;
  if (desde && hasta && desde > hasta) {
    avisar(mensaje, 'La fecha "desde" no puede ser posterior a "hasta".', 'danger');
    return;
  }
  mensaje.innerHTML = '';
  const p = new URLSearchParams({ tipo: tab, pagina });
  for (const [clave, valor] of new FormData(form)) {
    if (String(valor).trim() !== '') p.set(clave, String(valor).trim());
  }
  try {
    const r = await pedir('api/historial.php?' + p);
    pagina = r.pagina;
    tabla.innerHTML = r.datos.length
      ? r.datos.map(fila).join('')
      : '<tr><td colspan="6" class="text-center text-muted py-4">No hay registros que coincidan con los filtros.</td></tr>';

    let periodo = '';
    if (desde && hasta) periodo = ` · ${fechaLegible(desde)} al ${fechaLegible(hasta)}`;
    else if (desde) periodo = ` · desde ${fechaLegible(desde)}`;
    else if (hasta) periodo = ` · hasta ${fechaLegible(hasta)}`;
    document.getElementById('resultados').textContent = `${r.total} ${r.total === 1 ? 'resultado' : 'resultados'}${periodo}`;

    const primero = r.total ? (r.pagina - 1) * r.por + 1 : 0, ultimo = Math.min(r.pagina * r.por, r.total);
    document.getElementById('contador').textContent = `Mostrando ${primero}-${ultimo} de ${r.total} registros · Horario local`;
    let pag = `<button class="btn btn-sm btn-claro me-1" data-pag="${pagina - 1}" ${pagina <= 1 ? 'disabled' : ''}>Anterior</button>`;
    for (let i = 1; i <= r.paginas; i++) pag += `<button class="btn btn-sm ${i === pagina ? 'btn-verde' : 'btn-claro'} me-1" data-pag="${i}">${i}</button>`;
    pag += `<button class="btn btn-sm btn-claro" data-pag="${pagina + 1}" ${pagina >= r.paginas ? 'disabled' : ''}>Siguiente</button>`;
    document.getElementById('paginacion').innerHTML = pag;
  } catch (e) {
    tabla.innerHTML = `<tr><td colspan="6" class="text-center text-danger py-4">${esc(e.message)}</td></tr>`;
    document.getElementById('resultados').textContent = '';
    document.getElementById('contador').textContent = '';
    document.getElementById('paginacion').innerHTML = '';
  }
}

form.addEventListener('submit', (ev) => { ev.preventDefault(); pagina = 1; cargar(); });
document.getElementById('limpiar').addEventListener('click', () => {
  form.reset();
  form.desde.value = ''; form.hasta.value = ''; // "Limpiar" quita todos los filtros, también las fechas
  pagina = 1;
  cargar();
});
document.getElementById('paginacion').addEventListener('click', (ev) => {
  const n = parseInt(ev.target.dataset.pag, 10);
  if (n) { pagina = n; cargar(); }
});
cargar();
