<?php
// Simple PDO connection helper
$config = require __DIR__ . '/../env.php';

try {
    $dsn = 'mysql:host=' . $config['DB']['HOST'] . ';dbname=' . $config['DB']['NAME'] . ';charset=utf8mb4';
    $pdo = new PDO($dsn, $config['DB']['USER'], $config['DB']['PASS'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database connection failed', 'detail' => $e->getMessage()]);
    exit;
}
