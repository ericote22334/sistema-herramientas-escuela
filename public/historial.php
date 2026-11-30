<?php
require_once __DIR__ . '/../includes/auth.php';
requerir_login();

// Pestañas: Retiros y Devoluciones (según el diseño) + Avisos de Telegram (solo director)
$tab = $_GET['tab'] ?? 'retiros';
if (!in_array($tab, ['retiros', 'devoluciones', 'avisos'], true)) $tab = 'retiros';
if ($tab === 'avisos' && !es_director()) $tab = 'retiros';

$titulos = ['retiros' => 'Historial de retiros', 'devoluciones' => 'Historial de devoluciones', 'avisos' => 'Avisos de Telegram'];
$titulo = $titulos[$tab]; $seccion = 'historial';
$scripts = [$tab === 'avisos' ? 'avisos.js' : 'historial.js'];

$desdeDefecto = date('Y-m-01'); // por defecto: desde el 1.º del mes hasta hoy (como en el diseño)
$hastaDefecto = date('Y-m-d');
include __DIR__ . '/../includes/header.php';
?>
<div class="etiqueta">Trazabilidad del taller</div><h1><?= e($titulo) ?></h1>
<p class="subtitulo"><?= $tab === 'avisos' ? 'Consultá el estado y enviá los avisos por Telegram desde esta pantalla.' : 'Buscá movimientos por persona, herramienta o fecha.' ?></p>

<div class="pestanas mb-3">
  <a href="historial.php?tab=retiros" class="<?= $tab === 'retiros' ? 'activa' : '' ?>">Retiros</a>
  <a href="historial.php?tab=devoluciones" class="<?= $tab === 'devoluciones' ? 'activa' : '' ?>">Devoluciones</a>
  <?php if (es_director()): ?><a href="historial.php?tab=avisos" class="<?= $tab === 'avisos' ? 'activa' : '' ?>">Avisos de Telegram</a><?php endif; ?>
</div>

<?php if ($tab === 'avisos'): ?>
<div id="estado-telegram"></div>
<div class="row g-3 mb-3">
  <div class="col-md-4"><div class="dato"><div class="rotulo">Enviados</div><div class="valor" id="c-enviadas">–</div></div></div>
  <div class="col-md-4"><div class="dato"><div class="rotulo">Pendientes</div><div class="valor alerta" id="c-pendientes">–</div></div></div>
  <div class="col-md-4"><div class="dato"><div class="rotulo">Fallidos</div><div class="valor alerta" id="c-fallidas">–</div></div></div>
</div>
<div class="panel">
  <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
    <h2 class="mb-0">Avisos registrados</h2>
    <div class="d-flex gap-2">
      <button type="button" id="probar" class="btn btn-claro btn-sm">Enviar mensaje de prueba</button>
      <button type="button" id="enviar-todas" class="btn btn-verde btn-sm">Enviar mensajes pendientes y fallidos</button>
    </div>
  </div>
  <div id="mensaje"></div>
  <div class="table-responsive"><table class="tabla">
    <thead><tr><th>Fecha</th><th>Tipo</th><th>Préstamo</th><th>Herramienta</th><th>Cantidad de herramientas</th><th>Estado</th><th>Intentos</th><th>Detalle</th><th>Acción</th></tr></thead>
    <tbody id="tabla"><tr><td colspan="9" class="text-center text-muted py-4">Cargando...</td></tr></tbody>
  </table></div>
  <div class="d-flex justify-content-between align-items-center mt-3 flex-wrap gap-2">
    <span class="form-text" id="contador"></span><div id="paginacion"></div>
  </div>
</div>
<div class="pie-nota">Los avisos quedan pendientes hasta que el director elija enviarlos desde esta pantalla.</div>

<?php else: ?>
<form id="filtros" class="panel" novalidate>
  <div class="row g-3">
    <div class="col-md-6"><label class="form-label" for="q">Persona o herramienta</label>
      <input type="search" id="q" name="q" class="form-control" maxlength="60" placeholder="Buscar nombre, código o préstamo..."></div>
    <div class="col-md-3"><label class="form-label" for="desde">Desde</label><input type="date" id="desde" name="desde" class="form-control" value="<?= $desdeDefecto ?>"></div>
    <div class="col-md-3"><label class="form-label" for="hasta">Hasta</label><input type="date" id="hasta" name="hasta" class="form-control" value="<?= $hastaDefecto ?>"></div>
    <div class="col-md-4"><label class="form-label" for="persona">Tipo de persona</label>
      <select id="persona" name="persona" class="form-select"><option value="">Todos</option><option value="alumno">Alumno</option><option value="profesor">Docente</option></select></div>
    <div class="col-md-4">
      <?php if ($tab === 'retiros'): ?>
      <label class="form-label" for="estado">Estado</label>
      <select id="estado" name="estado" class="form-select"><option value="">Todos</option><option value="pendiente">Pendiente</option><option value="parcial">Parcial</option><option value="devuelto">Devuelto</option></select>
      <?php else: ?>
      <label class="form-label" for="estado">Tipo de devolución</label>
      <select id="estado" name="estado" class="form-select"><option value="">Todos</option><option value="completa">Completa</option><option value="parcial">Parcial</option></select>
      <?php endif; ?>
    </div>
    <div class="col-md-4 d-flex align-items-end gap-2">
      <button type="submit" class="btn btn-verde">Aplicar filtros</button>
      <button type="button" id="limpiar" class="btn btn-claro">Limpiar</button>
    </div>
  </div>
</form>

<div class="panel">
  <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
    <h2 class="mb-0"><?= $tab === 'retiros' ? 'Retiros registrados' : 'Devoluciones registradas' ?></h2>
    <span class="form-text" id="resultados"></span>
  </div>
  <div id="mensaje"></div>
  <div class="table-responsive"><table class="tabla">
    <?php if ($tab === 'retiros'): ?>
    <thead><tr><th>Registro / Fecha</th><th>Persona</th><th>Herramienta</th><th>Cant.</th><th>Encargado</th><th>Estado</th></tr></thead>
    <?php else: ?>
    <thead><tr><th>Registro / Fecha</th><th>Persona</th><th>Herramienta</th><th>Cant.</th><th>Préstamo</th><th>Estado</th></tr></thead>
    <?php endif; ?>
    <tbody id="tabla"><tr><td colspan="6" class="text-center text-muted py-4">Cargando...</td></tr></tbody>
  </table></div>
  <div class="d-flex justify-content-between align-items-center mt-3 flex-wrap gap-2">
    <span class="form-text" id="contador"></span><div id="paginacion"></div>
  </div>
</div>
<?php endif; ?>
<script>window.APP = { csrf: <?= json_encode(token_csrf()) ?>, tab: <?= json_encode($tab) ?> };</script>
<?php include __DIR__ . '/../includes/footer.php'; ?>
