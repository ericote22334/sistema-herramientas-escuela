const tabla = document.getElementById('tabla');
let filtro = 'todas', pagina = 1, esperando;

function estado(h) {
  if (h.stock_disponible === 0) return ['est-rojo', 'Sin stock'];
  if (h.stock_disponible <= h.stock_minimo) return ['est-amarillo', 'Stock bajo'];
  return ['est-verde', 'Disponible'];
}

async function cargar() {
  const p = new URLSearchParams({
    accion: 'listar', q: document.getElementById('buscador').value.trim(),
    categoria: document.getElementById('categoria').value, filtro, pagina,
  });
  try {
    const r = await pedir('api/herramientas.php?' + p);
    pagina = r.pagina;
    document.getElementById('pestanas').innerHTML = [['todas', 'Todas', r.conteos.todas], ['disponibles', 'Disponibles', r.conteos.disponibles], ['bajo', 'Stock bajo', r.conteos.bajo]]
      .map(([k, t, n]) => `<a href="#" data-filtro="${k}" class="${filtro === k ? 'activa' : ''}">${t} · ${n}</a>`).join('');
    tabla.innerHTML = r.datos.length ? r.datos.map((h) => {
      const [clase, texto] = estado(h);
      return `<tr><td>${esc(h.nombre)}<br><small>${esc(h.codigo)}</small></td><td>${esc(h.categoria)}</td>
        <td>${h.stock_total}</td><td>${h.prestadas}</td><td>${h.stock_disponible}</td>
        <td><span class="est ${clase}">${texto}</span></td><td><a href="herramienta.php?id=${h.id}">Editar</a></td></tr>`;
    }).join('') : '<tr><td colspan="7" class="text-center text-muted py-4">No hay herramientas para mostrar.</td></tr>';
    const desde = r.total ? (r.pagina - 1) * r.por + 1 : 0, hasta = Math.min(r.pagina * r.por, r.total);
    document.getElementById('contador').textContent = `Mostrando ${desde}-${hasta} de ${r.total} herramientas`;
    let pag = `<button class="btn btn-sm btn-claro me-1" data-pag="${pagina - 1}" ${pagina <= 1 ? 'disabled' : ''}>Anterior</button>`;
    for (let i = 1; i <= r.paginas; i++) pag += `<button class="btn btn-sm ${i === pagina ? 'btn-verde' : 'btn-claro'} me-1" data-pag="${i}">${i}</button>`;
    pag += `<button class="btn btn-sm btn-claro" data-pag="${pagina + 1}" ${pagina >= r.paginas ? 'disabled' : ''}>Siguiente</button>`;
    document.getElementById('paginacion').innerHTML = pag;
  } catch (e) {
    tabla.innerHTML = `<tr><td colspan="7" class="text-center text-danger py-4">${esc(e.message)}</td></tr>`;
  }
}

document.getElementById('pestanas').addEventListener('click', (ev) => {
  if (ev.target.dataset.filtro) { ev.preventDefault(); filtro = ev.target.dataset.filtro; pagina = 1; cargar(); }
});
document.getElementById('paginacion').addEventListener('click', (ev) => {
  if (ev.target.dataset.pag) { pagina = parseInt(ev.target.dataset.pag, 10); cargar(); }
});
document.getElementById('buscador').addEventListener('input', () => { clearTimeout(esperando); esperando = setTimeout(() => { pagina = 1; cargar(); }, 250); });
document.getElementById('categoria').addEventListener('change', () => { pagina = 1; cargar(); });
cargar();
