<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/notificaciones.php';

function telegram_chat_autorizado(string $chatId): bool {
    $lista = trim((string)env('TELEGRAM_ALLOWED_CHAT_IDS', ''));
    if ($lista === '') {
        $lista = trim((string)env('TELEGRAM_CHAT_ID', ''));
    } else {
        $lista .= ',' . trim((string)env('TELEGRAM_CHAT_ID', ''));
    }
    foreach (explode(',', $lista) as $permitido) {
        if (trim($permitido) !== '' && hash_equals(trim($permitido), $chatId)) return true;
    }
    return false;
}

function telegram_api_llamar(string $metodo, array $campos): bool {
    $token = trim((string)env('TELEGRAM_BOT_TOKEN', ''));
    if ($token === '') return false;
    $url = "https://api.telegram.org/bot{$token}/{$metodo}";
    $verificar = (string)env('TELEGRAM_VERIFICAR_SSL', '1') !== '0';
    $respuesta = false;
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($campos, JSON_UNESCAPED_UNICODE),
            CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => TELEGRAM_TIMEOUT_CONEXION,
            CURLOPT_TIMEOUT => TELEGRAM_TIMEOUT_TOTAL,
            CURLOPT_SSL_VERIFYPEER => $verificar,
            CURLOPT_SSL_VERIFYHOST => $verificar ? 2 : 0,
            CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4,
        ]);
        $respuesta = curl_exec($ch);
        curl_close($ch);
    } else {
        $contexto = stream_context_create(['http' => [
            'method' => 'POST',
            'header' => "Content-Type: application/json\r\n",
            'content' => json_encode($campos, JSON_UNESCAPED_UNICODE),
            'timeout' => TELEGRAM_TIMEOUT_TOTAL,
            'ignore_errors' => true,
        ], 'ssl' => ['verify_peer' => $verificar, 'verify_peer_name' => $verificar]]);
        $respuesta = @file_get_contents($url, false, $contexto);
    }
    if ($respuesta === false) return false;
    $datos = json_decode((string)$respuesta, true);
    return is_array($datos) && ($datos['ok'] ?? false) === true;
}

function telegram_enviar_menu(string $chatId, string $texto, array $botones): void {
    telegram_api_llamar('sendMessage', [
        'chat_id' => $chatId,
        'text' => $texto,
        'reply_markup' => ['inline_keyboard' => $botones],
    ]);
}

function telegram_respuesta_estado(string $chatId): array {
    $st = db()->prepare('SELECT tipo, filtros, offset_lista FROM telegram_conversaciones WHERE chat_id = ?');
    $st->execute([$chatId]);
    $row = $st->fetch();
    if (!$row) return ['tipo' => null, 'filtros' => [], 'offset' => 0];
    $filtros = json_decode((string)$row['filtros'], true);
    return ['tipo' => $row['tipo'], 'filtros' => is_array($filtros) ? $filtros : [], 'offset' => (int)$row['offset_lista']];
}

function telegram_guardar_estado(string $chatId, ?string $tipo, array $filtros = [], int $offset = 0): void {
    $st = db()->prepare('INSERT INTO telegram_conversaciones (chat_id, tipo, filtros, offset_lista)
        VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE tipo = VALUES(tipo), filtros = VALUES(filtros),
        offset_lista = VALUES(offset_lista), actualizado_en = CURRENT_TIMESTAMP');
    $st->execute([$chatId, $tipo, json_encode($filtros, JSON_UNESCAPED_UNICODE), $offset]);
}

function telegram_mostrar_menu(string $chatId): void {
    telegram_guardar_estado($chatId, null);
    telegram_enviar_menu($chatId, '¿Qué historial querés consultar?', [
        [['text' => 'Devoluciones', 'callback_data' => 'tipo:devoluciones']],
        [['text' => 'Retiros', 'callback_data' => 'tipo:retiros']],
    ]);
}

function telegram_mostrar_modo(string $chatId, string $tipo): void {
    if (!in_array($tipo, ['retiros', 'devoluciones'], true)) return;
    telegram_guardar_estado($chatId, $tipo);
    $nombre = $tipo === 'retiros' ? 'retiros' : 'devoluciones';
    telegram_enviar_menu($chatId, "Elegiste $nombre. ¿Cómo querés verlos?", [
        [['text' => 'Ver toda la lista', 'callback_data' => 'modo:todos']],
        [['text' => 'Buscar por filtros', 'callback_data' => 'modo:filtros']],
        [['text' => 'Volver', 'callback_data' => 'menu']],
    ]);
}

function telegram_fecha_valida(string $valor): bool {
    if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $valor, $m)) return false;
    return checkdate((int)$m[2], (int)$m[3], (int)$m[1]);
}

