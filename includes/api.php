<?php
// Utilidades para los archivos de public/api/ (respuestas JSON)
require_once __DIR__ . '/auth.php';
header('Content-Type: application/json; charset=utf-8');

function responder(array $datos, int $codigo = 200): void {
    http_response_code($codigo);
    echo json_encode($datos, JSON_UNESCAPED_UNICODE);
    exit;
}

function api_requerir_sesion(array $roles = ['director', 'encargado']): void {
    $u = usuario_actual();
    if (!$u) responder(['error' => 'Sesión no iniciada.'], 401);
    if (!in_array($u['rol'], $roles, true)) responder(['error' => 'No tenés permiso para esta acción.'], 403);
}

// Las acciones que modifican datos: solo POST y con token CSRF
function api_requerir_post(): void {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') responder(['error' => 'Método no permitido.'], 405);
    if (!validar_csrf($_POST['csrf'] ?? null)) responder(['error' => 'Token inválido, recargá la página.'], 403);
}

function entero(?string $valor, int $min, int $max) {
    return filter_var($valor ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => $min, 'max_range' => $max]]);
}
