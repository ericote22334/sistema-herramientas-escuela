const form = document.getElementById('form');
const mensaje = document.getElementById('mensaje');
const sel = form.herramienta, cant = form.cantidad, tipo = form.tipo_persona, curso = form.curso;

function actualizar() {
  const op = sel.options[sel.selectedIndex];
  const disp = op && op.value ? parseInt(op.dataset.disp, 10) : null;
  const n = parseInt(cant.value, 10) || 0;
  document.getElementById('r-nombre').textContent = disp === null ? '—' : op.dataset.nombre;
  document.getElementById('r-detalle').innerHTML = disp === null ? '&nbsp;' : esc(op.dataset.codigo + ' · ' + op.dataset.cat);
  document.getElementById('r-antes').textContent = disp === null ? '—' : disp;
  document.getElementById('r-cant').textContent = disp === null ? '—' : '− ' + n;
  document.getElementById('r-despues').textContent = disp === null ? '—' : disp - n;
  document.getElementById('ayuda-disp').textContent = disp === null ? 'Elegí una herramienta.' : `Disponible: ${disp} unidades`;
  if (disp !== null) cant.max = disp;
}

function actualizarCurso() {
  const esAlumno = tipo.value === 'alumno';
  curso.disabled = !esAlumno;
  curso.required = esAlumno;
  if (!esAlumno) curso.value = '';
}

sel.addEventListener('change', actualizar);
cant.addEventListener('input', actualizar);
tipo.addEventListener('change', actualizarCurso);

form.addEventListener('submit', async (ev) => {
  ev.preventDefault();
  const boton = document.getElementById('confirmar');
  boton.disabled = true; // evita registrar dos veces si se hace doble clic
  try {
    const r = await enviarFormulario(form, 'retirar', 'api/prestamos.php');
    window.location.href = 'retiros.php?ok=' + encodeURIComponent(r.id);
  } catch (e) {
    avisar(mensaje, e.message, 'danger');
    boton.disabled = false;
  }
});
actualizarCurso(); actualizar();
