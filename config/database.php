<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/env.php';
loadEnv(__DIR__ . '/../.env');

$host     = env('DB_HOST', '127.0.0.1');
$port     = env('DB_PORT', '3306');
$dbname   = env('DB_NAME', 'student_api');
$username = env('DB_USERNAME', 'root');
$password = env('DB_PASSWORD', ''); // Set your local database password in .env.

$dsn = "mysql:host={$host};port={$port};dbname={$dbname};charset=utf8mb4";

$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $username, $password, $options);
} catch (PDOException $e) {
    // Log technical details privately; do not expose credentials or DB errors.
    error_log($e->getMessage());
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['error' => 'Database connection failed']);
    exit;
}
