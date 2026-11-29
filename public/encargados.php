<?php
require_once __DIR__ . '/../includes/auth.php';
requerir_login(['director']);
$titulo = 'Encargados'; $seccion = 'encargados'; $scripts = ['encargados.js'];

$r = db()->query("SELECT COUNT(*) AS activos, COUNT(DISTINCT turno) AS turnos, TIME_FORMAT(MIN(hora_ingreso), '%H:%i') AS desde, TIME_FORMAT(MAX(hora_salida), '%H:%i') AS hasta FROM usuarios WHERE rol = 'encargado' AND activo = 1")->fetch();
include __DIR__ . '/../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
  <div><div class="etiqueta">Administración · Solo director</div><h1>Encargados de herramientas</h1>
  <p class="subtitulo">Administrá las cuentas y los horarios del equipo del almacén.</p></div>
  <a class="btn btn-verde" href="encargado.php">+ Agregar encargado</a>
</div>

<div class="row g-3 mb-3">
  <div class="col-md-4"><div class="dato"><div class="rotulo">Encargados activos</div><div class="valor"><?= (int)$r['activos'] ?></div></div></div>
  <div class="col-md-4"><div class="dato"><div class="rotulo">Turnos cubiertos</div><div class="valor"><?= (int)$r['turnos'] ?></div></div></div>
  <div class="col-md-4"><div class="dato"><div class="rotulo">Horario del almacén</div><div class="valor"><?= $r['desde'] ? e($r['desde'] . '–' . $r['hasta']) : '—' ?></div></div></div>
</div>

<div class="panel">
  <div class="row g-3 mb-3">
    <div class="col-md-8"><label class="form-label" for="buscador">Buscar encargado</label><input type="search" id="buscador" class="form-control" placeholder="Buscar por nombre o usuario..."></div>
    <div class="col-md-4"><label class="form-label" for="turno">Turno</label>
      <select id="turno" class="form-select"><option value="">Todos los turnos</option><option value="mañana">Mañana</option><option value="tarde">Tarde</option><option value="vespertino">Vespertino</option></select></div>
  </div>
  <div id="mensaje"></div>
  <div class="table-responsive"><table class="tabla">
    <thead><tr><th>Nombre</th><th>Usuario</th><th>Turno</th><th>Horario</th><th>Estado</th><th>Acción</th></tr></thead>
    <tbody id="tabla"><tr><td colspan="6" class="text-center text-muted py-4">Cargando...</td></tr></tbody>
  </table></div>
  <div class="form-text mt-2" id="contador"></div>
</div>
<div class="panel"><h2>Cuentas con el acceso adecuado</h2><p class="mb-0 text-muted small">El director administra a los encargados. Cada encargado puede gestionar herramientas, retiros y devoluciones durante su turno.</p></div>
<script>window.APP = { csrf: <?= json_encode(token_csrf()) ?> };</script>
<?php include __DIR__ . '/../includes/footer.php'; ?>
