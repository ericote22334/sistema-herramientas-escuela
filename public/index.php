<?php
require_once __DIR__ . '/../includes/auth.php';
requerir_login();
$titulo = 'Resumen general'; $seccion = 'inicio';
$pdo = db();

$r = $pdo->query('SELECT COALESCE(SUM(stock_total),0) AS total, COALESCE(SUM(stock_disponible),0) AS disp, COALESCE(SUM(stock_disponible <= stock_minimo),0) AS bajo FROM herramientas WHERE activa = 1')->fetch();
$enPrestamo = (int)$r['total'] - (int)$r['disp'];
$pendientes = $pdo->query('SELECT * FROM (' . SQL_PRESTAMOS . ') t WHERE pendiente > 0 ORDER BY fecha_retiro DESC LIMIT 5')->fetchAll();
$alertas = $pdo->query('SELECT COUNT(*) AS prestamos, COALESCE(SUM(t.pendiente), 0) AS unidades
    FROM (' . SQL_PRESTAMOS . ') t WHERE t.pendiente > 0')->fetch();
$hoy = $pdo->prepare('SELECT (SELECT COUNT(*) FROM prestamos WHERE DATE(fecha_retiro) = ?) AS retiros, (SELECT COUNT(*) FROM devoluciones WHERE DATE(fecha_devolucion) = ?) AS devs');
$hoy->execute([date('Y-m-d'), date('Y-m-d')]);
$hoy = $hoy->fetch();
$turno = usuario_actual()['turno'] ?? null;

include __DIR__ . '/../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
  <div><div class="etiqueta">Tu taller, en orden</div><h1>Resumen general</h1>
  <p class="subtitulo"><?= e(fecha_larga()) ?><?= $turno ? ' · Turno ' . e($turno) : '' ?></p></div>
  <a class="btn btn-verde" href="retiro-nuevo.php">+ Registrar retiro</a>
</div>
<div class="row g-3 mb-3">
  <div class="col-6 col-lg-3"><div class="dato"><div class="rotulo">Unidades totales</div><div class="valor"><?= (int)$r['total'] ?></div><div class="nota">En el inventario</div></div></div>
  <div class="col-6 col-lg-3"><div class="dato"><div class="rotulo">Disponibles</div><div class="valor"><?= (int)$r['disp'] ?></div><div class="nota">Listas para retirar</div></div></div>
  <div class="col-6 col-lg-3"><div class="dato"><div class="rotulo">En préstamo</div><div class="valor"><?= $enPrestamo ?></div><div class="nota">Pendientes de devolución</div></div></div>
  <div class="col-6 col-lg-3"><div class="dato"><div class="rotulo">Stock bajo</div><div class="valor alerta"><?= (int)$r['bajo'] ?></div><div class="nota">Herramientas para revisar</div></div></div>
</div>
<div class="mb-3 d-flex gap-2 flex-wrap">
  <a class="btn btn-verde" href="retiro-nuevo.php">Registrar retiro</a>
  <a class="btn btn-claro" href="devolucion-nueva.php">Registrar devolución</a>
  <a class="btn btn-claro" href="inventario.php">Ver inventario</a>
</div>
<div class="panel alerta-pendientes">
  <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
    <div><h2>Alerta: herramientas pendientes de devolución</h2>
      <p class="small text-muted mb-2">Se muestran los préstamos con unidades pendientes, sin umbral de horas ni avisos automáticos.</p>
    </div>
    <span class="est <?= (int)$alertas['prestamos'] > 0 ? 'est-rojo' : 'est-verde' ?>">
      <?= (int)$alertas['prestamos'] ?> préstamos · <?= (int)$alertas['unidades'] ?> unidades pendientes
    </span>
    <a href="devoluciones.php" class="small">Ver todos →</a>
  </div>
  <div class="table-responsive"><table class="tabla">
    <thead><tr><th>Persona</th><th>Herramienta</th><th>Cant.</th><th>Retiro</th><th>Estado</th></tr></thead>
    <tbody>
    <?php if (!$pendientes): ?><tr><td colspan="5" class="text-center text-muted py-4">No hay préstamos pendientes.</td></tr><?php endif; ?>
    <?php foreach ($pendientes as $p): [$cl, $tx] = estado_prestamo((int)$p['cantidad'], (int)$p['pendiente']); ?>
      <tr><td><?= e($p['nombre'] . ' ' . $p['apellido']) ?> · <?= $p['tipo_persona'] === 'profesor' ? 'Docente' : e($p['curso']) ?></td><td><?= e($p['herramienta']) ?></td><td><?= (int)$p['pendiente'] ?></td><td><?= e(fecha_corta($p['fecha_retiro'])) ?></td><td><span class="est <?= $cl ?>"><?= $tx ?></span></td></tr>
    <?php endforeach; ?>
    </tbody></table></div>
</div>
<div class="row g-3">
  <div class="col-md-6"><div class="panel h-100"><h2>Atención al stock mínimo</h2>
    <p class="small text-muted"><?= (int)$r['bajo'] ?> herramientas tienen pocas unidades disponibles. Revisá el inventario antes de registrar nuevos retiros.</p>
    <a href="inventario.php">Revisar herramientas →</a></div></div>
  <div class="col-md-6"><div class="panel h-100"><h2>Actividad de hoy</h2>
    <p class="mb-1"><strong><?= (int)$hoy['retiros'] ?> retiros registrados · <?= (int)$hoy['devs'] ?> devoluciones</strong></p>
    <p class="small text-muted mb-0">Los movimientos actualizan el stock disponible.</p></div></div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
