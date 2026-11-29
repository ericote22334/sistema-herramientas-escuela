<?php
require_once __DIR__ . '/../includes/auth.php';
requerir_login(['director']);
$id = (int)($_GET['id'] ?? 0);
$titulo = $id ? 'Editar encargado' : 'Agregar encargado'; $seccion = 'encargados'; $scripts = ['encargado.js'];
include __DIR__ . '/../includes/header.php';
?>
<a href="encargados.php" class="small text-decoration-none">← Volver a encargados</a>
<h1 class="mt-2"><?= $id ? 'Editar encargado' : 'Agregar encargado' ?></h1>
<p class="subtitulo"><?= $id ? 'Actualizá los datos de la cuenta. Dejá la contraseña vacía para no cambiarla.' : 'Creá una cuenta para la persona responsable del almacén.' ?></p>

<div class="row g-3">
  <div class="col-lg-8">
    <form id="form" class="panel" novalidate>
      <div id="mensaje"></div>
      <input type="hidden" name="id" value="<?= $id ?>">
      <h2>01 Datos personales y acceso</h2>
      <div class="mb-3"><label class="form-label" for="nombre">Nombre y apellido *</label><input class="form-control" id="nombre" name="nombre" maxlength="80" placeholder="Ingresá el nombre completo" required></div>
      <div class="mb-3"><label class="form-label" for="usuario">Usuario *</label><input class="form-control" id="usuario" name="usuario" maxlength="40" placeholder="Ej.: jperez" required><div class="form-text">Sin espacios. Debe ser único.</div></div>
      <div class="mb-3"><label class="form-label" for="clave"><?= $id ? 'Nueva contraseña' : 'Contraseña inicial *' ?></label><input class="form-control" type="password" id="clave" name="clave" autocomplete="new-password" placeholder="Ingresá una contraseña segura"><div class="form-text">Usá al menos 8 caracteres.</div></div>
      <h2 class="mt-4">02 Turno y horario de trabajo</h2>
      <div class="mb-3"><label class="form-label" for="turno">Turno *</label>
        <select class="form-select" id="turno" name="turno" required><option value="">Seleccionar turno</option><option value="mañana">Mañana</option><option value="tarde">Tarde</option><option value="vespertino">Vespertino</option></select></div>
      <div class="row g-3 mb-3">
        <div class="col"><label class="form-label" for="hora_ingreso">Hora de ingreso *</label><input class="form-control" type="time" id="hora_ingreso" name="hora_ingreso" required></div>
        <div class="col"><label class="form-label" for="hora_salida">Hora de salida *</label><input class="form-control" type="time" id="hora_salida" name="hora_salida" required></div>
      </div>
      <?php if ($id): ?><div class="form-check mb-3"><input class="form-check-input" type="checkbox" id="activo" checked><label class="form-check-label" for="activo">Cuenta activa (si se desmarca, no puede ingresar al sistema)</label><input type="hidden" name="activo" id="activo-valor" value="1"></div><?php endif; ?>
      <div class="form-text mb-3">* Campos obligatorios</div>
      <div class="d-flex justify-content-end gap-2"><a class="btn btn-claro" href="encargados.php">Cancelar</a><button class="btn btn-verde"><?= $id ? 'Guardar cambios' : 'Crear encargado' ?></button></div>
    </form>
  </div>
  <div class="col-lg-4"><div class="panel"><h2>Encargado de herramientas</h2><p class="small text-muted mb-2">Esta cuenta podrá:</p>
    <ul class="small list-unstyled mb-3"><li>✓ Consultar y actualizar el stock</li><li>✓ Agregar y editar herramientas</li><li>✓ Registrar retiros y devoluciones</li><li>✓ Consultar historiales</li></ul>
    <p class="small text-muted mb-0">La gestión de encargados está reservada al director.</p></div></div>
</div>
<script>window.APP = { csrf: <?= json_encode(token_csrf()) ?>, id: <?= $id ?> };</script>
<?php include __DIR__ . '/../includes/footer.php'; ?>
