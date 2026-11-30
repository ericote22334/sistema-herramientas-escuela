<?php
// Reportes históricos y préstamos que siguen abiertos.
require_once __DIR__ . '/../../includes/api.php';
require_once __DIR__ . '/../../includes/helpers.php';
api_requerir_sesion(['director']);
if ($_SERVER['REQUEST_METHOD'] !== 'GET') responder(['error' => 'Método no permitido.'], 405);

try {
    $pdo = db();

    $st = $pdo->query("SELECT p.tipo_persona, h.nombre AS herramienta, SUM(p.cantidad) AS unidades
        FROM prestamos p JOIN herramientas h ON h.id = p.herramienta_id
        GROUP BY p.tipo_persona, h.id, h.nombre
        ORDER BY p.tipo_persona, unidades DESC, h.nombre ASC");
    $solicitadas = ['alumno' => [], 'profesor' => []];
    foreach ($st->fetchAll() as $fila) {
        $solicitadas[$fila['tipo_persona']][] = [
            'herramienta' => $fila['herramienta'],
            'unidades' => (int)$fila['unidades'],
        ];
    }

    $st = $pdo->query("SELECT h.id, h.nombre AS herramienta, SUM(p.cantidad) AS retiradas,
            SUM(COALESCE(d.devuelta, 0)) AS devueltas
        FROM herramientas h
        JOIN prestamos p ON p.herramienta_id = h.id
        LEFT JOIN (
            SELECT prestamo_id, SUM(cantidad) AS devuelta
            FROM devoluciones
            GROUP BY prestamo_id
        ) d ON d.prestamo_id = p.id
        GROUP BY h.id, h.nombre
        ORDER BY h.nombre ASC");
    $devolucionesHerramienta = [];
    foreach ($st->fetchAll() as $fila) {
        $retiradas = (int)$fila['retiradas'];
        $devueltas = (int)$fila['devueltas'];
        $devolucionesHerramienta[] = [
            'herramienta' => $fila['herramienta'],
            'retiradas' => $retiradas,
            'devueltas' => $devueltas,
            'porcentaje' => $retiradas > 0 ? round($devueltas * 100 / $retiradas, 1) : 0,
        ];
    }
    usort($devolucionesHerramienta, static function (array $a, array $b): int {
        return ($b['porcentaje'] <=> $a['porcentaje']) ?: strcmp($a['herramienta'], $b['herramienta']);
    });

    $st = $pdo->query("SELECT p.tipo_persona, SUM(p.cantidad) AS retiradas,
            SUM(COALESCE(d.devuelta, 0)) AS devueltas
        FROM prestamos p
        LEFT JOIN (
            SELECT prestamo_id, SUM(cantidad) AS devuelta
            FROM devoluciones
            GROUP BY prestamo_id
        ) d ON d.prestamo_id = p.id
        GROUP BY p.tipo_persona");
    $porPersona = [
        'alumno' => ['retiradas' => 0, 'devueltas' => 0, 'porcentaje' => 0],
        'profesor' => ['retiradas' => 0, 'devueltas' => 0, 'porcentaje' => 0],
    ];
    foreach ($st->fetchAll() as $fila) {
        $retiradas = (int)$fila['retiradas'];
        $devueltas = (int)$fila['devueltas'];
        $porPersona[$fila['tipo_persona']] = [
            'retiradas' => $retiradas,
            'devueltas' => $devueltas,
            'porcentaje' => $retiradas > 0 ? round($devueltas * 100 / $retiradas, 1) : 0,
        ];
    }

    $st = $pdo->query('SELECT COUNT(*) AS prestamos, COALESCE(SUM(t.pendiente), 0) AS unidades
        FROM (' . SQL_PRESTAMOS . ') t WHERE t.pendiente > 0');
    $pendientesResumen = $st->fetch();
    $st = $pdo->query('SELECT * FROM (' . SQL_PRESTAMOS . ')
        t WHERE t.pendiente > 0 ORDER BY t.fecha_retiro ASC, t.id ASC LIMIT 10');
    $pendientes = [];
    foreach ($st->fetchAll() as $fila) {
        $pendientes[] = [
            'prestamo' => id_prestamo((int)$fila['id']),
            'fecha' => fecha_corta($fila['fecha_retiro']),
            'persona' => $fila['nombre'] . ' ' . $fila['apellido'],
            'tipo_persona' => $fila['tipo_persona'] === 'profesor' ? 'Docente' : 'Alumno · ' . $fila['curso'],
            'herramienta' => $fila['herramienta'],
            'codigo' => $fila['codigo'],
            'pendiente' => (int)$fila['pendiente'],
        ];
    }

    responder([
        'solicitadas' => $solicitadas,
        'devoluciones_herramienta' => $devolucionesHerramienta,
        'devoluciones_persona' => $porPersona,
        'pendientes' => [
            'prestamos' => (int)$pendientesResumen['prestamos'],
            'unidades' => (int)$pendientesResumen['unidades'],
            'datos' => $pendientes,
        ],
    ]);
} catch (PDOException $e) {
    responder(['error' => 'No se pudieron cargar los reportes. Intentá de nuevo.'], 500);
}
