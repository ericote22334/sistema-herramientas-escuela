<?php
require_once __DIR__ . '/../includes/auth.php';
requerir_login();
$titulo = 'Registrar devolución'; $seccion = 'devoluciones'; $scripts = ['devolucion.js'];
$prestamos = db()->query('SELECT * FROM (' . SQL_PRESTAMOS . ') t WHERE pendiente > 0 ORDER BY fecha_retiro DESC')->fetchAll();
$elegido = (int)($_GET['prestamo'] ?? 0);
$u = usuario_actual();
include __DIR__ . '/../includes/header.php';
?>
<a href="devoluciones.php" class="small text-decoration-none">← Volver a devoluciones</a>
<h1 class="mt-2">Registrar devolución</h1>
<p class="subtitulo">Vinculá la devolución a un préstamo para mantener la trazabilidad.</p>
<div class="row g-3">
  <div class="col-lg-8">
    <form id="form" class="panel" novalidate>
      <div id="mensaje"></div>
      <div class="mb-3"><label class="form-label" for="prestamo">Buscar préstamo activo *</label>
        <select class="form-select" id="prestamo" name="prestamo_id" required><option value="">Seleccionar préstamo</option>
        <?php foreach ($prestamos as $p): ?><option value="<?= (int)$p['id'] ?>" <?= $elegido === (int)$p['id'] ? 'selected' : '' ?>
          data-nombre="<?= e($p['nombre']) ?>" data-apellido="<?= e($p['apellido']) ?>" data-tipo="<?= e($p['tipo_persona']) ?>" data-curso="<?= e($p['curso']) ?>"
          data-herramienta="<?= e($p['herramienta']) ?>" data-codigo="<?= e($p['codigo']) ?>" data-pendiente="<?= (int)$p['pendiente'] ?>" data-retiro="<?= e(fecha_corta($p['fecha_retiro'])) ?>">
          <?= e(id_prestamo((int)$p['id']) . ' · ' . $p['nombre'] . ' ' . $p['apellido'] . ' · ' . date('d/m/Y', strtotime($p['fecha_retiro']))) ?></option><?php endforeach; ?>
        </select></div>
      <h2>01 Persona que devuelve</h2>
      <div class="row g-3 mb-3">
        <div class="col-md-6"><label class="form-label">Nombre</label><input class="form-control" id="d-nombre" readonly></div>
        <div class="col-md-6"><label class="form-label">Apellido</label><input class="form-control" id="d-apellido" readonly></div>
        <div class="col-md-6"><label class="form-label">Tipo de persona</label><input class="form-control" id="d-tipo" readonly></div>
        <div class="col-md-6"><label class="form-label">Curso</label><input class="form-control" id="d-curso" readonly></div>
      </div>
      <h2>02 Herramienta y cantidad</h2>
      <div class="row g-3 mb-3">
        <div class="col-md-6"><label class="form-label">Herramienta</label><input class="form-control" id="d-herramienta" readonly></div>
        <div class="col-md-6"><label class="form-label" for="cantidad">Cantidad *</label><input class="form-control" type="number" id="cantidad" name="cantidad" min="1" value="1" required><div class="form-text" id="ayuda-pend">Elegí un préstamo.</div></div>
      </div>
      <h2>03 Fecha y hora</h2>
      <div class="row g-3 mb-3">
        <div class="col-md-6"><label class="form-label" for="fecha">Fecha *</label><input class="form-control" type="date" id="fecha" name="fecha" value="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d') ?>" required></div>
        <div class="col-md-6"><label class="form-label" for="hora">Hora *</label><input class="form-control" type="time" id="hora" name="hora" value="<?= date('H:i') ?>" required></div>
      </div>
      <div class="d-flex justify-content-end gap-2"><a class="btn btn-claro" href="devoluciones.php">Cancelar</a><button class="btn btn-verde" id="confirmar">Confirmar devolución</button></div>
    </form>
  </div>
  <div class="col-lg-4"><div class="panel resumen-mov"><h2>Resumen del movimiento</h2>
    <div class="fw-semibold" id="r-nombre">—</div><div class="small text-muted mb-3" id="r-detalle">&nbsp;</div>
    <div class="linea"><span>Pendiente antes</span><span class="grande" id="r-antes">—</span></div>
    <div class="linea"><span>Se devuelven</span><span class="grande" id="r-cant">—</span></div>
    <div class="linea"><span>Pendiente después</span><span class="grande" id="r-despues">—</span></div>
    <div class="aviso mt-3"><strong>El stock aumenta al confirmar</strong><br>Podés registrar una devolución parcial. El resto seguirá pendiente.</div>
    <p class="small text-muted mt-3 mb-0">Responsable: <?= e($u['nombre']) ?><?= !empty($u['turno']) ? '<br>Turno ' . e($u['turno']) : '' ?></p></div></div>
</div>
<script>window.APP = { csrf: <?= json_encode(token_csrf()) ?> };</script>
<?php include __DIR__ . '/../includes/footer.php'; ?>