function telegram_parsear_filtros(string $texto): array {
    $texto = trim($texto);
    if ($texto === '') return [];
    $filtros = [];
    foreach (preg_split('/[|\n,]+/u', $texto) as $parte) {
        $parte = trim($parte);
        if ($parte === '') continue;
        if (strpos($parte, ':') !== false) {
            [$clave, $valor] = explode(':', $parte, 2);
            $clave = strtolower(trim($clave));
            $valor = trim($valor);
            $aliases = [
                'nombre' => 'q', 'persona' => 'persona', 'tipo' => 'persona',
                'curso' => 'curso', 'herramienta' => 'herramienta', 'codigo' => 'codigo',
                'registro' => 'registro', 'estado' => 'estado', 'desde' => 'desde',
                'hasta' => 'hasta', 'encargado' => 'encargado',
            ];
            if (isset($aliases[$clave]) && $valor !== '') $filtros[$aliases[$clave]] = $valor;
        } else {
            $filtros['q'] = isset($filtros['q']) ? $filtros['q'] . ' ' . $parte : $parte;
        }
    }
    return $filtros;
}

function telegram_consultar(string $tipo, array $filtros, int $offset): array {
    $por = 5;
    $pdo = db();
    $params = [];
    if ($tipo === 'retiros') {
        $base = '(' . SQL_PRESTAMOS . ') t';
        $fecha = 't.fecha_retiro';
    } else {
        $base = "(SELECT d.id, d.cantidad, d.fecha_devolucion, d.prestamo_id, p.cantidad AS cant_prestamo,
          p.nombre, p.apellido, p.tipo_persona, p.curso, h.nombre AS herramienta, h.codigo,
          p.cantidad - (SELECT COALESCE(SUM(d2.cantidad), 0) FROM devoluciones d2
            WHERE d2.prestamo_id = d.prestamo_id
              AND (d2.fecha_devolucion < d.fecha_devolucion OR (d2.fecha_devolucion = d.fecha_devolucion AND d2.id <= d.id))) AS quedan
          FROM devoluciones d JOIN prestamos p ON p.id = d.prestamo_id JOIN herramientas h ON h.id = p.herramienta_id) t";
        $fecha = 't.fecha_devolucion';
    }
    $donde = [];
    if (($filtros['q'] ?? '') !== '') {
        $q = $filtros['q'];
        $like = '%' . addcslashes($q, '%_\\') . '%';
        $donde[] = '(t.nombre LIKE ? OR t.apellido LIKE ? OR CONCAT(t.nombre, " ", t.apellido) LIKE ? OR t.herramienta LIKE ? OR t.codigo LIKE ?)';
        array_push($params, $like, $like, $like, $like, $like);
    }
    if (($filtros['herramienta'] ?? '') !== '') {
        $like = '%' . addcslashes($filtros['herramienta'], '%_\\') . '%';
        $donde[] = 't.herramienta LIKE ?'; $params[] = $like;
    }
    if (($filtros['codigo'] ?? '') !== '') {
        $like = '%' . addcslashes($filtros['codigo'], '%_\\') . '%';
        $donde[] = 't.codigo LIKE ?'; $params[] = $like;
    }
    if (($filtros['persona'] ?? '') !== '') {
        $persona = strtolower($filtros['persona']);
        if ($persona === 'docente') $persona = 'profesor';
        if (in_array($persona, ['alumno', 'profesor'], true)) { $donde[] = 't.tipo_persona = ?'; $params[] = $persona; }
    }
    if (($filtros['curso'] ?? '') !== '') {
        $donde[] = 't.curso LIKE ?'; $params[] = '%' . addcslashes($filtros['curso'], '%_\\') . '%';
    }
    if (($filtros['desde'] ?? '') !== '' && telegram_fecha_valida($filtros['desde'])) {
        $donde[] = "$fecha >= ?"; $params[] = $filtros['desde'] . ' 00:00:00';
    }
    if (($filtros['hasta'] ?? '') !== '' && telegram_fecha_valida($filtros['hasta'])) {
        $donde[] = "$fecha <= ?"; $params[] = $filtros['hasta'] . ' 23:59:59';
    }
    if (($filtros['registro'] ?? '') !== '' && preg_match('/^(PRE|DEV)?-?0*(\d{1,9})$/i', $filtros['registro'], $m)) {
        $num = (int)$m[2];
        if ($tipo === 'retiros') { $donde[] = 't.id = ?'; $params[] = $num; }
        else { $donde[] = '(t.id = ? OR t.prestamo_id = ?)'; $params[] = $num; $params[] = $num; }
    }
    if (($filtros['estado'] ?? '') !== '') {
        $estado = strtolower($filtros['estado']);
        $mapa = $tipo === 'retiros'
            ? ['pendiente' => 't.pendiente = t.cantidad', 'parcial' => '(t.pendiente > 0 AND t.pendiente < t.cantidad)', 'devuelto' => 't.pendiente <= 0']
            : ['completa' => 't.quedan <= 0', 'parcial' => 't.quedan > 0'];
        if (isset($mapa[$estado])) $donde[] = $mapa[$estado];
    }
    if (($filtros['encargado'] ?? '') !== '' && $tipo === 'retiros') {
        $donde[] = 't.encargado LIKE ?'; $params[] = '%' . addcslashes($filtros['encargado'], '%_\\') . '%';
    }
    $where = $donde ? 'WHERE ' . implode(' AND ', $donde) : '';
    $st = $pdo->prepare("SELECT t.* FROM $base $where ORDER BY $fecha DESC, t.id DESC LIMIT " . ($por + 1) . " OFFSET ?");
    foreach ($params as $i => $v) $st->bindValue($i + 1, $v);
    $st->bindValue(count($params) + 1, $offset, PDO::PARAM_INT);
    $st->execute();
    $filas = $st->fetchAll();
    $hayMas = count($filas) > $por;
    if ($hayMas) array_pop($filas);
    return ['filas' => $filas, 'hayMas' => $hayMas];
}

