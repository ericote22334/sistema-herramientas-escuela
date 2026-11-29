<?php
// API de herramientas: listar (con filtros y paginación), obtener, guardar, eliminar
require_once __DIR__ . '/../../includes/api.php';
api_requerir_sesion();

$accion = $_GET['accion'] ?? $_POST['accion'] ?? 'listar';
$pdo = db();

try {
    if ($accion === 'listar') {
        $donde = ['activa = 1'];
        $params = [];
        $q = trim($_GET['q'] ?? '');
        if ($q !== '') { $donde[] = '(nombre LIKE ? OR codigo LIKE ?)'; $params[] = "%$q%"; $params[] = "%$q%"; }
        $cat = trim($_GET['categoria'] ?? '');
        if ($cat !== '') { $donde[] = 'categoria = ?'; $params[] = $cat; }
        $base = implode(' AND ', $donde);

        // Conteos para las pestañas (con búsqueda y categoría aplicadas)
        $st = $pdo->prepare("SELECT COUNT(*) AS todas, COALESCE(SUM(stock_disponible > stock_minimo),0) AS disponibles, COALESCE(SUM(stock_disponible <= stock_minimo),0) AS bajo FROM herramientas WHERE $base");
        $st->execute($params);
        $conteos = array_map('intval', $st->fetch());

        $filtro = $_GET['filtro'] ?? 'todas';
        $extra = $filtro === 'disponibles' ? ' AND stock_disponible > stock_minimo' : ($filtro === 'bajo' ? ' AND stock_disponible <= stock_minimo' : '');
        $total = $filtro === 'disponibles' ? $conteos['disponibles'] : ($filtro === 'bajo' ? $conteos['bajo'] : $conteos['todas']);

        $por = 6;
        $paginas = max(1, (int)ceil($total / $por));
        $pagina = min(max(1, (int)($_GET['pagina'] ?? 1)), $paginas);
        $desde = ($pagina - 1) * $por;
        $st = $pdo->prepare("SELECT id, codigo, nombre, categoria, stock_total, stock_minimo, stock_disponible FROM herramientas WHERE $base$extra ORDER BY codigo LIMIT $por OFFSET $desde");
        $st->execute($params);
        $datos = $st->fetchAll();
        foreach ($datos as &$d) $d['prestadas'] = $d['stock_total'] - $d['stock_disponible'];
        responder(['datos' => $datos, 'total' => $total, 'pagina' => $pagina, 'paginas' => $paginas, 'por' => $por, 'conteos' => $conteos]);
    }

    if ($accion === 'obtener') {
        $st = $pdo->prepare('SELECT * FROM herramientas WHERE id = ? AND activa = 1');
        $st->execute([(int)($_GET['id'] ?? 0)]);
        $fila = $st->fetch();
        if (!$fila) responder(['error' => 'La herramienta no existe.'], 404);
        $fila['prestadas'] = $fila['stock_total'] - $fila['stock_disponible'];
        responder(['dato' => $fila]);
    }

    api_requerir_post();

    if ($accion === 'guardar') {
        $id = (int)($_POST['id'] ?? 0);
        $nombre = trim($_POST['nombre'] ?? '');
        $codigo = strtoupper(trim($_POST['codigo'] ?? ''));
        $categoria = trim($_POST['categoria'] ?? '');
        $ubicacion = trim($_POST['ubicacion'] ?? '');
        $descripcion = trim($_POST['descripcion'] ?? '');
        $total = entero($_POST['stock_total'] ?? null, 0, 9999);
        $minimo = entero($_POST['stock_minimo'] ?? null, 0, 9999);

        $errores = [];
        if (largo($nombre) < 2 || largo($nombre) > 100) $errores[] = 'El nombre debe tener entre 2 y 100 caracteres.';
        if (!preg_match('/^[A-Z0-9-]{2,20}$/', $codigo)) $errores[] = 'El código debe tener de 2 a 20 caracteres (letras, números y guion), por ejemplo HER-033.';
        if ($categoria === '' || largo($categoria) > 50) $errores[] = 'Elegí una categoría.';
        if (largo($ubicacion) > 60) $errores[] = 'La ubicación admite hasta 60 caracteres.';
        if (largo($descripcion) > 255) $errores[] = 'La descripción admite hasta 255 caracteres.';
        if ($total === false) $errores[] = 'Las unidades totales deben ser un número entero entre 0 y 9999.';
        if ($minimo === false) $errores[] = 'El stock mínimo debe ser un número entero entre 0 y 9999.';
        if ($errores) responder(['error' => implode(' ', $errores)], 422);

        $st = $pdo->prepare('SELECT COUNT(*) FROM herramientas WHERE codigo = ? AND id <> ?');
        $st->execute([$codigo, $id]);
        if ((int)$st->fetchColumn() > 0) responder(['error' => 'Ya existe una herramienta con ese código.'], 409);

        if ($id === 0) {
            $pdo->prepare('INSERT INTO herramientas (codigo, nombre, categoria, ubicacion, stock_total, stock_minimo, stock_disponible, descripcion) VALUES (?,?,?,?,?,?,?,?)')
                ->execute([$codigo, $nombre, $categoria, $ubicacion ?: null, $total, $minimo, $total, $descripcion ?: null]);
        } else {
            $pdo->beginTransaction();
            $st = $pdo->prepare('SELECT stock_total, stock_disponible FROM herramientas WHERE id = ? AND activa = 1 FOR UPDATE');
            $st->execute([$id]);
            $actual = $st->fetch();
            if (!$actual) { $pdo->rollBack(); responder(['error' => 'La herramienta no existe.'], 404); }
            $prestadas = $actual['stock_total'] - $actual['stock_disponible'];
            if ($total < $prestadas) { $pdo->rollBack(); responder(['error' => "Las unidades totales no pueden ser menores a las unidades en préstamo ($prestadas)."], 422); }
            $pdo->prepare('UPDATE herramientas SET codigo=?, nombre=?, categoria=?, ubicacion=?, stock_total=?, stock_minimo=?, stock_disponible=?, descripcion=? WHERE id=?')
                ->execute([$codigo, $nombre, $categoria, $ubicacion ?: null, $total, $minimo, $total - $prestadas, $descripcion ?: null, $id]);
            $pdo->commit();
        }
        responder(['ok' => true]);
    }

    if ($accion === 'eliminar') {
        $id = (int)($_POST['id'] ?? 0);
        $pdo->beginTransaction();
        $st = $pdo->prepare('SELECT stock_total, stock_disponible FROM herramientas WHERE id = ? AND activa = 1 FOR UPDATE');
        $st->execute([$id]);
        $h = $st->fetch();
        if (!$h) { $pdo->rollBack(); responder(['error' => 'La herramienta no existe.'], 404); }
        if ($h['stock_total'] - $h['stock_disponible'] > 0) { $pdo->rollBack(); responder(['error' => 'No se puede eliminar: tiene préstamos pendientes de devolución.'], 409); }
        // Baja lógica: se conserva el historial de movimientos
        $pdo->prepare('UPDATE herramientas SET activa = 0 WHERE id = ?')->execute([$id]);
        $pdo->commit();
        responder(['ok' => true]);
    }

    responder(['error' => 'Acción desconocida.'], 400);
} catch (PDOException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    responder(['error' => 'Error en la base de datos. Intentá de nuevo.'], 500);
}
