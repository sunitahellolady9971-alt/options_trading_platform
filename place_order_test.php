<?php
/**
 * Direct Order Placement - No Postman Required
 * Access: https://bpcapital.online/options_trading_platform/place_order_test.php
 */

// Your Dhan credentials
$clientId = '1100785577';
$accessToken = 'eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzUxMiJ9.eyJwX2lwIjoiIiwic19pcCI6IiIsImlzcyI6ImRoYW4iLCJwYXJ0bmVySWQiOiIiLCJleHAiOjE3NzU1MzUxMzIsImlhdCI6MTc3NTQ0ODczMiwidG9rZW5Db25zdW1lclR5cGUiOiJTRUxGIiwid2ViaG9va1VybCI6Imh0dHBzOi8vYnBjYXBpdGFsLm9ubGluZS9vcHRpb25zX3RyYWRpbmdfcGxhdGZvcm0vIiwiZGhhbkNsaWVudElkIjoiMTEwMDc4NTU3NyJ9.aSbgpG6P4YMxSKOe09MTgEWRITnGiFTAcG0qp3yhFUFAX6o3xECEWoQ8WnKc1SJ3nZU0o2pap4XZ9REXc5ET7A';

// Order details
$orderData = [
    'dhanClientId' => $clientId,
    'transactionType' => 'BUY',
    'exchangeSegment' => 'NSE_FNO',
    'productType' => 'INTRADAY',
    'orderType' => 'MARKET',
    'validity' => 'DAY',
    'securityId' => '13',
    'quantity' => '75',
    'price' => '0'
];

// Make API call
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
$error = curl_error($ch);
curl_close($ch);

?>

<!DOCTYPE html>
<html>
<head>
    <title>Place Order Test</title>
    <style>
        body { font-family: monospace; padding: 20px; background: #1a1a2e; color: #eee; }
        .container { max-width: 800px; margin: 0 auto; }
        .card { background: #16213e; padding: 20px; border-radius: 10px; margin: 10px 0; }
        .success { color: #10b981; }
        .error { color: #ef4444; }
        pre { background: #0f3460; padding: 15px; border-radius: 5px; overflow-x: auto; }
        button { background: #10b981; color: white; border: none; padding: 10px 20px; border-radius: 5px; cursor: pointer; font-size: 16px; }
        button:hover { background: #059669; }
        input, select { padding: 8px; margin: 5px; border-radius: 5px; border: none; }
    </style>
</head>
<body>
    <div class="container">
        <h1>🚀 Place Order Directly</h1>
        
        <?php if ($response): ?>
        <div class="card">
            <h2>📋 API Response</h2>
            <pre><?php echo htmlspecialchars($response); ?></pre>
            
            <?php 
            $result = json_decode($response, true);
            if ($httpCode >= 200 && $httpCode < 300): ?>
                <div class="success">✅ Order Placed Successfully! Order ID: <?php echo $result['orderId'] ?? 'N/A'; ?></div>
            <?php else: ?>
                <div class="error">❌ Error: <?php echo $result['errorMessage'] ?? $response; ?></div>
            <?php endif; ?>
        </div>
        <?php endif; ?>
        
        <div class="card">
            <h2>📝 Place New Order</h2>
            <form method="POST" action="">
                <div>
                    <label>Security ID:</label>
                    <input type="text" name="security_id" value="13" required>
                    <small>(13 = NIFTY, 25 = BANKNIFTY)</small>
                </div>
                <div>
                    <label>Transaction Type:</label>
                    <select name="transaction_type">
                        <option value="BUY">BUY</option>
                        <option value="SELL">SELL</option>
                    </select>
                </div>
                <div>
                    <label>Order Type:</label>
                    <select name="order_type" id="order_type">
                        <option value="MARKET">MARKET</option>
                        <option value="LIMIT">LIMIT</option>
                    </select>
                </div>
                <div>
                    <label>Quantity:</label>
                    <input type="number" name="quantity" value="75" required>
                    <small>(NIFTY lot size = 75)</small>
                </div>
                <div id="price_field" style="display:none;">
                    <label>Price (for LIMIT orders):</label>
                    <input type="text" name="price" value="0">
                </div>
                <div>
                    <label>Product Type:</label>
                    <select name="product_type">
                        <option value="INTRADAY">INTRADAY</option>
                        <option value="CNC">CNC</option>
                    </select>
                </div>
                <button type="submit" name="place_order">Place Order</button>
            </form>
        </div>
    </div>
    
    <script>
        document.getElementById('order_type').addEventListener('change', function() {
            const priceField = document.getElementById('price_field');
            priceField.style.display = this.value === 'LIMIT' ? 'block' : 'none';
        });
    </script>
    
    <?php
    // Process form submission
    if (isset($_POST['place_order'])) {
        $orderData = [
            'dhanClientId' => $clientId,
            'transactionType' => $_POST['transaction_type'],
            'exchangeSegment' => 'NSE_FNO',
            'productType' => $_POST['product_type'],
            'orderType' => $_POST['order_type'],
            'validity' => 'DAY',
            'securityId' => $_POST['security_id'],
            'quantity' => $_POST['quantity'],
            'price' => $_POST['order_type'] == 'LIMIT' ? $_POST['price'] : '0'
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
        
        echo '<div class="card"><h2>📋 Order Result</h2><pre>' . htmlspecialchars($response) . '</pre>';
        $result = json_decode($response, true);
        if ($httpCode >= 200 && $httpCode < 300) {
            echo '<div class="success">✅ Order Placed! Order ID: ' . ($result['orderId'] ?? 'N/A') . '</div>';
        } else {
            echo '<div class="error">❌ Error: ' . ($result['errorMessage'] ?? $response) . '</div>';
        }
        echo '</div>';
    }
    ?>
</body>
</html>