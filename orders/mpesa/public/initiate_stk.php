<?php
header('Content-Type: application/json');

require __DIR__ . '/../lib/db.php';
require __DIR__ . '/../lib/mpesa.php';

$config = require __DIR__ . '/../env.php';

// Validate inputs
$phone = isset($_POST['phone']) ? preg_replace('/\D+/', '', $_POST['phone']) : '';
$amount = isset($_POST['amount']) ? (int)$_POST['amount'] : 0;
$order_id = $_POST['order_id'] ?? null;

if (!$order_id || $amount < 1 || !preg_match('/^2547\d{8}$/', $phone)) {
    echo json_encode(['ok' => false, 'error' => 'Invalid phone, amount, or order id']);
    exit;
}

try {
    $mpesa = new MPesa($config);
    $accountRef = $config['DARAJA']['ACCOUNT_REFERENCE'] . '-' . date('His');
    $callback = $config['DARAJA']['CALLBACK_URL'];

    $res = $mpesa->stkPush($phone, $amount, $accountRef, $callback);

    // Persist initial request
    $stmt = $pdo->prepare('INSERT INTO mpesa_stk_requests 
        (OrderID, MerchantRequestID, CheckoutRequestID, CustomerMSISDN, Amount, AccountReference, Status, CreatedAt, RawResponse)
        VALUES (:oid, :mrid, :crid, :msisdn, :amount, :acct, :status, NOW(), :raw)');
    $stmt->execute([
        ':oid'   => $order_id,
        ':mrid'  => $res['MerchantRequestID'] ?? null,
        ':crid'  => $res['CheckoutRequestID'] ?? null,
        ':msisdn'=> $phone,
        ':amount'=> $amount,
        ':acct'  => $accountRef,
        ':status'=> $res['ResponseCode'] ?? '0',
        ':raw'   => json_encode($res)
    ]);

    // Debug log
    file_put_contents(__DIR__ . '/../logs/mpesa_debug.log',
        "[".date('Y-m-d H:i:s')."] STK request: ".json_encode($res).PHP_EOL, FILE_APPEND);

    echo json_encode(['ok' => true, 'mpesa' => $res]);
} catch (Exception $e) {
    http_response_code(500);
    file_put_contents(__DIR__ . '/../logs/mpesa_debug.log',
        "[".date('Y-m-d H:i:s')."] ERROR: ".$e->getMessage().PHP_EOL, FILE_APPEND);
    echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
}
