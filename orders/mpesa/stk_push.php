<?php
// stk_push.php
header('Content-Type: application/json');

// ✅ Safaricom Config
$consumerKey    = "XT7jbFbpUeG0EzBJoT4yHCd70gnivoeqCAf2Ao4dI7aCJQUW";
$consumerSecret = "hfuESnzGCAYJJIgjL6JYeUhNt2UASl4S32soGhT2fk2LhmvEt0bGga6QmxACtZXu";
$shortCode      = "174379"; 
$passkey        = "bfb279f9aa9bdbcf158e97dd71a467cd2e0c893059b10f78e6b72ada1ed2c919";
$callbackURL    = "https://d95d6d0a76dd.ngrok-free.app/gas_web/orders/mpesa/callback.php";

// ✅ Database connection
$conn = new mysqli("localhost", "root", "", "php_gas_order");
if ($conn->connect_error) {
    echo json_encode(["ok" => false, "error" => "DB connection failed"]);
    exit;
}

extract($_POST);
// ✅ Only handle POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(["ok"=>false, "error"=>"Invalid request method"]);
    exit;
}

// ✅ Capture input
if (isset($_POST['phone']) || isset($_POST['amount']) || isset($_POST['order_id'])) {
    $phone = $_POST['phone'];
    $amount = $_POST['amount'];
    $order_id = $_POST['order_id'];
    
}

// ✅ Input validation
if (empty($phone) || empty($amount) || empty($order_id)) {
    echo json_encode(["ok"=>false, "error"=>"Missing required parameters"]);
    exit;
}

// Format phone (replace 07.. with 2547..)
$phone = preg_replace('/^0/', '254', $phone);

// Strict validation (must be 12 digits and start with 2547)
if (!preg_match('/^2547\d{8}$/', $phone)) {
    echo json_encode(["ok"=>false, "error"=>"Invalid phone number format. Use 2547XXXXXXXX"]);
    exit;
}

// ✅ Get access token
$credentials = base64_encode($consumerKey . ":" . $consumerSecret);
$ch = curl_init("https://sandbox.safaricom.co.ke/oauth/v1/generate?grant_type=client_credentials");
curl_setopt($ch, CURLOPT_HTTPHEADER, ["Authorization: Basic " . $credentials]);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
$response = curl_exec($ch);

if (curl_errno($ch)) {
    echo json_encode(["ok"=>false, "error"=>"cURL Error: " . curl_error($ch)]);
    exit;
}
curl_close($ch);

$accessToken = json_decode($response)->access_token ?? null;
if (!$accessToken) {
    echo json_encode(["ok"=>false, "error"=>"Failed to generate access token", "raw"=>$response]);
    exit;
}

// ✅ Build STK push request
$timestamp = date("YmdHis");
$password  = base64_encode($shortCode . $passkey . $timestamp);

$stkPayload = [
    "BusinessShortCode" => $shortCode,
    "Password" => $password,
    "Timestamp" => $timestamp,
    "TransactionType" => "CustomerPayBillOnline",
    "Amount" => (int)$amount,
    "PartyA" => $phone,
    "PartyB" => $shortCode,
    "PhoneNumber" => $phone,
    "CallBackURL" => $callbackURL,
    "AccountReference" => "Order_" . $order_id,
    "TransactionDesc" => "Payment for order #" . $order_id
];

$ch = curl_init("https://sandbox.safaricom.co.ke/mpesa/stkpush/v1/processrequest");
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    "Content-Type: application/json",
    "Authorization: Bearer " . $accessToken
]);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($stkPayload));
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
$response = curl_exec($ch);

if (curl_errno($ch)) {
    echo json_encode(["ok"=>false, "error"=>"cURL Error: " . curl_error($ch)]);
    exit;
}
curl_close($ch);

$result = json_decode($response, true);
file_put_contents("stk_debug.log", $response . PHP_EOL, FILE_APPEND);

// ✅ Save to DB
$stmt = $conn->prepare("INSERT INTO mpesa_requests (order_id, phone, amount, response_raw, status, created_at) VALUES (?, ?, ?, ?, ?, NOW())");
$status = (isset($result['ResponseCode']) && $result['ResponseCode']=="0") ? 'Pending' : 'Failed';
$raw    = $response;
$stmt->bind_param("sssss", $order_id, $phone, $amount, $raw, $status);
$stmt->execute();
$stmt->close();

// ✅ Response back to frontend
if (isset($result['ResponseCode']) && $result['ResponseCode']=="0") {
    echo json_encode(["ok"=>true, "message"=>"STK Push sent. Awaiting user input on phone."]);
} else {
    echo json_encode(["ok"=>false, "error"=>"STK push failed", "safaricom_response"=>$result]);
}
