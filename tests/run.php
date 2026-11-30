<?php
// Pruebas automáticas del Sistema de herramientas (versión 5).
//
// Cómo se ejecutan (no hace falta instalar nada, alcanza con el PHP de XAMPP):
//   cd C:\xampp\htdocs\sistema-herramientas-escuela
//   C:\xampp\php\php.exe tests\run.php
//
// Prueban las reglas de negocio que no dependen de la base de datos ni de internet:
// formato de IDs, estado del stock y de los préstamos, validación de fechas,
// armado de los avisos de Telegram, configuración y filtros del bot.
// Al final se revisan en el código fuente algunas reglas obligatorias del diseño
// (transacciones, CHECK de stock, contraseñas con hash, .env fuera de GitHub).
// Si alguna prueba falla, el programa termina con código 1.

require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/notificaciones.php';
require_once __DIR__ . '/../includes/telegram_bot.php';

$total = 0;
$fallos = 0;

// ---------------------------------------------------------------------------
// Herramientas mínimas para escribir pruebas
// ---------------------------------------------------------------------------

function probar(string $nombre, callable $prueba): void {
    global $total, $fallos;
    $total++;
    try {
        $prueba();
        echo "  [OK]    $nombre\n";
    } catch (Throwable $e) {
        $fallos++;
        echo "  [FALLA] $nombre\n          " . $e->getMessage() . "\n";
    }
}

function igual($esperado, $obtenido, string $detalle = ''): void {
    if ($esperado !== $obtenido) {
        $prefijo = $detalle !== '' ? $detalle . ': ' : '';
        throw new RuntimeException($prefijo . 'se esperaba ' . var_export($esperado, true) . ' y se obtuvo ' . var_export($obtenido, true));
    }
}

function contiene(string $texto, string $buscado, string $detalle = ''): void {
    if (strpos($texto, $buscado) === false) {
        $prefijo = $detalle !== '' ? $detalle . ': ' : '';
        throw new RuntimeException($prefijo . 'no se encontró "' . $buscado . '"');
    }
}

function no_contiene(string $texto, string $buscado, string $detalle = ''): void {
    if (strpos($texto, $buscado) !== false) {
        $prefijo = $detalle !== '' ? $detalle . ': ' : '';
        throw new RuntimeException($prefijo . 'no debería aparecer "' . $buscado . '"');
    }
}

// Cambia valores del .env solo durante una prueba y los restaura al terminar
function con_env(array $valores, callable $prueba): void {
    $antes = [];
    foreach ($valores as $clave => $valor) {
        $antes[$clave] = [array_key_exists($clave, $_ENV), $_ENV[$clave] ?? null];
        $_ENV[$clave] = $valor;
    }
    try {
        $prueba();
    } finally {
        foreach ($antes as $clave => $previo) {
            if ($previo[0]) { $_ENV[$clave] = $previo[1]; } else { unset($_ENV[$clave]); }
        }
    }
}

function leer_archivo(string $rutaRelativa): string {
    $ruta = __DIR__ . '/../' . $rutaRelativa;
    $texto = is_file($ruta) ? file_get_contents($ruta) : false;
    if ($texto === false) throw new RuntimeException("No se pudo leer $rutaRelativa");
    return $texto;
}

// Datos de ejemplo: un préstamo de 2 taladros a una alumna de 3º A
$prestamo = [
    'id' => 142, 'herramienta' => 'Taladro', 'nombre' => 'Matías', 'apellido' => 'Pérez',
    'tipo_persona' => 'alumno', 'curso' => '3ºA', 'cantidad' => 2,
];

echo "Pruebas automáticas — Sistema de herramientas E.E.S.T. Nº 1\n\n";

// ---------------------------------------------------------------------------
// 1. Identificadores de registros
// ---------------------------------------------------------------------------
echo "Identificadores\n";

probar('P01 Los retiros y devoluciones tienen ID con formato PRE-0000 y DEV-0000', function () {
    igual('PRE-0142', id_prestamo(142));
    igual('DEV-0096', id_devolucion(96));
    igual('PRE-0001', id_prestamo(1));
    igual('PRE-12345', id_prestamo(12345), 'más de 4 dígitos no se recorta');
});

// ---------------------------------------------------------------------------
// 2. Stock y estado de los préstamos
// ---------------------------------------------------------------------------
echo "\nStock y préstamos\n";

probar('P02 El estado del stock es "Sin stock", "Stock bajo" o "Disponible" según el mínimo', function () {
    igual(['est-rojo', 'Sin stock'], estado_stock(0, 2), 'cero unidades');
    igual(['est-rojo', 'Sin stock'], estado_stock(0, 0), 'cero unidades con mínimo 0');
    igual(['est-amarillo', 'Stock bajo'], estado_stock(1, 2), 'por debajo del mínimo');
    igual(['est-amarillo', 'Stock bajo'], estado_stock(2, 2), 'igual al mínimo cuenta como bajo');
    igual(['est-verde', 'Disponible'], estado_stock(3, 2), 'por encima del mínimo');
});

