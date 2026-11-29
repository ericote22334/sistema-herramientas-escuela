<?php
require_once __DIR__ . '/../includes/auth.php';
requerir_login();
$titulo = 'Retiros'; $seccion = 'retiros';
$filas = db()->query('SELECT * FROM (' . SQL_PRESTAMOS . ') t ORDER BY fecha_retiro DESC, id DESC LIMIT 20')->fetchAll();
include __DIR__ . '/../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
  <div><div class="etiqueta">Operaciones</div><h1>Retiros</h1><p class="subtitulo">Últimos retiros registrados. Para buscar con filtros usá el historial.</p></div>
  <a class="btn btn-verde" href="retiro-nuevo.php">+ Registrar retiro</a>
</div>
<?php if (($_GET['ok'] ?? '') !== ''): ?><div class="alert alert-success py-2">Retiro <?= e($_GET['ok']) ?> registrado. El stock se actualizó.</div><?php endif; ?>
<div class="panel"><div class="table-responsive"><table class="tabla">
  <thead><tr><th>Registro / Fecha</th><th>Persona</th><th>Herramienta</th><th>Cant.</th><th>Encargado</th><th>Estado</th></tr></thead>
  <tbody>
  <?php if (!$filas): ?><tr><td colspan="6" class="text-center text-muted py-4">Todavía no hay retiros registrados.</td></tr><?php endif; ?>
  <?php foreach ($filas as $p): [$cl, $tx] = estado_prestamo((int)$p['cantidad'], (int)$p['pendiente']); ?>
    <tr><td><?= id_prestamo((int)$p['id']) ?><br><small><?= e(fecha_corta($p['fecha_retiro'])) ?></small></td>
      <td><?= e($p['nombre'] . ' ' . $p['apellido']) ?><br><small><?= $p['tipo_persona'] === 'profesor' ? 'Docente' : 'Alumno · ' . e($p['curso']) ?></small></td>
      <td><?= e($p['herramienta']) ?></td><td><?= (int)$p['cantidad'] ?></td><td><?= e($p['encargado']) ?></td><td><span class="est <?= $cl ?>"><?= $tx ?></span></td></tr>
  <?php endforeach; ?>
  </tbody></table></div></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
