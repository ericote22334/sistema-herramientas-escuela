<?php
require_once __DIR__ . '/../includes/auth.php';
requerir_login();
$titulo = 'Devoluciones'; $seccion = 'devoluciones';
$filas = db()->query('SELECT * FROM (' . SQL_PRESTAMOS . ') t WHERE pendiente > 0 ORDER BY fecha_retiro ASC')->fetchAll();
include __DIR__ . '/../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
  <div><div class="etiqueta">Operaciones</div><h1>Devoluciones</h1><p class="subtitulo">Préstamos pendientes de devolución, del más antiguo al más reciente.</p></div>
  <a class="btn btn-verde" href="devolucion-nueva.php">+ Registrar devolución</a>
</div>
<?php if (($_GET['ok'] ?? '') !== ''): ?><div class="alert alert-success py-2">Devolución <?= e($_GET['ok']) ?> registrada. El stock se actualizó.</div><?php endif; ?>
<div class="panel"><div class="table-responsive"><table class="tabla">
  <thead><tr><th>Préstamo</th><th>Persona</th><th>Herramienta</th><th>Pendiente</th><th>Estado</th><th>Acción</th></tr></thead>
  <tbody>
  <?php if (!$filas): ?><tr><td colspan="6" class="text-center text-muted py-4">No hay préstamos pendientes de devolución.</td></tr><?php endif; ?>
  <?php foreach ($filas as $p): [$cl, $tx] = estado_prestamo((int)$p['cantidad'], (int)$p['pendiente']); ?>
    <tr><td><?= id_prestamo((int)$p['id']) ?><br><small><?= e(fecha_corta($p['fecha_retiro'])) ?></small></td>
      <td><?= e($p['nombre'] . ' ' . $p['apellido']) ?><br><small><?= $p['tipo_persona'] === 'profesor' ? 'Docente' : 'Alumno · ' . e($p['curso']) ?></small></td>
      <td><?= e($p['herramienta']) ?></td><td><?= (int)$p['pendiente'] ?> de <?= (int)$p['cantidad'] ?></td>
      <td><span class="est <?= $cl ?>"><?= $tx ?></span></td><td><a href="devolucion-nueva.php?prestamo=<?= (int)$p['id'] ?>">Devolver</a></td></tr>
  <?php endforeach; ?>
  </tbody></table></div></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
