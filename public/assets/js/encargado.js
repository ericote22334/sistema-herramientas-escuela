const form = document.getElementById('form');
const mensaje = document.getElementById('mensaje');

async function cargarDatos() {
  if (!window.APP.id) return;
  try {
    const { dato } = await pedir(`api/encargados.php?accion=obtener&id=${window.APP.id}`);
    form.nombre.value = dato.nombre; form.usuario.value = dato.usuario; form.turno.value = dato.turno;
    form.hora_ingreso.value = dato.hora_ingreso; form.hora_salida.value = dato.hora_salida;
    document.getElementById('activo').checked = dato.activo == 1;
    document.getElementById('activo-valor').value = dato.activo == 1 ? '1' : '0';
  } catch (e) { avisar(mensaje, e.message, 'danger'); }
}

const activo = document.getElementById('activo');
if (activo) activo.addEventListener('change', () => { document.getElementById('activo-valor').value = activo.checked ? '1' : '0'; });

form.addEventListener('submit', async (ev) => {
  ev.preventDefault();
  try {
    await enviarFormulario(form, 'guardar', 'api/encargados.php');
    window.location.href = 'encargados.php';
  } catch (e) { avisar(mensaje, e.message, 'danger'); }
});
cargarDatos();
