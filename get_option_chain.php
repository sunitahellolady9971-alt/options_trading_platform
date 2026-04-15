<?php
/**
 * Get Option Chain - Correct Format
 * Access: https://bpcapital.online/options_trading_platform/get_option_chain.php
 */

$clientId = '1100785577';
$accessToken = 'YOUR_ACCESS_TOKEN_HERE';

// IMPORTANT: Use a VALID expiry date (must be a Tuesday for NIFTY)
// Example: "2026-04-14" is a Tuesday
$expiryDate = "2026-04-14";  // ← Change to a valid Tuesday expiry

$requestData = [
    "UnderlyingScrip" => 13,      // 13 = NIFTY
    "UnderlyingSeg" => "IDX_I",   // IDX_I for indices
    "Expiry" => $expiryDate        // Must be valid expiry from expirylist
];

$curl = curl_init();
curl_setopt_array($curl, [
    CURLOPT_URL => "https://api.dhan.co/v2/optionchain",
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_ENCODING => "",
    CURLOPT_MAXREDIRS => 10,
    CURLOPT_TIMEOUT => 30,
    CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
    CURLOPT_CUSTOMREQUEST => "POST",
    CURLOPT_POSTFIELDS => json_encode($requestData),
    CURLOPT_HTTPHEADER => [
        "Accept: application/json",
        "Content-Type: application/json",
        "access-token: " . $accessToken,
        "client-id: " . $clientId
    ],
]);

$response = curl_exec($curl);
$err = curl_error($curl);
$httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
curl_close($curl);

echo "<h1>📊 Option Chain for $expiryDate</h1>";
echo "<pre>";
echo "HTTP Code: " . $httpCode . "\n";
if ($err) {
    echo "Error: " . $err . "\n";
} else {
    $data = json_decode($response, true);
    echo "Response: " . json_encode($data, JSON_PRETTY_PRINT) . "\n";
}
echo "</pre>";
?>