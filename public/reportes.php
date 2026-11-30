<?php
require_once __DIR__ . '/../includes/auth.php';
requerir_login(['director']);
$titulo = 'Reportes y alertas'; $seccion = 'reportes'; $scripts = ['reportes.js'];
include __DIR__ . '/../includes/header.php';
?>
<div class="etiqueta">Estadísticas del pañol · Todo el historial</div>
<h1>Reportes y alertas</h1>
<p class="subtitulo">Compará retiros y devoluciones por herramienta y por tipo de persona. Los porcentajes se calculan sobre unidades, no sobre movimientos.</p>

<section class="panel alerta-pendientes" aria-labelledby="titulo-pendientes">
  <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
    <div>
      <h2 id="titulo-pendientes">Herramientas pendientes de devolución</h2>
      <p class="small text-muted mb-2">Alerta visual de préstamos que todavía tienen unidades sin devolver. No se aplica un límite de horas ni se envían mensajes automáticos.</p>
    </div>
    <a class="btn btn-claro btn-sm" href="devoluciones.php">Ver todos los pendientes</a>
  </div>
  <div id="alerta-resumen" class="mb-2" aria-live="polite">Cargando alertas...</div>
  <div class="table-responsive"><table class="tabla">
    <thead><tr><th>Préstamo / Retiro</th><th>Persona</th><th>Herramienta</th><th>Pendiente</th></tr></thead>
    <tbody id="alerta-tabla"><tr><td colspan="4" class="text-center text-muted py-3">Cargando...</td></tr></tbody>
  </table></div>
</section>

<div id="mensaje-reportes"></div>
<div class="row g-3">
  <div class="col-12"><section class="panel">
    <h2>Herramientas más solicitadas</h2>
    <p class="small text-muted">Unidades retiradas por alumnos y docentes a lo largo de todo el historial.</p>
    <div class="grafico"><canvas id="grafico-solicitadas" aria-label="Herramientas más solicitadas por alumnos y docentes" role="img"></canvas></div>
  </section></div>
  <div class="col-12"><section class="panel">
    <h2>Herramientas con mayor y menor devolución</h2>
    <p class="small text-muted">Porcentaje de unidades devueltas sobre unidades retiradas para cada herramienta.</p>
    <div class="grafico"><canvas id="grafico-devolucion-herramienta" aria-label="Porcentaje devuelto por herramienta" role="img"></canvas></div>
  </section></div>
  <div class="col-12"><section class="panel">
    <h2>Porcentaje de devolución por tipo de persona</h2>
    <p class="small text-muted">Comparación entre alumnos y docentes: unidades devueltas ÷ unidades retiradas.</p>
    <div class="grafico grafico-compacto"><canvas id="grafico-devolucion-persona" aria-label="Porcentaje de devolución por alumnos y docentes" role="img"></canvas></div>
  </section></div>
</div>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4"></script>
<?php include __DIR__ . '/../includes/footer.php'; ?>
