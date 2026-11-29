const form = document.getElementById('form');
const mensaje = document.getElementById('mensaje');
const sel = form.prestamo_id, cant = form.cantidad;

function actualizar() {
  const op = sel.options[sel.selectedIndex];
  const hay = op && op.value;
  const pend = hay ? parseInt(op.dataset.pendiente, 10) : null;
  const n = parseInt(cant.value, 10) || 0;
  const alumno = hay && op.dataset.tipo === 'alumno';
  document.getElementById('d-nombre').value = hay ? op.dataset.nombre : '';
  document.getElementById('d-apellido').value = hay ? op.dataset.apellido : '';
  document.getElementById('d-tipo').value = hay ? (alumno ? 'Alumno' : 'Docente') : '';
  document.getElementById('d-curso').value = alumno ? op.dataset.curso : '';
  document.getElementById('d-herramienta').value = hay ? `${op.dataset.codigo} · ${op.dataset.herramienta}` : '';
  document.getElementById('r-nombre').textContent = hay ? op.dataset.herramienta : '—';
  document.getElementById('r-detalle').textContent = hay ? `${op.dataset.nombre} ${op.dataset.apellido} · retiro ${op.dataset.retiro}` : '\u00a0';
  document.getElementById('r-antes').textContent = hay ? pend : '—';
  document.getElementById('r-cant').textContent = hay ? '+ ' + n : '—';
  document.getElementById('r-despues').textContent = hay ? pend - n : '—';
  document.getElementById('ayuda-pend').textContent = hay ? `Pendiente: ${pend} unidades` : 'Elegí un préstamo.';
  if (hay) { cant.max = pend; if (n > pend) cant.value = pend; }
}

sel.addEventListener('change', () => { if (sel.value) cant.value = sel.options[sel.selectedIndex].dataset.pendiente; actualizar(); });
cant.addEventListener('input', actualizar);

form.addEventListener('submit', async (ev) => {
  ev.preventDefault();
  const boton = document.getElementById('confirmar');
  boton.disabled = true;
  try {
    const r = await enviarFormulario(form, 'devolver', 'api/prestamos.php');
    window.location.href = 'devoluciones.php?ok=' + encodeURIComponent(r.id);
  } catch (e) {
    avisar(mensaje, e.message, 'danger');
    boton.disabled = false;
  }
});
if (sel.value) cant.value = sel.options[sel.selectedIndex].dataset.pendiente;
actualizar();
