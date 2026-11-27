<?php
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'message' => 'Method not allowed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$amount = isset($input['amount']) ? (int)round($input['amount']) : 0;
$rawPhone = isset($input['phone']) ? preg_replace('/\D/', '', $input['phone']) : '';
$accountRef = isset($input['account_reference']) && $input['account_reference'] !== ''
    ? preg_replace('/[^A-Za-z0-9_-]/', '', $input['account_reference'])
    : ('TALA-' . time());

if (strlen($rawPhone) === 10 && substr($rawPhone, 0, 1) === '0') {
    $phone = '254' . substr($rawPhone, 1);
} elseif (strlen($rawPhone) === 9) {
    $phone = '254' . $rawPhone;
} else {
    $phone = $rawPhone;
}

if ($amount < 1 || $amount > 250000 || !preg_match('/^254[17]\d{8}$/', $phone)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'message' => 'Invalid amount or Kenyan mobile number']);
    exit;
}

$channelId = 'BP47840';
$apiSecret = 'bp_sk_6d8f90cbe42aa16d9b31138ed2bee8132d499f54f15bd71a'; // Replace with your BluePay API secret ending in 5bd71a

$payload = json_encode([
    'channel_id' => $channelId,
    'phone' => $phone,
    'amount' => $amount,
    'account_reference' => $accountRef
]);

$ch = curl_init('https://bluepay.co.ke/api/stk_push.php');
curl_setopt_array($ch, [
    CURLOPT_POST => true,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT => 30,
    CURLOPT_HTTPHEADER => [
        'Content-Type: application/json',
        'Authorization: Bearer ' . $apiSecret
    ],
    CURLOPT_POSTFIELDS => $payload
]);

$response = curl_exec($ch);
$curlErr = curl_error($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($curlErr) {
    http_response_code(502);
    echo json_encode(['ok' => false, 'message' => 'Connection error: ' . $curlErr]);
    exit;
}

http_response_code($httpCode ?: 200);
echo $response;