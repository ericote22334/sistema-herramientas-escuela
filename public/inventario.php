<?php
require_once __DIR__ . '/../includes/auth.php';
requerir_login();
$titulo = 'Inventario'; $seccion = 'inventario'; $scripts = ['inventario.js'];
$categorias = db()->query('SELECT DISTINCT categoria FROM herramientas WHERE activa = 1 ORDER BY categoria')->fetchAll(PDO::FETCH_COLUMN);
include __DIR__ . '/../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
  <div><div class="etiqueta">Control de stock</div><h1>Inventario de herramientas</h1>
  <p class="subtitulo">Consultá disponibilidad y mantené el almacén actualizado.</p></div>
  <a class="btn btn-verde" href="herramienta.php">+ Agregar herramienta</a>
</div>
<div class="panel">
  <div class="row g-3">
    <div class="col-md-5"><label class="form-label" for="buscador">Buscar herramienta</label><input type="search" id="buscador" class="form-control" placeholder="Buscar por nombre o código..."></div>
    <div class="col-md-4"><label class="form-label" for="categoria">Categoría</label>
      <select id="categoria" class="form-select"><option value="">Todas las categorías</option><?php foreach ($categorias as $c): ?><option><?= e($c) ?></option><?php endforeach; ?></select></div>
  </div>
</div>
<div class="panel">
  <div id="pestanas" class="pestanas mb-3"></div>
  <div id="mensaje"></div>
  <div class="table-responsive"><table class="tabla">
    <thead><tr><th>Herramienta</th><th>Categoría</th><th>Total</th><th>Prest.</th><th>Disp.</th><th>Estado</th><th>Acción</th></tr></thead>
    <tbody id="tabla"><tr><td colspan="7" class="text-center text-muted py-4">Cargando...</td></tr></tbody>
  </table></div>
  <div class="d-flex justify-content-between align-items-center mt-3 flex-wrap gap-2">
    <span class="form-text" id="contador"></span><div id="paginacion"></div>
  </div>
</div>
<div class="pie-nota">Stock disponible = unidades totales − unidades en préstamo. Los retiros y devoluciones lo actualizan automáticamente.</div>
<script>window.APP = { csrf: <?= json_encode(token_csrf()) ?> };</script>
<?php include __DIR__ . '/../includes/footer.php'; ?>