probar('P03 Un préstamo figura Pendiente, Parcial o Devuelto según las unidades que faltan', function () {
    igual(['est-amarillo', 'Pendiente'], estado_prestamo(5, 5), 'no se devolvió nada');
    igual(['est-azul', 'Parcial'], estado_prestamo(5, 2), 'se devolvió una parte');
    igual(['est-verde', 'Devuelto'], estado_prestamo(5, 0), 'se devolvió todo');
});

probar('P04 Se muestra bien quién retira: alumno con curso o docente', function () use ($prestamo) {
    igual('Matías Pérez · Alumno · 3ºA', texto_persona($prestamo));
    $docente = ['nombre' => 'Ana', 'apellido' => 'Gómez', 'tipo_persona' => 'profesor', 'curso' => null];
    igual('Ana Gómez · Docente', texto_persona($docente));
});

// ---------------------------------------------------------------------------
// 3. Validación de fechas y textos
// ---------------------------------------------------------------------------
echo "\nValidaciones\n";

probar('P05 Se acepta una fecha y hora válidas del pasado', function () {
    igual('2020-03-15 09:30:00', validar_fecha_hora('2020-03-15', '09:30'));
    igual('2020-12-31 23:59:00', validar_fecha_hora('2020-12-31', '23:59'));
});

probar('P06 Se rechazan fechas futuras, inexistentes o mal escritas', function () {
    $pasadoManana = date('Y-m-d', strtotime('+2 days'));
    igual(null, validar_fecha_hora($pasadoManana, '12:00'), 'fecha futura');
    igual(null, validar_fecha_hora('2026-02-30', '10:00'), '30 de febrero');
    igual(null, validar_fecha_hora('15/03/2020', '09:30'), 'formato día/mes/año');
    igual(null, validar_fecha_hora('2020-03-15', '24:00'), 'hora 24:00');
    igual(null, validar_fecha_hora('2020-03-15', '9:5'), 'hora sin ceros');
    igual(null, validar_fecha_hora(null, null), 'sin datos');
});

probar('P07 El largo de un texto cuenta bien las letras con acento', function () {
    igual(5, largo('Ñandú'));
    igual(0, largo(''));
    igual(11, largo('José Pérez!'));
});

// ---------------------------------------------------------------------------
// 4. Avisos de Telegram (Menú A)
// ---------------------------------------------------------------------------
echo "\nAvisos de Telegram\n";

probar('P08 El aviso de retiro nombra la herramienta, la persona, el registro y el encargado', function () use ($prestamo) {
    $m = construir_mensaje('retiro', $prestamo, 2, 2, '30 nov · 10:15', 'María López');
    contiene($m, 'Retiro PRE-0142');
    contiene($m, 'Taladro (2 unidades)');
    contiene($m, 'Matías Pérez, alumno de 3ºA');
    contiene($m, 'Registró: María López · 30 nov · 10:15');
});

probar('P09 El aviso de devolución distingue devolución completa de parcial', function () use ($prestamo) {
    $completa = construir_mensaje('devolucion', $prestamo, 2, 0, '30 nov · 12:00', 'María López');
    contiene($completa, 'Devolución PRE-0142');
    contiene($completa, 'Devolución completa');

    $parcial = construir_mensaje('devolucion', $prestamo, 1, 1, '30 nov · 12:00', 'María López');
    contiene($parcial, 'Devolución parcial: quedan 1 de 2 unidades sin devolver.');
    no_contiene($parcial, 'Devolución completa');
});

probar('P10 El aviso usa singular y plural, y "docente" cuando retira un profesor', function () use ($prestamo) {
    igual('1 unidad', texto_unidades(1));
    igual('3 unidades', texto_unidades(3));
    $docente = array_merge($prestamo, ['tipo_persona' => 'profesor', 'curso' => null]);
    $m = construir_mensaje('retiro', $docente, 1, 1, '30 nov · 10:15', 'María López');
    contiene($m, 'Taladro (1 unidad)');
    contiene($m, 'Matías Pérez, docente');
    no_contiene($m, 'alumno de');
});

probar('P11 Sin token o sin chat id, Telegram figura "no configurado" y no se intenta enviar', function () {
    con_env(['TELEGRAM_BOT_TOKEN' => '', 'TELEGRAM_CHAT_ID' => ''], function () {
        igual(false, telegram_configurado(), 'ambos vacíos');
        igual([false, MOTIVO_SIN_CONFIGURAR], telegram_enviar('hola'), 'no debe intentar conectarse');
    });
    con_env(['TELEGRAM_BOT_TOKEN' => '123:ABC', 'TELEGRAM_CHAT_ID' => ''], function () {
        igual(false, telegram_configurado(), 'falta el chat id');
    });
    con_env(['TELEGRAM_BOT_TOKEN' => '   ', 'TELEGRAM_CHAT_ID' => '555'], function () {
        igual(false, telegram_configurado(), 'token con solo espacios');
    });
    con_env(['TELEGRAM_BOT_TOKEN' => '123:ABC', 'TELEGRAM_CHAT_ID' => '555'], function () {
        igual(true, telegram_configurado(), 'ambos completos');
    });
});