function telegram_formatear_resultados(string $tipo, array $datos): string {
    if (!$datos['filas']) return 'No encontré movimientos con esos filtros.';
    $lineas = [];
    foreach ($datos['filas'] as $f) {
        $persona = trim($f['nombre'] . ' ' . $f['apellido']);
        $detalle = $f['tipo_persona'] === 'profesor' ? 'Docente' : 'Alumno · ' . ($f['curso'] ?? '');
        if ($tipo === 'retiros') {
            [, $estado] = estado_prestamo((int)$f['cantidad'], (int)$f['pendiente']);
            $lineas[] = id_prestamo((int)$f['id']) . " · {$f['cantidad']} unidad(es)\n{$persona} · {$detalle}\n{$f['herramienta']} · {$estado}\n" . fecha_corta($f['fecha_retiro']);
        } else {
            $estado = (int)$f['quedan'] <= 0 ? 'Completa' : 'Parcial';
            $lineas[] = id_devolucion((int)$f['id']) . " · {$f['cantidad']} unidad(es)\n{$persona} · {$detalle}\n{$f['herramienta']} · {$estado}\n" . fecha_corta($f['fecha_devolucion']) . "\nPréstamo " . id_prestamo((int)$f['prestamo_id']);
        }
    }
    return implode("\n\n", $lineas);
}

