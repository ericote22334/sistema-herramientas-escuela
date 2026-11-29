<?php
require_once __DIR__ . '/../includes/auth.php';
if (usuario_actual()) { header('Location: index.php'); exit; }

$error = '';
$rolElegido = ($_POST['rol'] ?? 'encargado') === 'director' ? 'director' : 'encargado';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validar_csrf($_POST['csrf'] ?? null)) {
        $error = 'La sesión expiró, volvé a intentar.';
    } else {
        $usuario = trim($_POST['usuario'] ?? '');
        $clave = $_POST['clave'] ?? '';
        if ($usuario === '' || $clave === '') {
            $error = 'Completá usuario y contraseña.';
        } else {
            $q = db()->prepare('SELECT id, nombre, usuario, password_hash, rol, turno FROM usuarios WHERE usuario = ? AND activo = 1');
            $q->execute([$usuario]);
            $fila = $q->fetch();
            // El rol elegido en pantalla tiene que coincidir con el rol real de la cuenta
            if ($fila && $fila['rol'] === $rolElegido && password_verify($clave, $fila['password_hash'])) {
                session_regenerate_id(true);
                unset($fila['password_hash']);
                $_SESSION['usuario'] = $fila;
                header('Location: index.php'); exit;
            }
            $error = 'Usuario, contraseña o rol incorrectos.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Ingresar · Taller / 01</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="assets/css/estilos.css" rel="stylesheet">
</head>
<body>
<div class="login container">
  <div class="row w-100 align-items-center g-5">
    <div class="col-lg-7 hero">
      <div class="marca mb-4 px-0"><img src="assets/img/logo.svg" alt="Logo E.E.S.T. Nº 1" height="44"><div>TALLER / 01</div></div>
      <div class="etiqueta mb-2">E.E.S.T. Nº1 · Santa Teresita</div>
      <h1>Cada herramienta,<br>en su lugar.</h1>
      <p class="text-muted mt-3">Más orden en el taller. Más tiempo para aprender.</p>
      <p class="text-muted small">Controlá el stock, registrá préstamos y conocé quién tiene cada herramienta desde un solo lugar.</p>
      <div class="cifras"><div>01<span>Stock al día</span></div><div>02<span>Retiros claros</span></div><div>03<span>Historial completo</span></div></div>
    </div>
    <div class="col-lg-5">
      <div class="panel p-4">
        <h2 class="h5">Bienvenido al taller</h2>
        <p class="text-muted small">Ingresá con tu cuenta institucional.</p>
        <?php if ($error): ?><div class="alert alert-danger py-2"><?= e($error) ?></div><?php endif; ?>
        <form method="post" autocomplete="off" id="form-login">
          <input type="hidden" name="csrf" value="<?= e(token_csrf()) ?>">
          <input type="hidden" name="rol" id="rol" value="<?= e($rolElegido) ?>">
          <div class="rol-tabs" role="group" aria-label="Rol">
            <button type="button" data-rol="encargado" class="<?= $rolElegido === 'encargado' ? 'on' : '' ?>">Encargado</button>
            <button type="button" data-rol="director" class="<?= $rolElegido === 'director' ? 'on' : '' ?>">Director</button>
          </div>
          <div class="mb-3"><label class="form-label" for="usuario">Usuario</label><input class="form-control" id="usuario" name="usuario" placeholder="Ingresá tu usuario" required maxlength="40" autofocus></div>
          <div class="mb-3"><label class="form-label" for="clave">Contraseña</label><input class="form-control" type="password" id="clave" name="clave" placeholder="Ingresá tu contraseña" required></div>
          <div class="form-text mb-3">¿No podés ingresar? Consultá al director.</div>
          <button class="btn btn-verde w-100">Ingresar al sistema →</button>
        </form>
        <div class="aviso mt-3">El acceso está limitado al personal autorizado.</div>
      </div>
    </div>
  </div>
</div>
<script>
document.querySelectorAll('.rol-tabs button').forEach(function (b) {
  b.addEventListener('click', function () {
    document.getElementById('rol').value = b.dataset.rol;
    document.querySelectorAll('.rol-tabs button').forEach(function (x) { x.classList.toggle('on', x === b); });
  });
});
</script>
</body>
</html>