probar('P12 El motivo de un error se recorta a 250 caracteres sin cortar letras acentuadas', function () {
    $largoMotivo = str_repeat('á', 400);
    igual(250, largo(recortar_error($largoMotivo)));
    igual('Sin conexión', recortar_error('Sin conexión'), 'un texto corto queda igual');
});

// ---------------------------------------------------------------------------
// 5. Consultas desde el bot de Telegram
// ---------------------------------------------------------------------------
echo "\nBot de Telegram\n";

probar('P13 El bot entiende los filtros de búsqueda y los puede combinar con |', function () {
    igual(['q' => 'Matias'], telegram_parsear_filtros('Matias'), 'texto libre');
    igual(['q' => 'Matias'], telegram_parsear_filtros('nombre:Matias'), 'nombre:');
    igual(['herramienta' => 'taladro', 'curso' => '3A'], telegram_parsear_filtros('herramienta:taladro | curso:3A'), 'combinados');
    igual(['desde' => '2026-01-01', 'hasta' => '2026-11-30'], telegram_parsear_filtros('desde:2026-01-01|hasta:2026-11-30'), 'fechas');
    igual(['persona' => 'alumno'], telegram_parsear_filtros('tipo:alumno'), 'alias tipo');
    igual([], telegram_parsear_filtros('   '), 'vacío');
    igual([], telegram_parsear_filtros('inventado:algo'), 'filtro desconocido se ignora');
    igual([], telegram_parsear_filtros('estado:'), 'filtro sin valor se ignora');
});

probar('P14 El bot valida las fechas de los filtros', function () {
    igual(true, telegram_fecha_valida('2026-11-30'));
    igual(false, telegram_fecha_valida('2026-02-30'), 'día inexistente');
    igual(false, telegram_fecha_valida('30/11/2026'), 'formato incorrecto');
    igual(false, telegram_fecha_valida(''), 'vacía');
});

probar('P15 El bot solo responde a los chats autorizados', function () {
    con_env(['TELEGRAM_ALLOWED_CHAT_IDS' => '', 'TELEGRAM_CHAT_ID' => '111'], function () {
        igual(true, telegram_chat_autorizado('111'), 'el chat configurado');
        igual(false, telegram_chat_autorizado('222'), 'un chat ajeno');
    });
    con_env(['TELEGRAM_ALLOWED_CHAT_IDS' => '-555, -666', 'TELEGRAM_CHAT_ID' => '111'], function () {
        igual(true, telegram_chat_autorizado('-666'), 'un grupo de la lista');
        igual(true, telegram_chat_autorizado('111'), 'el chat configurado sigue autorizado');
        igual(false, telegram_chat_autorizado('999'), 'un chat ajeno');
    });
    con_env(['TELEGRAM_ALLOWED_CHAT_IDS' => '', 'TELEGRAM_CHAT_ID' => ''], function () {
        igual(false, telegram_chat_autorizado(''), 'sin nada configurado no se autoriza a nadie');
    });
});

// ---------------------------------------------------------------------------
// 6. Reglas obligatorias del diseño (se revisan en el código fuente)
// ---------------------------------------------------------------------------
echo "\nReglas del diseño en el código\n";

probar('P16 Retiros y devoluciones usan transacción con FOR UPDATE y avisan a Telegram recién después de guardar', function () {
    $api = leer_archivo('public/api/prestamos.php');
    contiene($api, 'beginTransaction()');
    contiene($api, 'FOR UPDATE');
    contiene($api, 'rollBack()');
    $commit = strpos($api, '->commit()');
    $aviso = strpos($api, "notificar_evento('retiro'");
    if ($commit === false || $aviso === false || $commit > $aviso) {
        throw new RuntimeException('el aviso de Telegram debe registrarse después del commit');
    }
});

probar('P17 La base impide stock negativo o mayor al total (CHECK)', function () {
    $sql = leer_archivo('database/schema.sql');
    contiene($sql, 'CHECK (stock_disponible >= 0 AND stock_disponible <= stock_total)');
});

probar('P18 Las contraseñas se guardan con hash y el .env no se sube a GitHub', function () {
    contiene(leer_archivo('public/api/encargados.php'), 'password_hash(');
    contiene(leer_archivo('public/login.php'), 'password_verify(');
    contiene(leer_archivo('.gitignore'), '.env');
    no_contiene(leer_archivo('.env.example'), '123456789:', 'el ejemplo no debe traer un token real');
});

// ---------------------------------------------------------------------------
echo "\n";
$ok = $total - $fallos;
echo "Resultado: $ok de $total pruebas pasaron";
echo $fallos > 0 ? " — $fallos fallaron.\n" : ".\n";
exit($fallos > 0 ? 1 : 0);