function telegram_mostrar_resultados(string $chatId, string $tipo, array $filtros, int $offset): void {
    $datos = telegram_consultar($tipo, $filtros, $offset);
    telegram_guardar_estado($chatId, $tipo, $filtros, $offset);
    $texto = telegram_formatear_resultados($tipo, $datos);
    $fila = [];
    $paginas = [];
    if ($offset >= 5) $paginas[] = ['text' => 'Anterior', 'callback_data' => 'pagina:' . max(0, $offset - 5)];
    if ($datos['hayMas']) $paginas[] = ['text' => 'Siguiente', 'callback_data' => 'pagina:' . ($offset + 5)];
    if ($paginas) $fila[] = $paginas;
    $fila[] = [['text' => 'Cambiar filtros', 'callback_data' => 'modo:filtros'], ['text' => 'Inicio', 'callback_data' => 'menu']];
    telegram_enviar_menu($chatId, $texto, $fila);
}

function telegram_procesar_update(array $update): void {
    $chatId = '';
    $texto = '';
    $callback = '';

    if (isset($update['callback_query'])) {
        $chatId = (string)($update['callback_query']['message']['chat']['id'] ?? '');
        $callback = (string)($update['callback_query']['data'] ?? '');
        $callbackId = (string)($update['callback_query']['id'] ?? '');
        if ($callbackId !== '') {
            telegram_api_llamar('answerCallbackQuery', ['callback_query_id' => $callbackId]);
        }
    } elseif (isset($update['message'])) {
        $chatId = (string)($update['message']['chat']['id'] ?? '');
        $texto = trim((string)($update['message']['text'] ?? ''));
    }

    if ($chatId === '') return;
    if (!telegram_chat_autorizado($chatId)) {
        telegram_api_llamar('sendMessage', [
            'chat_id' => $chatId,
            'text' => 'Este bot solo está disponible para el director configurado en el sistema.',
        ]);
        return;
    }

    if ($callback === 'menu') {
        telegram_mostrar_menu($chatId);
    } elseif (strpos($callback, 'tipo:') === 0) {
        telegram_mostrar_modo($chatId, substr($callback, 5));
    } elseif ($callback === 'modo:todos') {
        $estado = telegram_respuesta_estado($chatId);
        if ($estado['tipo']) telegram_mostrar_resultados($chatId, $estado['tipo'], [], 0);
    } elseif ($callback === 'modo:filtros') {
        $estado = telegram_respuesta_estado($chatId);
        if ($estado['tipo']) {
            telegram_guardar_estado($chatId, $estado['tipo'], [], 0);
            telegram_api_llamar('sendMessage', [
                'chat_id' => $chatId,
                'text' => "Escribí tu búsqueda.\nEjemplo: Matias\nOtros: nombre:Matias | herramienta:taladro | codigo:HER-001 | registro:PRE-001 | persona:alumno | curso:3A | estado:parcial | desde:2026-01-01 | hasta:2026-11-30 | encargado:Maria",
            ]);
        }
    } elseif (strpos($callback, 'pagina:') === 0) {
        $estado = telegram_respuesta_estado($chatId);
        if ($estado['tipo']) {
            telegram_mostrar_resultados($chatId, $estado['tipo'], $estado['filtros'], (int)substr($callback, 7));
        }
    } elseif ($texto !== '') {
        $estado = telegram_respuesta_estado($chatId);
        if ($texto === '/start' || !$estado['tipo']) {
            telegram_mostrar_menu($chatId);
        } else {
            telegram_mostrar_resultados($chatId, $estado['tipo'], telegram_parsear_filtros($texto), 0);
        }
    }
}
