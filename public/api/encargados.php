<?php
// API de encargados (solo director)
require_once __DIR__ . '/../../includes/api.php';
api_requerir_sesion(['director']);

$accion = $_GET['accion'] ?? $_POST['accion'] ?? 'listar';
$pdo = db();
const TURNOS = ['mañana', 'tarde', 'vespertino'];

try {
    if ($accion === 'listar') {
        $donde = ["rol = 'encargado'"];
        $params = [];
        $q = trim($_GET['q'] ?? '');
        if ($q !== '') { $donde[] = '(nombre LIKE ? OR usuario LIKE ?)'; $params[] = "%$q%"; $params[] = "%$q%"; }
        $turno = $_GET['turno'] ?? '';
        if (in_array($turno, TURNOS, true)) { $donde[] = 'turno = ?'; $params[] = $turno; }
        $st = $pdo->prepare('SELECT id, nombre, usuario, turno, TIME_FORMAT(hora_ingreso, "%H:%i") AS hora_ingreso, TIME_FORMAT(hora_salida, "%H:%i") AS hora_salida, activo FROM usuarios WHERE ' . implode(' AND ', $donde) . ' ORDER BY hora_ingreso, nombre');
        $st->execute($params);
        responder(['datos' => $st->fetchAll()]);
    }

    if ($accion === 'obtener') {
        $st = $pdo->prepare('SELECT id, nombre, usuario, turno, TIME_FORMAT(hora_ingreso, "%H:%i") AS hora_ingreso, TIME_FORMAT(hora_salida, "%H:%i") AS hora_salida, activo FROM usuarios WHERE id = ? AND rol = "encargado"');
        $st->execute([(int)($_GET['id'] ?? 0)]);
        $fila = $st->fetch();
        if (!$fila) responder(['error' => 'El encargado no existe.'], 404);
        responder(['dato' => $fila]);
    }

    api_requerir_post();

    if ($accion === 'guardar') {
        $id = (int)($_POST['id'] ?? 0);
        $nombre = trim($_POST['nombre'] ?? '');
        $usuario = trim($_POST['usuario'] ?? '');
        $clave = $_POST['clave'] ?? '';
        $turno = $_POST['turno'] ?? '';
        $ingreso = $_POST['hora_ingreso'] ?? '';
        $salida = $_POST['hora_salida'] ?? '';
        $activo = $id === 0 ? 1 : (int)(($_POST['activo'] ?? '1') === '1');

        $errores = [];
        if (largo($nombre) < 2 || largo($nombre) > 80) $errores[] = 'El nombre y apellido debe tener entre 2 y 80 caracteres.';
        if (!preg_match('/^[A-Za-z0-9._-]{3,40}$/', $usuario)) $errores[] = 'El usuario debe tener de 3 a 40 caracteres, sin espacios (letras, números, punto, guion).';
        if ($id === 0 && largo($clave) < 8) $errores[] = 'La contraseña inicial debe tener al menos 8 caracteres.';
        if ($id !== 0 && $clave !== '' && largo($clave) < 8) $errores[] = 'La nueva contraseña debe tener al menos 8 caracteres.';
        if (!in_array($turno, TURNOS, true)) $errores[] = 'Elegí un turno.';
        $horaOk = '/^([01]\d|2[0-3]):[0-5]\d$/';
        if (!preg_match($horaOk, $ingreso) || !preg_match($horaOk, $salida)) $errores[] = 'Completá las horas de ingreso y de salida.';
        elseif ($salida <= $ingreso) $errores[] = 'La hora de salida tiene que ser posterior a la de ingreso.';
        if ($errores) responder(['error' => implode(' ', $errores)], 422);

        $st = $pdo->prepare('SELECT COUNT(*) FROM usuarios WHERE usuario = ? AND id <> ?');
        $st->execute([$usuario, $id]);
        if ((int)$st->fetchColumn() > 0) responder(['error' => 'Ese nombre de usuario ya está en uso.'], 409);

        if ($id === 0) {
            $pdo->prepare('INSERT INTO usuarios (nombre, usuario, password_hash, rol, turno, hora_ingreso, hora_salida) VALUES (?,?,?,?,?,?,?)')
                ->execute([$nombre, $usuario, password_hash($clave, PASSWORD_DEFAULT), 'encargado', $turno, $ingreso, $salida]);
        } else {
            $st = $pdo->prepare('SELECT id FROM usuarios WHERE id = ? AND rol = "encargado"');
            $st->execute([$id]);
            if (!$st->fetch()) responder(['error' => 'El encargado no existe.'], 404);
            $pdo->prepare('UPDATE usuarios SET nombre=?, usuario=?, turno=?, hora_ingreso=?, hora_salida=?, activo=? WHERE id=?')
                ->execute([$nombre, $usuario, $turno, $ingreso, $salida, $activo, $id]);
            if ($clave !== '') {
                $pdo->prepare('UPDATE usuarios SET password_hash = ? WHERE id = ?')->execute([password_hash($clave, PASSWORD_DEFAULT), $id]);
            }
        }
        responder(['ok' => true]);
    }

    responder(['error' => 'Acción desconocida.'], 400);
} catch (PDOException $e) {
    responder(['error' => 'Error en la base de datos. Intentá de nuevo.'], 500);
}
