<?php
/**
 * Final Test - After IP Whitelisted
 * Access: https://bpcapital.online/options_trading_platform/final_test.php
 */

$clientId = '1100785577';
$accessToken = 'eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzUxMiJ9.eyJwX2lwIjoiIiwic19pcCI6IiIsImlzcyI6ImRoYW4iLCJwYXJ0bmVySWQiOiIiLCJleHAiOjE3NzU1MzUxMzIsImlhdCI6MTc3NTQ0ODczMiwidG9rZW5Db25zdW1lclR5cGUiOiJTRUxGIiwid2ViaG9va1VybCI6Imh0dHBzOi8vYnBjYXBpdGFsLm9ubGluZS9vcHRpb25zX3RyYWRpbmdfcGxhdGZvcm0vIiwiZGhhbkNsaWVudElkIjoiMTEwMDc4NTU3NyJ9.aSbgpG6P4YMxSKOe09MTgEWRITnGiFTAcG0qp3yhFUFAX6o3xECEWoQ8WnKc1SJ3nZU0o2pap4XZ9REXc5ET7A';

$orderData = [
    'dhanClientId' => $clientId,
    'transactionType' => 'BUY',
    'exchangeSegment' => 'NSE_FNO',
    'productType' => 'INTRADAY',
    'orderType' => 'MARKET',
    'validity' => 'DAY',
    'securityId' => '13',
    'quantity' => '1',
    'price' => '0'
];

echo "<h1>📡 Final Order Test</h1>";
echo "<p>Server IP (whitelisted): <strong>184.168.115.88</strong></p>";
echo "<pre>Order: " . json_encode($orderData, JSON_PRETTY_PRINT) . "</pre>";

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, 'https://api.dhan.co/v2/orders');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Content-Type: application/json',
    'access-token: ' . $accessToken,
    'Accept: application/json'
]);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($orderData));
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
curl_setopt($ch, CURLOPT_TIMEOUT, 30);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curlError = curl_error($ch);
curl_close($ch);

echo "<h2>📋 Response:</h2>";
echo "<pre>";
echo "HTTP Code: " . $httpCode . "\n";
if ($curlError) {
    echo "cURL Error: " . $curlError . "\n";
}
echo "Response: " . $response . "\n";
echo "</pre>";

$result = json_decode($response, true);
if ($httpCode >= 200 && $httpCode < 300) {
    echo "<div style='background:#d1fae5; color:#065f46; padding:15px; border-radius:8px; margin-top:10px;'>";
    echo "✅ <strong>SUCCESS! Order Placed!</strong><br>";
    echo "Order ID: " . ($result['orderId'] ?? 'N/A') . "<br>";
    echo "Status: " . ($result['orderStatus'] ?? 'N/A');
    echo "</div>";
} else {
    echo "<div style='background:#fee2e2; color:#991b1b; padding:15px; border-radius:8px; margin-top:10px;'>";
    echo "❌ <strong>Order Failed</strong><br>";
    echo "Error: " . ($result['errorMessage'] ?? $result['message'] ?? 'Unknown error') . "<br>";
    if (isset($result['errorCode'])) {
        echo "Error Code: " . $result['errorCode'] . "<br>";
    }
    echo "</div>";
}
?>