<?php
/**
 * Get Correct Expiry List - Using POST method
 * Access: https://bpcapital.online/options_trading_platform/get_expiry.php
 */

$clientId = '1100785577';
$accessToken = 'YOUR_ACCESS_TOKEN_HERE';  // Replace with your token

// NIFTY Index
$requestData = [
    "UnderlyingScrip" => 13,      // 13 = NIFTY
    "UnderlyingSeg" => "IDX_I"    // IDX_I for indices
];

$curl = curl_init();
curl_setopt_array($curl, [
    CURLOPT_URL => "https://api.dhan.co/v2/optionchain/expirylist",
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_ENCODING => "",
    CURLOPT_MAXREDIRS => 10,
    CURLOPT_TIMEOUT => 30,
    CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
    CURLOPT_CUSTOMREQUEST => "POST",  // IMPORTANT: POST method, not GET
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

echo "<h1>📅 Correct Expiry Dates for NIFTY</h1>";
echo "<pre>";
echo "HTTP Code: " . $httpCode . "\n";
if ($err) {
    echo "Error: " . $err . "\n";
} else {
    $data = json_decode($response, true);
    echo "Response: " . json_encode($data, JSON_PRETTY_PRINT) . "\n\n";
    
    if (isset($data['data']) && is_array($data['data'])) {
        echo "<h2>✅ Valid Expiry Dates:</h2>";
        echo "<ul>";
        foreach ($data['data'] as $expiry) {
            // Get day of week
            $dayOfWeek = date('l', strtotime($expiry));
            $color = ($dayOfWeek === 'Tuesday') ? 'green' : 'orange';
            echo "<li style='color:$color;'><strong>$expiry</strong> - $dayOfWeek</li>";
        }
        echo "</ul>";
        echo "<p><span style='color:green;'>Green = Tuesday (NIFTY expiry)</span></p>";
    }
}
echo "</pre>";
?>