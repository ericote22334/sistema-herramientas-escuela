// Funciones compartidas por todas las pantallas
function esc(t) {
  return String(t ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
}

// Llama a la API y devuelve el JSON. Lanza Error con un mensaje legible si algo falla.
async function pedir(url, opciones) {
  let r;
  try {
    r = await fetch(url, opciones);
  } catch (e) {
    throw new Error('No hay conexión con el servidor.');
  }
  let datos;
  try {
    datos = await r.json();
  } catch (e) {
    throw new Error('El servidor devolvió una respuesta inesperada.');
  }
  if (!r.ok) throw new Error(datos.error || 'Error inesperado.');
  return datos;
}

function avisar(contenedor, texto, tipo = 'success') {
  contenedor.innerHTML = `<div class="alert alert-${tipo} py-2">${esc(texto)}</div>`;
  contenedor.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
}

function enviarFormulario(form, accion, url) {
  const datos = new FormData(form);
  datos.append('accion', accion);
  datos.append('csrf', window.APP.csrf);
  return pedir(url, { method: 'POST', body: datos });
}
