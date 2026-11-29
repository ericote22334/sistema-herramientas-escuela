<?php
// Funciones de ayuda compartidas por varias pantallas

function fecha_larga(): string {
    $dias = ['domingo','lunes','martes','miércoles','jueves','viernes','sábado'];
    $meses = ['enero','febrero','marzo','abril','mayo','junio','julio','agosto','septiembre','octubre','noviembre','diciembre'];
    return ucfirst($dias[(int)date('w')]) . ' ' . date('j') . ' de ' . $meses[(int)date('n') - 1] . ' de ' . date('Y');
}

function fecha_corta(string $datetime): string {
    $meses = ['ene','feb','mar','abr','may','jun','jul','ago','sep','oct','nov','dic'];
    $t = strtotime($datetime);
    return date('j', $t) . ' ' . $meses[(int)date('n', $t) - 1] . ' · ' . date('H:i', $t);
}

function id_prestamo(int $id): string { return 'PRE-' . str_pad((string)$id, 4, '0', STR_PAD_LEFT); }
function id_devolucion(int $id): string { return 'DEV-' . str_pad((string)$id, 4, '0', STR_PAD_LEFT); }

// Devuelve [clase CSS, texto] según el stock de una herramienta
function estado_stock(int $disponible, int $minimo): array {
    if ($disponible === 0) return ['est-rojo', 'Sin stock'];
    if ($disponible <= $minimo) return ['est-amarillo', 'Stock bajo'];
    return ['est-verde', 'Disponible'];
}

function texto_persona(array $p): string {
    $extra = $p['tipo_persona'] === 'profesor' ? 'Docente' : 'Alumno · ' . $p['curso'];
    return $p['nombre'] . ' ' . $p['apellido'] . ' · ' . $extra;
}

function estado_prestamo(int $cantidad, int $pendiente): array {
    if ($pendiente <= 0) return ['est-verde', 'Devuelto'];
    if ($pendiente < $cantidad) return ['est-azul', 'Parcial'];
    return ['est-amarillo', 'Pendiente'];
}

// Combina fecha (AAAA-MM-DD) y hora (HH:MM). Devuelve 'AAAA-MM-DD HH:MM:00' o null si es inválida o futura.
function validar_fecha_hora(?string $fecha, ?string $hora): ?string {
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$fecha) || !preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', (string)$hora)) return null;
    [$a, $m, $d] = array_map('intval', explode('-', $fecha));
    if (!checkdate($m, $d, $a)) return null;
    $ts = strtotime("$fecha $hora:00");
    if ($ts === false || $ts > time() + 300) return null; // no se aceptan fechas futuras
    return date('Y-m-d H:i:s', $ts);
}

// Consulta base de préstamos con la cantidad que sigue pendiente de devolver
const SQL_PRESTAMOS = "SELECT p.id, p.herramienta_id, p.cantidad, p.nombre, p.apellido, p.tipo_persona, p.curso, p.fecha_retiro,
    h.nombre AS herramienta, h.codigo, u.nombre AS encargado,
    p.cantidad - COALESCE((SELECT SUM(d.cantidad) FROM devoluciones d WHERE d.prestamo_id = p.id), 0) AS pendiente
  FROM prestamos p
  JOIN herramientas h ON h.id = p.herramienta_id
  JOIN usuarios u ON u.id = p.encargado_retiro_id";

// Cantidad de caracteres (cuenta bien los acentos) sin depender de la extensión mbstring
function largo(string $texto): int {
    return (int)preg_match_all('/./us', $texto);
}
