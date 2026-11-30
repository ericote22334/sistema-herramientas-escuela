<?php
// Avisos por Telegram al director (Menú A).
// REGLA DE ORO: un fallo de Telegram NUNCA impide ni deshace un retiro o una devolución.
// Cada aviso se guarda en la tabla "notificaciones" con su estado: enviada | fallida | pendiente.
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';

const TELEGRAM_TIMEOUT_CONEXION = 2; // segundos para conectar
const TELEGRAM_TIMEOUT_TOTAL = 4;    // segundos máximo por envío (la pantalla no queda colgada)
const MOTIVO_SIN_CONFIGURAR = 'Telegram no está configurado (faltan TELEGRAM_BOT_TOKEN y TELEGRAM_CHAT_ID en el archivo .env).';

function telegram_configurado(): bool {
    return trim((string)env('TELEGRAM_BOT_TOKEN', '')) !== '' && trim((string)env('TELEGRAM_CHAT_ID', '')) !== '';
}

// ---------------------------------------------------------------------------
// Mensajes (funciones puras: no tocan la base ni la red, por eso son fáciles de probar)
// ---------------------------------------------------------------------------

function texto_unidades(int $n): string {
    return $n === 1 ? '1 unidad' : $n . ' unidades';
}

function descripcion_persona_aviso(array $p): string {
    return $p['tipo_persona'] === 'profesor' ? 'docente' : 'alumno de ' . $p['curso'];
}

// $p necesita: id, herramienta, nombre, apellido, tipo_persona, curso, cantidad (del préstamo)
// $cantidad = unidades de este movimiento; $pendiente = unidades que siguen sin devolver
function construir_mensaje(string $tipo, array $p, int $cantidad, int $pendiente, string $cuando, string $encargado): string {
    $quien = $p['nombre'] . ' ' . $p['apellido'] . ', ' . descripcion_persona_aviso($p);
    $herr = $p['herramienta'] . ' (' . texto_unidades($cantidad) . ')';
    $reg = id_prestamo((int)$p['id']);
    $pie = 'Registró: ' . $encargado . ' · ' . $cuando;

    if ($tipo === 'devolucion') {
        $estado = $pendiente <= 0
            ? 'Devolución completa: el préstamo quedó saldado.'
            : 'Devolución parcial: quedan ' . $pendiente . ' de ' . (int)$p['cantidad'] . ' unidades sin devolver.';
        return "📥 Devolución $reg\nLa herramienta $herr fue devuelta por $quien.\n$estado\n$pie";
    }
    return "📤 Retiro $reg\nLa herramienta $herr ha sido retirada por $quien.\n$pie";
}

// ---------------------------------------------------------------------------
// Envío a la API de Telegram
// ---------------------------------------------------------------------------

// Envía un texto al chat configurado. Devuelve [true, null] o [false, 'motivo legible'].
// Nunca lanza excepciones ni deja ver el token en los mensajes de error.
function telegram_enviar(string $texto): array {
    if (!telegram_configurado()) return [false, MOTIVO_SIN_CONFIGURAR];

    $token = trim((string)env('TELEGRAM_BOT_TOKEN'));
    $url = "https://api.telegram.org/bot{$token}/sendMessage";
    $campos = http_build_query(['chat_id' => trim((string)env('TELEGRAM_CHAT_ID')), 'text' => $texto]);
    $verificar = (string)env('TELEGRAM_VERIFICAR_SSL', '1') !== '0';

    $respuesta = false; $http = 0; $error = '';
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $campos,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => TELEGRAM_TIMEOUT_CONEXION,
            CURLOPT_TIMEOUT => TELEGRAM_TIMEOUT_TOTAL,
            CURLOPT_SSL_VERIFYPEER => $verificar,
            CURLOPT_SSL_VERIFYHOST => $verificar ? 2 : 0,
        ]);
        $respuesta = curl_exec($ch);
        $http = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        if ($respuesta === false) {
            $error = (curl_errno($ch) === 28) ? 'Telegram no respondió a tiempo (timeout).' : 'No se pudo conectar con Telegram: ' . curl_error($ch);
        }
        curl_close($ch);
    } else {
        // Plan B si PHP no tiene la extensión cURL
        $contexto = stream_context_create(['http' => [
            'method' => 'POST', 'header' => "Content-Type: application/x-www-form-urlencoded\r\n",
            'content' => $campos, 'timeout' => TELEGRAM_TIMEOUT_TOTAL, 'ignore_errors' => true,
        ], 'ssl' => ['verify_peer' => $verificar, 'verify_peer_name' => $verificar]]);
        $respuesta = @file_get_contents($url, false, $contexto);
        if ($respuesta === false) {
            $error = 'No se pudo conectar con Telegram (sin respuesta o con timeout).';
        } elseif (isset($http_response_header[0]) && preg_match('#\s(\d{3})\s#', $http_response_header[0], $m)) {
            $http = (int)$m[1];
        }
    }

    if ($respuesta === false) return [false, str_replace($token, '***', $error)];

    $datos = json_decode((string)$respuesta, true);
    if (is_array($datos) && ($datos['ok'] ?? false) === true) return [true, null];

    $detalle = is_array($datos) && isset($datos['description']) ? (string)$datos['description'] : 'respuesta inesperada';
    return [false, str_replace($token, '***', "Telegram rechazó el mensaje (código $http): $detalle")];
}

