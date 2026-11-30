<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/telegram_bot.php';

header('Content-Type: application/json; charset=utf-8');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Método no permitido']);
    exit;
}

$secreto = trim((string)env('TELEGRAM_WEBHOOK_SECRET', ''));
if ($secreto !== '') {
    $recibido = $_SERVER['HTTP_X_TELEGRAM_BOT_API_SECRET_TOKEN'] ?? '';
    if (!hash_equals($secreto, $recibido)) {
        http_response_code(403);
        echo json_encode(['error' => 'Webhook no autorizado']);
        exit;
    }
}

$update = json_decode(file_get_contents('php://input'), true);
if (!is_array($update)) {
    http_response_code(400);
    echo json_encode(['error' => 'Actualización inválida']);
    exit;
}

telegram_procesar_update($update);

echo json_encode(['ok' => true]);
