const mensajeReportes = document.getElementById('mensaje-reportes');
const alertaResumen = document.getElementById('alerta-resumen');
const alertaTabla = document.getElementById('alerta-tabla');

function mostrarPendientes(datos) {
  const { prestamos, unidades, datos: filas } = datos;
  if (!prestamos) {
    alertaResumen.innerHTML = '<span class="est est-verde">Sin préstamos pendientes</span>';
    alertaTabla.innerHTML = '<tr><td colspan="4" class="text-center text-muted py-3">No hay herramientas pendientes de devolución.</td></tr>';
    return;
  }
  alertaResumen.innerHTML = `<span class="est est-rojo">${prestamos} ${prestamos === 1 ? 'préstamo' : 'préstamos'} · ${unidades} ${unidades === 1 ? 'unidad pendiente' : 'unidades pendientes'}</span>`;
  alertaTabla.innerHTML = filas.map((fila) => `<tr>
    <td>${esc(fila.prestamo)}<br><small>${esc(fila.fecha)}</small></td>
    <td>${esc(fila.persona)}<br><small>${esc(fila.tipo_persona)}</small></td>
    <td>${esc(fila.herramienta)}<br><small>${esc(fila.codigo)}</small></td>
    <td>${fila.pendiente}</td>
  </tr>`).join('');
  if (!filas.length) alertaTabla.innerHTML = '<tr><td colspan="4" class="text-center text-muted py-3">No hay préstamos pendientes.</td></tr>';
}

function crearGrafico(elemento, opciones) {
  if (!elemento) return;
  new Chart(elemento, opciones);
}

function mostrarGraficos(datos) {
  const porAlumno = datos.solicitadas.alumno;
  const porDocente = datos.solicitadas.profesor;
  const nombres = [...new Set([
    ...porAlumno.slice(0, 5).map((fila) => fila.herramienta),
    ...porDocente.slice(0, 5).map((fila) => fila.herramienta),
  ])];
  const unidades = (filas, nombre) => filas.find((fila) => fila.herramienta === nombre)?.unidades ?? 0;

  if (nombres.length) crearGrafico(document.getElementById('grafico-solicitadas'), {
    type: 'bar',
    data: {
      labels: nombres,
      datasets: [
        { label: 'Alumnos', data: nombres.map((nombre) => unidades(porAlumno, nombre)), backgroundColor: '#4387c7' },
        { label: 'Docentes', data: nombres.map((nombre) => unidades(porDocente, nombre)), backgroundColor: '#226b4d' },
      ],
    },
    options: { indexAxis: 'y', responsive: true, maintainAspectRatio: false, scales: { x: { beginAtZero: true, ticks: { precision: 0 } } } },
  });

  const todas = datos.devoluciones_herramienta;
  const primeras = todas.slice(0, 5);
  const ultimas = [...todas].sort((a, b) => (a.porcentaje - b.porcentaje) || a.herramienta.localeCompare(b.herramienta)).slice(0, 5);
  const seleccionadas = [...new Map([...primeras, ...ultimas].map((fila) => [fila.herramienta, fila])).values()]
    .sort((a, b) => (a.porcentaje - b.porcentaje) || a.herramienta.localeCompare(b.herramienta));
  if (todas.length) crearGrafico(document.getElementById('grafico-devolucion-herramienta'), {
    type: 'bar',
    data: {
      labels: seleccionadas.map((fila) => fila.herramienta),
      datasets: [{
        label: '% de unidades devueltas',
        data: seleccionadas.map((fila) => fila.porcentaje),
        backgroundColor: seleccionadas.map((fila) => ultimas.includes(fila) ? '#c85c50' : '#438767'),
      }],
    },
    options: {
      indexAxis: 'y', responsive: true, maintainAspectRatio: false,
      scales: { x: { beginAtZero: true, max: 100, ticks: { callback: (valor) => `${valor}%` } } },
      plugins: { tooltip: { callbacks: { afterLabel: (context) => {
        const fila = seleccionadas[context.dataIndex];
        return `${fila.devueltas} devueltas de ${fila.retiradas} retiradas`;
      } } } },
    },
  });

  const tipos = [
    ['alumno', 'Alumnos'],
    ['profesor', 'Docentes'],
  ];
  const totalRetiradas = tipos.reduce((total, [tipo]) => total + datos.devoluciones_persona[tipo].retiradas, 0);
  if (totalRetiradas) crearGrafico(document.getElementById('grafico-devolucion-persona'), {
    type: 'bar',
    data: {
      labels: tipos.map(([, etiqueta]) => etiqueta),
      datasets: [{
        label: '% de unidades devueltas',
        data: tipos.map(([tipo]) => datos.devoluciones_persona[tipo].porcentaje),
        backgroundColor: ['#4387c7', '#226b4d'],
      }],
    },
    options: {
      responsive: true, maintainAspectRatio: false,
      scales: { y: { beginAtZero: true, max: 100, ticks: { callback: (valor) => `${valor}%` } } },
      plugins: { tooltip: { callbacks: { afterLabel: (context) => {
        const tipo = tipos[context.dataIndex][0];
        const fila = datos.devoluciones_persona[tipo];
        return `${fila.devueltas} devueltas de ${fila.retiradas} retiradas`;
      } } } },
    },
  });

  if (!nombres.length) {
    document.getElementById('grafico-solicitadas').parentElement.innerHTML = '<p class="text-muted mb-0">Todavía no hay retiros registrados.</p>';
  }
  if (!todas.length) {
    document.getElementById('grafico-devolucion-herramienta').parentElement.innerHTML = '<p class="text-muted mb-0">Todavía no hay herramientas retiradas.</p>';
  }
  if (!totalRetiradas) {
    document.getElementById('grafico-devolucion-persona').parentElement.innerHTML = '<p class="text-muted mb-0">Todavía no hay retiros registrados.</p>';
  }
}

async function cargarReportes() {
  try {
    const datos = await pedir('api/reportes.php');
    mostrarPendientes(datos.pendientes);
    if (typeof Chart === 'undefined') {
      mensajeReportes.innerHTML = '<div class="alert alert-warning py-2">No se cargó Chart.js. Revisá la conexión a internet y recargá para ver los gráficos.</div>';
      return;
    }
    mostrarGraficos(datos);
  } catch (error) {
    alertaResumen.textContent = 'No se pudieron cargar las alertas.';
    alertaTabla.innerHTML = `<tr><td colspan="4" class="text-center text-danger py-3">${esc(error.message)}</td></tr>`;
    mensajeReportes.innerHTML = `<div class="alert alert-danger py-2">${esc(error.message)}</div>`;
  }
}

cargarReportes();
