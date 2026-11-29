<?php
// API de retiros y devoluciones. Cada operación es una TRANSACCIÓN: se guarda todo o nada.
require_once __DIR__ . '/../../includes/api.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/notificaciones.php';
api_requerir_sesion();
api_requerir_post();

$accion = $_POST['accion'] ?? '';
$pdo = db();
$yo = usuario_actual()['id'];

try {
    if ($accion === 'retirar') {
        $herramientaId = (int)($_POST['herramienta_id'] ?? 0);
        $cantidad = entero($_POST['cantidad'] ?? null, 1, 9999);
        $nombre = trim($_POST['nombre'] ?? '');
        $apellido = trim($_POST['apellido'] ?? '');
        $tipo = $_POST['tipo_persona'] ?? '';
        $curso = trim($_POST['curso'] ?? '');
        $fecha = validar_fecha_hora($_POST['fecha'] ?? null, $_POST['hora'] ?? null);

        $errores = [];
        $nombreOk = '/^[\p{L}\s\'.-]{2,60}$/u';
        if (!preg_match($nombreOk, $nombre)) $errores[] = 'Ingresá un nombre válido (2 a 60 letras).';
        if (!preg_match($nombreOk, $apellido)) $errores[] = 'Ingresá un apellido válido (2 a 60 letras).';
        if (!in_array($tipo, ['alumno', 'profesor'], true)) $errores[] = 'Elegí si es alumno o docente.';
        if ($tipo === 'alumno' && !preg_match('/^[\p{L}\p{N}º°ª\s.-]{1,10}$/u', $curso)) $errores[] = 'El curso es obligatorio para alumnos (hasta 10 caracteres).';
        if ($herramientaId <= 0) $errores[] = 'Elegí una herramienta.';
        if ($cantidad === false) $errores[] = 'La cantidad debe ser un número entero mayor a 0.';
        if ($fecha === null) $errores[] = 'La fecha y la hora no son válidas (no pueden ser futuras).';
        if ($errores) responder(['error' => implode(' ', $errores)], 422);

        $pdo->beginTransaction();
        $st = $pdo->prepare('SELECT stock_disponible FROM herramientas WHERE id = ? AND activa = 1 FOR UPDATE');
        $st->execute([$herramientaId]);
        $h = $st->fetch();
        if (!$h) { $pdo->rollBack(); responder(['error' => 'La herramienta no existe.'], 404); }
        if ($cantidad > $h['stock_disponible']) {
            $pdo->rollBack();
            responder(['error' => "No hay stock suficiente: solo hay {$h['stock_disponible']} unidades disponibles."], 422);
        }
        $pdo->prepare('INSERT INTO prestamos (herramienta_id, cantidad, nombre, apellido, tipo_persona, curso, encargado_retiro_id, fecha_retiro) VALUES (?,?,?,?,?,?,?,?)')
            ->execute([$herramientaId, $cantidad, $nombre, $apellido, $tipo, $tipo === 'alumno' ? $curso : null, $yo, $fecha]);
        $prestamoId = (int)$pdo->lastInsertId();
        $pdo->prepare('UPDATE herramientas SET stock_disponible = stock_disponible - ? WHERE id = ?')->execute([$cantidad, $herramientaId]);
        $pdo->commit();

        notificar_evento('retiro', $prestamoId);
        responder(['ok' => true, 'id' => id_prestamo($prestamoId)]);
    }

    if ($accion === 'devolver') {
        $prestamoId = (int)($_POST['prestamo_id'] ?? 0);
        $cantidad = entero($_POST['cantidad'] ?? null, 1, 9999);
        $fecha = validar_fecha_hora($_POST['fecha'] ?? null, $_POST['hora'] ?? null);
        $errores = [];
        if ($prestamoId <= 0) $errores[] = 'Elegí el préstamo que se devuelve.';
        if ($cantidad === false) $errores[] = 'La cantidad debe ser un número entero mayor a 0.';
        if ($fecha === null) $errores[] = 'La fecha y la hora no son válidas (no pueden ser futuras).';
        if ($errores) responder(['error' => implode(' ', $errores)], 422);

        $pdo->beginTransaction();
        $st = $pdo->prepare('SELECT id, herramienta_id, cantidad, fecha_retiro FROM prestamos WHERE id = ? FOR UPDATE');
        $st->execute([$prestamoId]);
        $p = $st->fetch();
        if (!$p) { $pdo->rollBack(); responder(['error' => 'El préstamo no existe.'], 404); }
        $st = $pdo->prepare('SELECT COALESCE(SUM(cantidad), 0) FROM devoluciones WHERE prestamo_id = ?');
        $st->execute([$prestamoId]);
        $pendiente = (int)$p['cantidad'] - (int)$st->fetchColumn();
        if ($pendiente <= 0) { $pdo->rollBack(); responder(['error' => 'Ese préstamo ya fue devuelto por completo.'], 409); }
        if ($cantidad > $pendiente) { $pdo->rollBack(); responder(['error' => "Solo quedan $pendiente unidades pendientes de devolución."], 422); }
        if ($fecha < $p['fecha_retiro']) { $pdo->rollBack(); responder(['error' => 'La devolución no puede ser anterior al retiro.'], 422); }

        $pdo->prepare('INSERT INTO devoluciones (prestamo_id, cantidad, encargado_id, fecha_devolucion) VALUES (?,?,?,?)')
            ->execute([$prestamoId, $cantidad, $yo, $fecha]);
        $devId = (int)$pdo->lastInsertId();
        $pdo->prepare('UPDATE herramientas SET stock_disponible = stock_disponible + ? WHERE id = ?')->execute([$cantidad, $p['herramienta_id']]);
        $pdo->commit();

        notificar_evento('devolucion', $prestamoId, $devId);
        responder(['ok' => true, 'id' => id_devolucion($devId), 'completa' => $cantidad === $pendiente]);
    }

    responder(['error' => 'Acción desconocida.'], 400);
} catch (PDOException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    responder(['error' => 'Error en la base de datos. No se guardó nada, intentá de nuevo.'], 500);
}
