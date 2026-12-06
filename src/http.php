<?php
declare(strict_types=1);

/** Deliberate CORS policy: only the origin named in ALLOWED_ORIGIN is allowed. */
function applyCors(): void
{
    $allowed = env('ALLOWED_ORIGIN');
    $origin  = $_SERVER['HTTP_ORIGIN'] ?? '';
    if ($allowed !== '' && $origin === $allowed) {
        header('Access-Control-Allow-Origin: ' . $allowed);
        header('Vary: Origin');
    }
    header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, Authorization');
}

function respond(int $status, array $data): never
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function readJsonBody(): array
{
    $raw  = file_get_contents('php://input');
    $data = json_decode($raw ?: '', true);
    if (!is_array($data) || json_last_error() !== JSON_ERROR_NONE) {
        respond(400, ['error' => 'Request body must be a valid JSON object']);
    }
    return $data;
}