// ---------------------------------------------------------------------------
// Registro y reintentos (tabla notificaciones)
// ---------------------------------------------------------------------------

function recortar_error(string $texto): string {
    preg_match('/^.{0,250}/us', $texto, $m);
    return $m[0] ?? '';
}

// Intenta enviar un aviso que ya está guardado y actualiza su estado.
// Devuelve ['ok' => bool, 'error' => ?string, 'existe' => bool]
function intentar_envio(int $id): array {
    $pdo = db();
    $st = $pdo->prepare('SELECT id, mensaje FROM notificaciones WHERE id = ?');
    $st->execute([$id]);
    $n = $st->fetch();
    if (!$n) return ['ok' => false, 'error' => 'El aviso no existe.', 'existe' => false];

    if (!telegram_configurado()) {
        // Sin configurar no es un intento real: queda pendiente hasta que se cargue el .env
        $pdo->prepare("UPDATE notificaciones SET estado = 'pendiente', detalle_error = ? WHERE id = ?")->execute([MOTIVO_SIN_CONFIGURAR, $id]);
        return ['ok' => false, 'error' => MOTIVO_SIN_CONFIGURAR, 'existe' => true];
    }

    [$ok, $error] = telegram_enviar($n['mensaje']);
    if ($ok) {
        $pdo->prepare("UPDATE notificaciones SET estado = 'enviada', detalle_error = NULL, intentos = intentos + 1 WHERE id = ?")->execute([$id]);
    } else {
        $pdo->prepare("UPDATE notificaciones SET estado = 'fallida', detalle_error = ?, intentos = intentos + 1 WHERE id = ?")->execute([recortar_error((string)$error), $id]);
    }
    return ['ok' => $ok, 'error' => $error, 'existe' => true];
}

// Reintenta los avisos pendientes o fallidos, del más viejo al más nuevo.
// Si uno falla se corta (probablemente Telegram sigue caído) para no demorar la pantalla.
function reintentar_pendientes(int $limite = 20): array {
    $ids = db()->query("SELECT id FROM notificaciones WHERE estado <> 'enviada' ORDER BY id ASC LIMIT " . (int)$limite)->fetchAll(PDO::FETCH_COLUMN);
    $enviadas = 0; $error = null;
    foreach ($ids as $id) {
        $r = intentar_envio((int)$id);
        if (!$r['ok']) { $error = $r['error']; break; }
        $enviadas++;
    }
    $restantes = (int)db()->query("SELECT COUNT(*) FROM notificaciones WHERE estado <> 'enviada'")->fetchColumn();
    return ['enviadas' => $enviadas, 'restantes' => $restantes, 'error' => $error];
}

// Punto de entrada: lo llaman retiros y devoluciones DESPUÉS de guardar la operación.
// $tipo: 'retiro' | 'devolucion'. Para devoluciones se pasa el id de la devolución.
// Captura cualquier error: jamás debe romper la operación que ya se guardó.
function notificar_evento(string $tipo, int $prestamoId, ?int $devolucionId = null): void {
    try {
        $pdo = db();
        $st = $pdo->prepare(SQL_PRESTAMOS . ' WHERE p.id = ?');
        $st->execute([$prestamoId]);
        $p = $st->fetch();
        if (!$p) return;

        $cantidad = (int)$p['cantidad'];
        $cuando = fecha_corta($p['fecha_retiro']);
        $encargado = (string)$p['encargado'];
        if ($tipo === 'devolucion' && $devolucionId) {
            $st = $pdo->prepare('SELECT d.cantidad, d.fecha_devolucion, u.nombre FROM devoluciones d JOIN usuarios u ON u.id = d.encargado_id WHERE d.id = ?');
            $st->execute([$devolucionId]);
            if ($d = $st->fetch()) { $cantidad = (int)$d['cantidad']; $cuando = fecha_corta($d['fecha_devolucion']); $encargado = (string)$d['nombre']; }
        }

        $mensaje = construir_mensaje($tipo, $p, $cantidad, (int)$p['pendiente'], $cuando, $encargado);
        $pdo->prepare("INSERT INTO notificaciones (prestamo_id, tipo, estado, mensaje, fecha) VALUES (?, ?, 'pendiente', ?, ?)")
            ->execute([$prestamoId, $tipo, $mensaje, date('Y-m-d H:i:s')]);
        $id = (int)$pdo->lastInsertId();

        // Soltamos la sesión para no bloquear otras pantallas mientras esperamos a Telegram
        if (session_status() === PHP_SESSION_ACTIVE) session_write_close();
        intentar_envio($id);
    } catch (Throwable $e) {
        error_log('Aviso de Telegram no registrado: ' . $e->getMessage());
    }
}
