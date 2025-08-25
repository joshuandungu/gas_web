<?php
header('Content-Type: application/json');
require __DIR__ . '/../lib/db.php';

$crid = $_GET['checkout'] ?? null;
if (!$crid) {
    echo json_encode(['ok' => false, 'error' => 'Missing checkout param']);
    exit;
}

$stmt = $pdo->prepare('SELECT * FROM mpesa_stk_requests WHERE CheckoutRequestID = :crid');
$stmt->execute([':crid' => $crid]);
$row = $stmt->fetch();

if (!$row) {
    echo json_encode(['ok' => false, 'error' => 'Not found']);
} else {
    echo json_encode(['ok' => true, 'data' => $row]);
}
