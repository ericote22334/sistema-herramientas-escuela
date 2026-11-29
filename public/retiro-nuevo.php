<?php
require_once __DIR__ . '/../includes/auth.php';
requerir_login();
$titulo = 'Registrar retiro'; $seccion = 'retiros'; $scripts = ['retiro.js'];
$herramientas = db()->query('SELECT id, codigo, nombre, categoria, stock_disponible FROM herramientas WHERE activa = 1 ORDER BY codigo')->fetchAll();
$u = usuario_actual();
include __DIR__ . '/../includes/header.php';
?>
<a href="retiros.php" class="small text-decoration-none">← Volver a retiros</a>
<h1 class="mt-2">Registrar retiro</h1>
<p class="subtitulo">Completá los datos de la persona y la herramienta que retira.</p>
<div class="row g-3">
  <div class="col-lg-8">
    <form id="form" class="panel" novalidate>
      <div id="mensaje"></div>
      <h2>01 Persona que retira</h2>
      <div class="row g-3 mb-3">
        <div class="col-md-6"><label class="form-label" for="nombre">Nombre *</label><input class="form-control" id="nombre" name="nombre" maxlength="60" placeholder="Juan" required></div>
        <div class="col-md-6"><label class="form-label" for="apellido">Apellido *</label><input class="form-control" id="apellido" name="apellido" maxlength="60" placeholder="Pérez" required></div>
        <div class="col-md-6"><label class="form-label" for="tipo">Tipo de persona *</label><select class="form-select" id="tipo" name="tipo_persona" required><option value="alumno">Alumno</option><option value="profesor">Docente</option></select></div>
        <div class="col-md-6"><label class="form-label" for="curso">Curso *</label><input class="form-control" id="curso" name="curso" maxlength="10" placeholder="3º 1ª"><div class="form-text">Obligatorio solo para alumnos.</div></div>
      </div>
      <h2>02 Herramienta y cantidad</h2>
      <div class="row g-3 mb-3">
        <div class="col-md-6"><label class="form-label" for="herramienta">Herramienta *</label>
          <select class="form-select" id="herramienta" name="herramienta_id" required><option value="">Seleccionar herramienta</option>
          <?php foreach ($herramientas as $h): ?><option value="<?= (int)$h['id'] ?>" data-disp="<?= (int)$h['stock_disponible'] ?>" data-codigo="<?= e($h['codigo']) ?>" data-cat="<?= e($h['categoria']) ?>" data-nombre="<?= e($h['nombre']) ?>"><?= e($h['codigo'] . ' · ' . $h['nombre']) ?></option><?php endforeach; ?>
          </select></div>
        <div class="col-md-6"><label class="form-label" for="cantidad">Cantidad *</label><input class="form-control" type="number" id="cantidad" name="cantidad" min="1" value="1" required><div class="form-text" id="ayuda-disp">Elegí una herramienta.</div></div>
      </div>
      <h2>03 Fecha y hora</h2>
      <div class="row g-3 mb-3">
        <div class="col-md-6"><label class="form-label" for="fecha">Fecha *</label><input class="form-control" type="date" id="fecha" name="fecha" value="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d') ?>" required></div>
        <div class="col-md-6"><label class="form-label" for="hora">Hora *</label><input class="form-control" type="time" id="hora" name="hora" value="<?= date('H:i') ?>" required></div>
      </div>
      <div class="d-flex justify-content-end gap-2"><a class="btn btn-claro" href="retiros.php">Cancelar</a><button class="btn btn-verde" id="confirmar">Confirmar retiro</button></div>
    </form>
  </div>
  <div class="col-lg-4"><div class="panel resumen-mov"><h2>Resumen del movimiento</h2>
    <div class="fw-semibold" id="r-nombre">—</div><div class="small text-muted mb-3" id="r-detalle">&nbsp;</div>
    <div class="linea"><span>Stock antes</span><span class="grande" id="r-antes">—</span></div>
    <div class="linea"><span>Se retiran</span><span class="grande" id="r-cant">—</span></div>
    <div class="linea"><span>Stock después</span><span class="grande" id="r-despues">—</span></div>
    <div class="aviso mt-3"><strong>El stock disminuye al confirmar</strong><br>No se puede retirar una cantidad mayor al stock disponible.</div>
    <p class="small text-muted mt-3 mb-0">Responsable: <?= e($u['nombre']) ?><?= !empty($u['turno']) ? '<br>Turno ' . e($u['turno']) : '' ?></p></div></div>
</div>
<script>window.APP = { csrf: <?= json_encode(token_csrf()) ?> };</script>
<?php include __DIR__ . '/../includes/footer.php'; ?>
