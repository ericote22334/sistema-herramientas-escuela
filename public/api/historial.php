<?php
// API del historial: lista retiros o devoluciones con filtros y paginación (solo lectura).
require_once __DIR__ . '/../../includes/api.php';
require_once __DIR__ . '/../../includes/helpers.php';
api_requerir_sesion();
if ($_SERVER['REQUEST_METHOD'] !== 'GET') responder(['error' => 'Método no permitido.'], 405);

// null = vacía, false = inválida, string = 'AAAA-MM-DD'
function leer_fecha(string $nombre) {
    $f = trim($_GET[$nombre] ?? '');
    if ($f === '') return null;
    if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $f, $m) || !checkdate((int)$m[2], (int)$m[3], (int)$m[1])) return false;
    return $f;
}

$tipo = $_GET['tipo'] ?? 'retiros';
if (!in_array($tipo, ['retiros', 'devoluciones'], true)) responder(['error' => 'Tipo de historial desconocido.'], 400);

$q = trim($_GET['q'] ?? '');
$persona = $_GET['persona'] ?? '';
$estado = $_GET['estado'] ?? '';
$desde = leer_fecha('desde');
$hasta = leer_fecha('hasta');

$errores = [];
if (largo($q) > 60) $errores[] = 'La búsqueda es demasiado larga (máximo 60 caracteres).';
if ($desde === false) $errores[] = 'La fecha "desde" no es válida.';
if ($hasta === false) $errores[] = 'La fecha "hasta" no es válida.';
if (is_string($desde) && is_string($hasta) && $desde > $hasta) $errores[] = 'La fecha "desde" no puede ser posterior a "hasta".';
if ($persona !== '' && !in_array($persona, ['alumno', 'profesor'], true)) $errores[] = 'Tipo de persona inválido.';
$estadosOk = $tipo === 'retiros' ? ['pendiente', 'parcial', 'devuelto'] : ['completa', 'parcial'];
if ($estado !== '' && !in_array($estado, $estadosOk, true)) $errores[] = 'Estado inválido.';
if ($errores) responder(['error' => implode(' ', $errores)], 422);

// Base de cada consulta (tabla derivada "t") y columna de fecha
if ($tipo === 'retiros') {
    $base = '(' . SQL_PRESTAMOS . ') t';
    $campoFecha = 'fecha_retiro';
} else {
    // "quedan" = unidades del préstamo que seguían sin devolver DESPUÉS de esta devolución
    $base = "(SELECT d.id, d.cantidad, d.fecha_devolucion, d.prestamo_id, p.cantidad AS cant_prestamo,
        p.nombre, p.apellido, p.tipo_persona, p.curso, h.nombre AS herramienta, h.codigo,
        p.cantidad - (SELECT COALESCE(SUM(d2.cantidad), 0) FROM devoluciones d2
          WHERE d2.prestamo_id = d.prestamo_id
            AND (d2.fecha_devolucion < d.fecha_devolucion OR (d2.fecha_devolucion = d.fecha_devolucion AND d2.id <= d.id))) AS quedan
      FROM devoluciones d JOIN prestamos p ON p.id = d.prestamo_id JOIN herramientas h ON h.id = p.herramienta_id) t";
    $campoFecha = 'fecha_devolucion';
}

$donde = [];
$params = [];
if ($q !== '') {
    $like = '%' . addcslashes($q, '%_\\') . '%';
    $c = ['t.nombre LIKE ?', 't.apellido LIKE ?', "CONCAT(t.nombre, ' ', t.apellido) LIKE ?", 't.herramienta LIKE ?', 't.codigo LIKE ?'];
    array_push($params, $like, $like, $like, $like, $like);
    // También se puede buscar por número de registro: "PRE-0142", "DEV-0096" o solo "142"
    if (preg_match('/^(PRE|DEV)?-?0*(\d{1,9})$/i', $q, $m)) {
        $pref = strtoupper($m[1]);
        $num = (int)$m[2];
        if ($tipo === 'retiros') {
            if ($pref !== 'DEV') { $c[] = 't.id = ?'; $params[] = $num; }
        } elseif ($pref === 'DEV') { $c[] = 't.id = ?'; $params[] = $num; }
        elseif ($pref === 'PRE') { $c[] = 't.prestamo_id = ?'; $params[] = $num; }
        else { $c[] = '(t.id = ? OR t.prestamo_id = ?)'; $params[] = $num; $params[] = $num; }
    }
    $donde[] = '(' . implode(' OR ', $c) . ')';
}
if (is_string($desde)) { $donde[] = "t.$campoFecha >= ?"; $params[] = "$desde 00:00:00"; }
if (is_string($hasta)) { $donde[] = "t.$campoFecha <= ?"; $params[] = "$hasta 23:59:59"; }
if ($persona !== '') { $donde[] = 't.tipo_persona = ?'; $params[] = $persona; }
if ($estado !== '') {
    $donde[] = [
        'pendiente' => 't.pendiente = t.cantidad',
        'parcial' => $tipo === 'retiros' ? '(t.pendiente > 0 AND t.pendiente < t.cantidad)' : 't.quedan > 0',
        'devuelto' => 't.pendiente <= 0',
        'completa' => 't.quedan <= 0',
    ][$estado];
}
$where = $donde ? 'WHERE ' . implode(' AND ', $donde) : '';

try {
    $pdo = db();
    $st = $pdo->prepare("SELECT COUNT(*) FROM $base $where");
    $st->execute($params);
    $total = (int)$st->fetchColumn();

    $por = 10;
    $paginas = max(1, (int)ceil($total / $por));
    $pagina = min(max(1, (int)($_GET['pagina'] ?? 1)), $paginas);
    $offset = ($pagina - 1) * $por;

    $st = $pdo->prepare("SELECT t.* FROM $base $where ORDER BY t.$campoFecha DESC, t.id DESC LIMIT $por OFFSET $offset");
    $st->execute($params);

    $filas = [];
    foreach ($st->fetchAll() as $f) {
        $comun = [
            'persona' => $f['nombre'] . ' ' . $f['apellido'],
            'detalle' => $f['tipo_persona'] === 'profesor' ? 'Docente' : 'Alumno · ' . $f['curso'],
            'herramienta' => $f['herramienta'],
            'cantidad' => (int)$f['cantidad'],
        ];
        if ($tipo === 'retiros') {
            [$cl, $tx] = estado_prestamo((int)$f['cantidad'], (int)$f['pendiente']);
            $filas[] = $comun + [
                'registro' => id_prestamo((int)$f['id']), 'fecha' => fecha_corta($f['fecha_retiro']),
                'encargado' => $f['encargado'], 'estado_clase' => $cl, 'estado_texto' => $tx,
            ];
        } else {
            $completa = (int)$f['quedan'] <= 0;
            $filas[] = $comun + [
                'registro' => id_devolucion((int)$f['id']), 'fecha' => fecha_corta($f['fecha_devolucion']),
                'prestamo' => id_prestamo((int)$f['prestamo_id']),
                'estado_clase' => $completa ? 'est-verde' : 'est-azul', 'estado_texto' => $completa ? 'Completa' : 'Parcial',
            ];
        }
    }
    responder(['datos' => $filas, 'total' => $total, 'pagina' => $pagina, 'paginas' => $paginas, 'por' => $por]);
} catch (PDOException $e) {
    responder(['error' => 'No se pudo consultar el historial. Intentá de nuevo.'], 500);
}
