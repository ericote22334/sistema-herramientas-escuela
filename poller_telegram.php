<?php
// Polling local para recibir mensajes de Telegram sin necesidad de webhook público.
require_once __DIR__ . '/includes/telegram_bot.php';

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Este proceso solo puede ejecutarse desde la consola.');
}

$token = trim((string)env('TELEGRAM_BOT_TOKEN', ''));
if ($token === '' || !telegram_configurado()) {
    exit("Faltan TELEGRAM_BOT_TOKEN o TELEGRAM_CHAT_ID en .env\n");
}

$lock = fopen(__DIR__ . '/telegram-poller.lock', 'c');
if (!$lock || !flock($lock, LOCK_EX | LOCK_NB)) {
    if ($lock) fclose($lock);
    exit("Ya hay otro poller de Telegram ejecutándose.\n");
}

$offset = 0;
echo "Poller de Telegram iniciado.\n";
while (true) {
    $url = "https://api.telegram.org/bot{$token}/getUpdates";
    $campos = [
        'offset' => $offset,
        'timeout' => 25,
        'allowed_updates' => '["message","callback_query"]',
    ];
    $respuesta = false;
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => http_build_query($campos),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 35,
            CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4,
            CURLOPT_SSL_VERIFYPEER => (string)env('TELEGRAM_VERIFICAR_SSL', '1') !== '0',
            CURLOPT_SSL_VERIFYHOST => (string)env('TELEGRAM_VERIFICAR_SSL', '1') !== '0' ? 2 : 0,
        ]);
        $respuesta = curl_exec($ch);
        curl_close($ch);
    }
    if ($respuesta === false) {
        sleep(3);
        continue;
    }
    $datos = json_decode($respuesta, true);
    if (!is_array($datos) || ($datos['ok'] ?? false) !== true) {
        sleep(3);
        continue;
    }
    foreach ($datos['result'] ?? [] as $update) {
        $offset = ((int)($update['update_id'] ?? 0)) + 1;
        try {
            telegram_procesar_update($update);
        } catch (Throwable $e) {
            error_log('Poller Telegram: ' . $e->getMessage());
        }
    }
}
