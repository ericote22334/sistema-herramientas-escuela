const tabla = document.getElementById('tabla');
const nombreTurno = { 'mañana': 'Mañana', tarde: 'Tarde', vespertino: 'Vespertino' };
let esperando;

async function cargar() {
  const q = encodeURIComponent(document.getElementById('buscador').value.trim());
  const turno = encodeURIComponent(document.getElementById('turno').value);
  try {
    const { datos } = await pedir(`api/encargados.php?accion=listar&q=${q}&turno=${turno}`);
    if (!datos.length) {
      tabla.innerHTML = '<tr><td colspan="6" class="text-center text-muted py-4">No hay encargados para mostrar.</td></tr>';
    } else {
      tabla.innerHTML = datos.map((d) => `
        <tr><td>${esc(d.nombre)}</td><td>${esc(d.usuario)}</td><td>${esc(nombreTurno[d.turno] || '')}</td>
        <td>${esc(d.hora_ingreso)}–${esc(d.hora_salida)}</td>
        <td><span class="est ${d.activo == 1 ? 'est-verde' : 'est-rojo'}">${d.activo == 1 ? 'Activo' : 'Inactivo'}</span></td>
        <td><a href="encargado.php?id=${d.id}">Editar</a></td></tr>`).join('');
    }
    document.getElementById('contador').textContent = `${datos.length} encargados · Las contraseñas no se muestran por seguridad.`;
  } catch (e) {
    tabla.innerHTML = `<tr><td colspan="6" class="text-center text-danger py-4">${esc(e.message)}</td></tr>`;
  }
}

document.getElementById('buscador').addEventListener('input', () => { clearTimeout(esperando); esperando = setTimeout(cargar, 250); });
document.getElementById('turno').addEventListener('change', cargar);
cargar();
