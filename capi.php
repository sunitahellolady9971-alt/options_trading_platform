<?php

$url = "https://api.dhan.co/v2/orders";

$accessToken = "eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzUxMiJ9.eyJwX2lwIjoiIiwic19pcCI6IiIsImlzcyI6ImRoYW4iLCJwYXJ0bmVySWQiOiIiLCJleHAiOjE3NzU1MzUxMzIsImlhdCI6MTc3NTQ0ODczMiwidG9rZW5Db25zdW1lclR5cGUiOiJTRUxGIiwid2ViaG9va1VybCI6Imh0dHBzOi8vYnBjYXBpdGFsLm9ubGluZS9vcHRpb25zX3RyYWRpbmdfcGxhdGZvcm0vIiwiZGhhbkNsaWVudElkIjoiMTEwMDc4NTU3NyJ9.aSbgpG6P4YMxSKOe09MTgEWRITnGiFTAcG0qp3yhFUFAX6o3xECEWoQ8WnKc1SJ3nZU0o2pap4XZ9REXc5ET7A";

$data = [
    "dhanClientId" => "1100785577",
    "correlationId" => "order123",
    "transactionType" => "BUY",
    "exchangeSegment" => "NSE_EQ",
    "productType" => "INTRADAY",
    "orderType" => "MARKET",
    "validity" => "DAY",
    "securityId" => "11536",
    "quantity" => 5
];

$headers = [
    "Content-Type: application/json",
    "access-token: $accessToken"
];

$ch = curl_init($url);

curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

$response = curl_exec($ch);

if (curl_errno($ch)) {
    echo "Error: " . curl_error($ch);
} else {
    echo "Response: " . $response;
}

curl_close($ch);
?>