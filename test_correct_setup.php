<?php
$clientId = '1100785577';
$accessToken = 'eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzUxMiJ9.eyJwX2lwIjoiIiwic19pcCI6IiIsImlzcyI6ImRoYW4iLCJwYXJ0bmVySWQiOiIiLCJleHAiOjE3NzU1MzUxMzIsImlhdCI6MTc3NTQ0ODczMiwidG9rZW5Db25zdW1lclR5cGUiOiJTRUxGIiwid2ViaG9va1VybCI6Imh0dHBzOi8vYnBjYXBpdGFsLm9ubGluZS9vcHRpb25zX3RyYWRpbmdfcGxhdGZvcm0vIiwiZGhhbkNsaWVudElkIjoiMTEwMDc4NTU3NyJ9.aSbgpG6P4YMxSKOe09MTgEWRITnGiFTAcG0qp3yhFUFAX6o3xECEWoQ8WnKc1SJ3nZU0o2pap4XZ9REXc5ET7A';  // ← Replace with token from Step 1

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

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

echo "HTTP Code: " . $httpCode . "\n";
echo "Response: " . $response . "\n";
?>