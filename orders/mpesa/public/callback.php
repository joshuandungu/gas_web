<?php
// This endpoint should be reachable by Safaricom (use ngrok on localhost)
require __DIR__ . '/../lib/db.php';
header('Content-Type: application/json');

$raw = file_get_contents('php://input');
file_put_contents(__DIR__ . '/../db/last_callback.json', $raw . PHP_EOL, FILE_APPEND);

$payload = json_decode($raw, true);
if (!$payload || !isset($payload['Body']['stkCallback'])) {
    echo json_encode(['status' => 'ignored']);
    exit;
}

$stk = $payload['Body']['stkCallback'];
$checkoutId = $stk['CheckoutRequestID'] ?? null;
$resultCode = $stk['ResultCode'] ?? null;
$resultDesc = $stk['ResultDesc'] ?? null;

$amount = null; $mpesaReceipt = null; $phone = null; $txDate = null;
if (isset($stk['CallbackMetadata']['Item'])) {
    foreach ($stk['CallbackMetadata']['Item'] as $item) {
        $name = $item['Name'];
        $val = $item['Value'] ?? null;
        if ($name === 'Amount') $amount = $val;
        if ($name === 'MpesaReceiptNumber') $mpesaReceipt = $val;
        if ($name === 'PhoneNumber') $phone = $val;
        if ($name === 'TransactionDate') $txDate = $val; // format: yyyyMMddHHmmss
    }
}

try {
    // Update request row
    $stmt = $pdo->prepare('UPDATE mpesa_stk_requests SET ResultCode=:rc, ResultDesc=:rd, UpdatedAt=NOW() WHERE CheckoutRequestID=:crid');
    $stmt->execute([':rc' => $resultCode, ':rd' => $resultDesc, ':crid' => $checkoutId]);

    // Insert callback details
    $stmt2 = $pdo->prepare('INSERT INTO mpesa_stk_callbacks
        (CheckoutRequestID, ResultCode, ResultDesc, Amount, MpesaReceiptNumber, PhoneNumber, TransactionDate, CreatedAt)
        VALUES (:crid, :rc, :rd, :amount, :receipt, :phone, :txdate, NOW())');
    $stmt2->execute([
        ':crid' => $checkoutId,
        ':rc' => $resultCode,
        ':rd' => $resultDesc,
        ':amount' => $amount,
        ':receipt' => $mpesaReceipt,
        ':phone' => $phone,
        ':txdate' => $txDate
    ]);

    echo json_encode(['status' => 'received', 'checkoutRequestID' => $checkoutId]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
