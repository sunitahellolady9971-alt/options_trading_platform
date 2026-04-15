<?php
// Your Dhan credentials
$clientId = '1100785577';
$accessToken = 'eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzUxMiJ9.eyJwX2lwIjoiIiwic19pcCI6IiIsImlzcyI6ImRoYW4iLCJwYXJ0bmVySWQiOiIiLCJleHAiOjE3NzU1MzUxMzIsImlhdCI6MTc3NTQ0ODczMiwidG9rZW5Db25zdW1lclR5cGUiOiJTRUxGIiwid2ViaG9va1VybCI6Imh0dHBzOi8vYnBjYXBpdGFsLm9ubGluZS9vcHRpb25zX3RyYWRpbmdfcGxhdGZvcm0vIiwiZGhhbkNsaWVudElkIjoiMTEwMDc4NTU3NyJ9.aSbgpG6P4YMxSKOe09MTgEWRITnGiFTAcG0qp3yhFUFAX6o3xECEWoQ8WnKc1SJ3nZU0o2pap4XZ9REXc5ET7A';  // Replace with your actual token

// Order details
$orderData = [
    'dhanClientId' => $clientId,
    'transactionType' => 'BUY',           // BUY or SELL
    'exchangeSegment' => 'NSE_FNO',       // NSE_FNO for F&O, NSE_EQ for equity
    'productType' => 'INTRADAY',          // INTRADAY, CNC, MARGIN
    'orderType' => 'MARKET',              // MARKET, LIMIT, STOP_LOSS
    'validity' => 'DAY',                  // DAY, IOC
    'securityId' => '13',                 // 13 = NIFTY, 25 = BANKNIFTY
    'quantity' => 75,                     // NIFTY lot size is 75
    'price' => 0                          // 0 for MARKET orders
];

$curl = curl_init();
curl_setopt_array($curl, [
    CURLOPT_URL => "https://api.dhan.co/v2/orders",
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_ENCODING => "",
    CURLOPT_MAXREDIRS => 10,
    CURLOPT_TIMEOUT => 30,
    CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
    CURLOPT_CUSTOMREQUEST => "POST",
    CURLOPT_POSTFIELDS => json_encode($orderData),
    CURLOPT_HTTPHEADER => [
        "Accept: application/json",
        "Content-Type: application/json",
        "access-token: " . $accessToken
    ],
]);

$response = curl_exec($curl);
$err = curl_error($curl);
$httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
curl_close($curl);

if ($err) {
    echo "cURL Error: " . $err;
} else {
    echo "HTTP Code: " . $httpCode . "\n";
    echo "Response: " . $response . "\n";
    
    $result = json_decode($response, true);
    if ($httpCode >= 200 && $httpCode < 300) {
        echo "\n✅ ORDER PLACED SUCCESSFULLY!\n";
        echo "Order ID: " . ($result['orderId'] ?? 'N/A') . "\n";
    } else {
        echo "\n❌ ORDER FAILED!\n";
        echo "Error: " . ($result['errorMessage'] ?? 'Unknown error') . "\n";
    }
}
?>