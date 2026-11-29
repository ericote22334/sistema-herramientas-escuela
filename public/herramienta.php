<?php
require_once __DIR__ . '/../includes/auth.php';
requerir_login();
$id = (int)($_GET['id'] ?? 0);
$titulo = $id ? 'Editar herramienta' : 'Agregar herramienta'; $seccion = 'inventario'; $scripts = ['herramienta.js'];
$categorias = array_values(array_unique(array_merge(['Manuales', 'Eléctricas', 'Medición', 'Seguridad', 'Otras'],
    db()->query('SELECT DISTINCT categoria FROM herramientas WHERE activa = 1')->fetchAll(PDO::FETCH_COLUMN))));
include __DIR__ . '/../includes/header.php';
?>
<a href="inventario.php" class="small text-decoration-none">← Volver al inventario</a>
<h1 class="mt-2"><?= $id ? 'Editar herramienta' : 'Agregar herramienta' ?></h1>
<p class="subtitulo"><?= $id ? 'Actualizá los datos de la herramienta sin perder su historial.' : 'Registrá una nueva herramienta para incorporarla al inventario.' ?></p>
<div class="row g-3">
  <div class="col-lg-8">
    <form id="form" class="panel" novalidate>
      <div id="mensaje"></div>
      <input type="hidden" name="id" value="<?= $id ?>">
      <h2>Información general</h2>
      <div class="row g-3 mb-3">
        <div class="col-md-6"><label class="form-label" for="nombre">Nombre de la herramienta *</label><input class="form-control" id="nombre" name="nombre" maxlength="100" placeholder="Ej.: Martillo de uña" required></div>
        <div class="col-md-6"><label class="form-label" for="codigo">Código *</label><input class="form-control" id="codigo" name="codigo" maxlength="20" placeholder="Ej.: HER-033" required></div>
        <div class="col-md-6"><label class="form-label" for="categoria">Categoría *</label>
          <select class="form-select" id="categoria" name="categoria" required><option value="">Seleccionar categoría</option><?php foreach ($categorias as $c): ?><option><?= e($c) ?></option><?php endforeach; ?></select></div>
        <div class="col-md-6"><label class="form-label" for="ubicacion">Ubicación</label><input class="form-control" id="ubicacion" name="ubicacion" maxlength="60" placeholder="Ej.: Estante A · Nivel 2"></div>
        <div class="col-md-6"><label class="form-label" for="stock_total">Unidades totales *</label><input class="form-control" type="number" id="stock_total" name="stock_total" min="0" max="9999" value="0" required><div class="form-text">No puede ser menor a las unidades en préstamo.</div></div>
        <div class="col-md-6"><label class="form-label" for="stock_minimo">Stock mínimo *</label><input class="form-control" type="number" id="stock_minimo" name="stock_minimo" min="0" max="9999" value="5" required><div class="form-text">Avisar al llegar a esta cantidad disponible.</div></div>
        <div class="col-12"><label class="form-label" for="descripcion">Descripción</label><input class="form-control" id="descripcion" name="descripcion" maxlength="255" placeholder="Agregá características para identificar la herramienta."></div>
      </div>
      <div class="form-text mb-3">* Campos obligatorios</div>
      <div class="d-flex justify-content-between">
        <div><?php if ($id): ?><button type="button" id="btn-eliminar" class="btn btn-outline-danger">Eliminar herramienta</button><?php endif; ?></div>
        <div class="d-flex gap-2"><a class="btn btn-claro" href="inventario.php">Cancelar</a><button class="btn btn-verde"><?= $id ? 'Guardar cambios' : 'Crear herramienta' ?></button></div>
      </div>
    </form>
  </div>
  <div class="col-lg-4"><div class="panel resumen-mov"><h2>Stock actual</h2>
    <div class="grande" id="stock-disp">0</div><div class="small text-muted mb-3">unidades disponibles</div>
    <div class="aviso" id="stock-nota"><?= $id ? '' : 'Sin préstamos registrados. El stock inicial será igual a las unidades totales ingresadas.' ?></div>
    <p class="small text-muted mt-3 mb-0"><?= $id ? 'No se pueden eliminar herramientas con préstamos pendientes.' : 'Podrás modificar estos datos desde el inventario.' ?></p></div></div>
</div>
<script>window.APP = { csrf: <?= json_encode(token_csrf()) ?>, id: <?= $id ?> };</script>
<?php include __DIR__ . '/../includes/footer.php'; ?>
