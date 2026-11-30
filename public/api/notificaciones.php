<?php
// API de los avisos de Telegram: listar, enviar mensajes y probar. Solo para el director.
require_once __DIR__ . '/../../includes/api.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/notificaciones.php';
api_requerir_sesion(['director']);

$accion = $_GET['accion'] ?? $_POST['accion'] ?? 'listar';
$pdo = db();

try {
    if ($accion === 'listar') {
        $c = $pdo->query("SELECT COUNT(*) AS total, COALESCE(SUM(estado = 'enviada'), 0) AS enviadas,
            COALESCE(SUM(estado = 'pendiente'), 0) AS pendientes, COALESCE(SUM(estado = 'fallida'), 0) AS fallidas FROM notificaciones")->fetch();
        $c = array_map('intval', $c);

        $por = 10;
        $paginas = max(1, (int)ceil($c['total'] / $por));
        $pagina = min(max(1, (int)($_GET['pagina'] ?? 1)), $paginas);
        $offset = ($pagina - 1) * $por;
        $st = $pdo->query("SELECT n.id, n.prestamo_id, n.cantidad, n.tipo, n.estado, n.mensaje, n.detalle_error, n.intentos, n.fecha,
            p.cantidad AS cantidad_prestamo, h.nombre AS herramienta
            FROM notificaciones n JOIN prestamos p ON p.id = n.prestamo_id JOIN herramientas h ON h.id = p.herramienta_id
            ORDER BY n.id DESC LIMIT $por OFFSET $offset");

        $tipos = ['retiro' => 'Retiro', 'devolucion' => 'Devolución', 'no_devuelta' => 'No devuelta'];
        $estados = ['enviada' => ['est-verde', 'Enviada'], 'fallida' => ['est-rojo', 'Fallida'], 'pendiente' => ['est-amarillo', 'Pendiente']];
        $filas = [];
        foreach ($st->fetchAll() as $n) {
            [$cl, $tx] = $estados[$n['estado']];
            $cantidad = $n['cantidad'] === null ? null : (int)$n['cantidad'];
            if ($cantidad === null && preg_match('/\((\d+)\s+unidad(?:es)?\)/u', $n['mensaje'], $coincidencia)) {
                $cantidad = (int)$coincidencia[1];
            }
            $filas[] = [
                'id' => (int)$n['id'], 'tipo' => $tipos[$n['tipo']], 'prestamo' => id_prestamo((int)$n['prestamo_id']),
                'herramienta' => $n['herramienta'], 'cantidad' => $cantidad ?? (int)$n['cantidad_prestamo'],
                'fecha' => fecha_corta($n['fecha']), 'intentos' => (int)$n['intentos'],
                'detalle' => $n['detalle_error'], 'estado_clase' => $cl, 'estado_texto' => $tx, 'reintentable' => $n['estado'] !== 'enviada',
            ];
        }
        responder(['datos' => $filas, 'conteos' => $c, 'pagina' => $pagina, 'paginas' => $paginas, 'por' => $por, 'total' => $c['total'],
            'configurado' => telegram_configurado()]);
    }

    // Todo lo que sigue modifica o llama a Telegram: solo POST con token CSRF
    api_requerir_post();

    if ($accion === 'enviar' || $accion === 'reintentar') {
        $id = (int)($_POST['id'] ?? 0);
        $st = $pdo->prepare('SELECT estado FROM notificaciones WHERE id = ?');
        $st->execute([$id]);
        $estado = $st->fetchColumn();
        if ($estado === false) responder(['error' => 'El aviso no existe.'], 404);
        if ($estado === 'enviada') responder(['error' => 'Ese aviso ya fue enviado.'], 409);
        $r = intentar_envio($id);
        responder(['enviada' => $r['ok'], 'detalle' => $r['error']]);
    }

    if ($accion === 'enviar_todos' || $accion === 'reintentar_todas') {
        responder(reintentar_pendientes());
    }

    if ($accion === 'probar') {
        if (!telegram_configurado()) responder(['error' => MOTIVO_SIN_CONFIGURAR], 422);
        [$ok, $error] = telegram_enviar('✅ Mensaje de prueba del Sistema de herramientas (E.E.S.T. Nº 1). Si lo ves, los avisos están funcionando.');
        if (!$ok) responder(['error' => $error], 502);
        responder(['ok' => true]);
    }

    responder(['error' => 'Acción desconocida.'], 400);
} catch (PDOException $e) {
    responder(['error' => 'Error en la base de datos. Revisá que la tabla notificaciones exista (database/migracion-v3.sql).'], 500);
}
