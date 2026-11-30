// Avisos de Telegram (solo director): lista, reintentos y mensaje de prueba
const tabla = document.getElementById('tabla');
const mensaje = document.getElementById('mensaje');
let pagina = 1;

async function cargar() {
  try {
    const r = await pedir('api/notificaciones.php?accion=listar&pagina=' + pagina);
    pagina = r.pagina;
    document.getElementById('c-enviadas').textContent = r.conteos.enviadas;
    document.getElementById('c-pendientes').textContent = r.conteos.pendientes;
    document.getElementById('c-fallidas').textContent = r.conteos.fallidas;
    document.getElementById('estado-telegram').innerHTML = r.configurado ? ''
      : '<div class="alert alert-warning py-2">Telegram todavía no está configurado: completá TELEGRAM_BOT_TOKEN y TELEGRAM_CHAT_ID en el archivo .env (ver README). Mientras tanto, los avisos quedan pendientes.</div>';

    tabla.innerHTML = r.datos.length ? r.datos.map((n) => `<tr>
        <td>${esc(n.fecha)}</td><td>${esc(n.tipo)}</td><td>${esc(n.prestamo)}</td><td>${esc(n.herramienta)}</td><td>${n.cantidad}</td>
        <td><span class="est ${esc(n.estado_clase)}">${esc(n.estado_texto)}</span></td><td>${n.intentos}</td>
        <td><small>${esc(n.detalle || '—')}</small></td>
        <td>${n.reintentable ? `<button class="btn btn-sm btn-claro" data-enviar="${n.id}">Enviar mensaje</button>` : '—'}</td></tr>`).join('')
      : '<tr><td colspan="9" class="text-center text-muted py-4">Todavía no se generó ningún aviso.</td></tr>';

    const primero = r.total ? (r.pagina - 1) * r.por + 1 : 0, ultimo = Math.min(r.pagina * r.por, r.total);
    document.getElementById('contador').textContent = `Mostrando ${primero}-${ultimo} de ${r.total} avisos`;
    let pag = `<button class="btn btn-sm btn-claro me-1" data-pag="${pagina - 1}" ${pagina <= 1 ? 'disabled' : ''}>Anterior</button>`;
    for (let i = 1; i <= r.paginas; i++) pag += `<button class="btn btn-sm ${i === pagina ? 'btn-verde' : 'btn-claro'} me-1" data-pag="${i}">${i}</button>`;
    pag += `<button class="btn btn-sm btn-claro" data-pag="${pagina + 1}" ${pagina >= r.paginas ? 'disabled' : ''}>Siguiente</button>`;
    document.getElementById('paginacion').innerHTML = pag;
  } catch (e) {
    tabla.innerHTML = `<tr><td colspan="9" class="text-center text-danger py-4">${esc(e.message)}</td></tr>`;
  }
}

function postear(datos) {
  const f = new FormData();
  for (const [k, v] of Object.entries(datos)) f.append(k, v);
  f.append('csrf', window.APP.csrf);
  return pedir('api/notificaciones.php', { method: 'POST', body: f });
}

// Ejecuta una acción deshabilitando el botón mientras espera (Telegram puede tardar unos segundos)
async function conBoton(boton, tarea) {
  const textoOriginal = boton.textContent;
  boton.disabled = true; boton.textContent = 'Enviando...';
  try { await tarea(); } catch (e) { avisar(mensaje, e.message, 'danger'); }
  boton.disabled = false; boton.textContent = textoOriginal;
  cargar();
}

tabla.addEventListener('click', (ev) => {
  const boton = ev.target.closest('[data-enviar]');
  if (!boton) return;
  const id = boton.dataset.enviar;
  conBoton(boton, async () => {
    const r = await postear({ accion: 'enviar', id });
    if (r.enviada) avisar(mensaje, 'El mensaje se envió correctamente.');
    else avisar(mensaje, 'No se pudo enviar: ' + (r.detalle || 'error desconocido'), 'danger');
  });
});
document.getElementById('enviar-todas').addEventListener('click', (ev) => {
  conBoton(ev.target, async () => {
    const r = await postear({ accion: 'enviar_todos' });
    if (r.error) avisar(mensaje, `Se enviaron ${r.enviadas}. Quedan ${r.restantes} sin enviar: ${r.error}`, 'warning');
    else avisar(mensaje, r.enviadas ? `Se enviaron ${r.enviadas} avisos.` : 'No había mensajes pendientes para enviar.');
  });
});
document.getElementById('probar').addEventListener('click', (ev) => {
  conBoton(ev.target, async () => {
    await postear({ accion: 'probar' });
    avisar(mensaje, 'Mensaje de prueba enviado. Revisá Telegram.');
  });
});
document.getElementById('paginacion').addEventListener('click', (ev) => {
  const n = parseInt(ev.target.dataset.pag, 10);
  if (n) { pagina = n; cargar(); }
});
cargar();
