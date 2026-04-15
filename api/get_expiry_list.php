<?php
header('Content-Type: application/json');

$clientId = '1100785577';
$accessToken = 'YOUR_ACCESS_TOKEN_HERE';

$input = json_decode(file_get_contents('php://input'), true);

$curl = curl_init();
curl_setopt_array($curl, [
    CURLOPT_URL => "https://api.dhan.co/v2/optionchain/expirylist",
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => json_encode($input),
    CURLOPT_HTTPHEADER => [
        "Content-Type: application/json",
        "access-token: " . $accessToken,
        "client-id: " . $clientId
    ],
]);

$response = curl_exec($curl);
curl_close($curl);

echo $response;
?>