<?php
// callback.php

header("Content-Type: application/json");

// ✅ DB connection
$conn = new mysqli("localhost", "root", "", "ecommerce_db");
if ($conn->connect_error) {
    error_log("DB connection failed: " . $conn->connect_error);
    http_response_code(500);
    exit;
}

// ✅ Get Safaricom callback JSON
$callbackJSON = file_get_contents('php://input');
$data = json_decode($callbackJSON, true);

// Log raw data
file_put_contents("callback_log.txt", date("Y-m-d H:i:s") . " => " . $callbackJSON . "\n\n", FILE_APPEND);

if (!isset($data['Body']['stkCallback'])) {
    echo json_encode(["ResultCode" => 1, "ResultDesc" => "Invalid callback"]);
    exit;
}

$stkCallback = $data['Body']['stkCallback'];
$resultCode  = $stkCallback['ResultCode'];
$resultDesc  = $stkCallback['ResultDesc'];
$checkoutId  = $stkCallback['CheckoutRequestID'];

// Default values
$mpesaReceipt = null;
$amountPaid   = null;
$phone        = null;

if ($resultCode == 0) {
    $meta = $stkCallback['CallbackMetadata']['Item'];
    foreach ($meta as $item) {
        if ($item['Name'] == "MpesaReceiptNumber") $mpesaReceipt = $item['Value'];
        if ($item['Name'] == "Amount") $amountPaid = $item['Value'];
        if ($item['Name'] == "PhoneNumber") $phone = $item['Value'];
    }

    // ✅ Update mpesa_requests
    $stmt = $conn->prepare("UPDATE mpesa_requests SET status='Paid', mpesa_receipt=?, amount=?, phone=? WHERE response_raw LIKE ?");
    $like = "%" . $checkoutId . "%";
    $stmt->bind_param("sdss", $mpesaReceipt, $amountPaid, $phone, $like);
    $stmt->execute();
    $stmt->close();

    // ✅ Get the related order_id
    $res = $conn->query("SELECT order_id FROM mpesa_requests WHERE response_raw LIKE '%" . $conn->real_escape_string($checkoutId) . "%' LIMIT 1");
    if ($res && $res->num_rows > 0) {
        $order = $res->fetch_assoc();
        $orderId = $order['order_id'];

        // ✅ Update order_list
        $stmt2 = $conn->prepare("UPDATE order_list SET status=1, payment_status='Paid', mpesa_receipt=?, amount_paid=? WHERE id=?");
        $stmt2->bind_param("sdi", $mpesaReceipt, $amountPaid, $orderId);
        $stmt2->execute();
        $stmt2->close();
    }

} else {
    // ❌ Payment failed → mark in mpesa_requests
    $stmt = $conn->prepare("UPDATE mpesa_requests SET status='Failed', response_raw=CONCAT(response_raw, ?) WHERE response_raw LIKE ?");
    $extra = " | Callback: " . $resultDesc;
    $like  = "%" . $checkoutId . "%";
    $stmt->bind_param("ss", $extra, $like);
    $stmt->execute();
    $stmt->close();
}

echo json_encode(["ResultCode" => 0, "ResultDesc" => "Callback received successfully"]);
