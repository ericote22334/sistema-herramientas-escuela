<?php
// Variables esperadas: $titulo, $seccion (inicio|inventario|retiros|devoluciones|historial|reportes|encargados)

$u = usuario_actual();
$seccion = $seccion ?? '';
$menu = [
    ['inicio', 'index.php', '01', 'Resumen general', ['director', 'encargado']],
    ['inventario', 'inventario.php', '02', 'Inventario', ['director', 'encargado']],
    ['retiros', 'retiros.php', '03', 'Retiros', ['director', 'encargado']],
    ['devoluciones', 'devoluciones.php', '04', 'Devoluciones', ['director', 'encargado']],
    ['historial', 'historial.php', '05', 'Historial', ['director', 'encargado']],
    ['reportes', 'reportes.php', '06', 'Reportes', ['director']],
    ['encargados', 'encargados.php', '07', 'Encargados', ['director']],
];
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($titulo ?? 'Sistema de herramientas') ?> · Taller / 01</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="assets/css/estilos.css" rel="stylesheet">
</head>
<body>
<div class="app">
  <aside class="sidebar">
    <div class="marca"><img src="assets/img/logo.svg" alt="Logo E.E.S.T. Nº 1" height="34"><div>TALLER / 01<small>E.E.S.T. Nº1</small></div></div>
    <nav class="menu">
      <?php foreach ($menu as [$clave, $archivo, $num, $texto, $roles]): if (!in_array($u['rol'], $roles, true)) continue; ?>
        <a href="<?= $archivo ?>" class="<?= $seccion === $clave ? 'activo' : '' ?>"><span class="num"><?= $num ?></span> <?= $texto ?></a>
      <?php endforeach; ?>
    </nav>
    <div class="sidebar-pie">Santa Teresita<br>Gestión de herramientas<br><a href="logout.php">Cerrar sesión ↗</a></div>
  </aside>
  <div class="contenido">
    <header class="topbar">
      <span class="miga">Almacén de herramientas / <?= $seccion === 'encargados' ? 'Administración' : 'Operaciones' ?></span>
      <span class="usuario"><?= e($u['nombre']) ?> · <?= e(ucfirst($u['rol'])) ?></span>
    </header>
    <main class="pagina">
