<?php
/**
 * Check Order Setup - Diagnostic Tool
 * Access: https://bpcapital.online/options_trading_platform/check_order_setup.php
 */

require_once 'config/config.php';
require_once 'includes/db.php';
require_once 'includes/auth.php';

$auth = new Auth();
$isLoggedIn = $auth->isLoggedIn();
$user = $isLoggedIn ? $auth->getCurrentUser() : null;
?>

<!DOCTYPE html>
<html>
<head>
    <title>Order Setup Check</title>
    <style>
        body { font-family: monospace; padding: 20px; background: #1a1a2e; color: #eee; }
        .container { max-width: 900px; margin: 0 auto; }
        .card { background: #16213e; padding: 20px; border-radius: 10px; margin: 10px 0; }
        .success { color: #10b981; font-weight: bold; }
        .error { color: #ef4444; font-weight: bold; }
        .warning { color: #f59e0b; font-weight: bold; }
        pre { background: #0f3460; padding: 15px; border-radius: 5px; overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; }
        td { padding: 8px; border-bottom: 1px solid #2d4a6e; }
        .label { font-weight: bold; width: 200px; }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔍 Order Setup Diagnostic Tool</h1>
        
        <!-- Step 1: Check Login Status -->
        <div class="card">
            <h2>Step 1: Login Status</h2>
            <?php if ($isLoggedIn): ?>
                <div class="success">✅ User is logged in: <?php echo htmlspecialchars($user['username']); ?></div>
            <?php else: ?>
                <div class="error">❌ User not logged in. Please login first.</div>
                <a href="login.php" style="color: #10b981;">Go to Login</a>
            <?php endif; ?>
        </div>
        
        <!-- Step 2: Check Dhan Credentials -->
        <div class="card">
            <h2>Step 2: Dhan API Credentials</h2>
            <?php if ($user && $user['dhan_client_id'] && $user['dhan_access_token']): ?>
                <div class="success">✅ Dhan credentials found!</div>
                <table>
                    <tr><td class="label">Client ID:</td><td><?php echo htmlspecialchars($user['dhan_client_id']); ?></td></tr>
                    <tr><td class="label">Access Token:</td><td><?php echo substr($user['dhan_access_token'], 0, 20) . '...'; ?></td></tr>
                </table>
            <?php else: ?>
                <div class="error">❌ Dhan credentials not configured!</div>
                <p>Please go to Settings tab and add your:</p>
                <ul>
                    <li>Dhan Client ID</li>
                    <li>Dhan Access Token</li>
                </ul>
            <?php endif; ?>
        </div>
        
        <!-- Step 3: Check Required Files -->
        <div class="card">
            <h2>Step 3: Required Files Check</h2>
            <?php
            $requiredFiles = [
                'api/place_order_secure.php',
                'api/order_manager.php',
                'api/user_settings.php',
                'includes/StaticIPHandler.php'
            ];
            
            foreach ($requiredFiles as $file) {
                if (file_exists($file)) {
                    echo "<div class='success'>✅ $file exists</div>";
                } else {
                    echo "<div class='error'>❌ $file MISSING</div>";
                }
            }
            ?>
        </div>
        
        <!-- Step 4: Test Dhan API Connection -->
        <div class="card">
            <h2>Step 4: Test Dhan API Connection</h2>
            <button onclick="testConnection()" style="background:#10b981; color:white; border:none; padding:10px 20px; border-radius:5px; cursor:pointer;">
                Test API Connection
            </button>
            <div id="connection-result" style="margin-top:15px;"></div>
        </div>
        
        <!-- Step 5: Test Order Placement -->
        <div class="card">
            <h2>Step 5: Test Order Placement</h2>
            <p><strong>⚠️ Warning:</strong> This will place a REAL order. Use quantity = 1 for testing.</p>
            
            <form id="test-order-form">
                <table>
                    <tr>
                        <td>Security ID:</td>
                        <td><input type="text" id="test-security" value="13" style="padding:5px;"></td>
                        <td>(13 = NIFTY, 25 = BANKNIFTY)</td>
                    </tr>
                    <tr>
                        <td>Transaction:</td>
                        <td>
                            <select id="test-transaction">
                                <option value="BUY">BUY</option>
                                <option value="SELL">SELL</option>
                            </select>
                        </td>
                    </tr>
                    <tr>
                        <td>Order Type:</td>
                        <td>
                            <select id="test-order-type">
                                <option value="MARKET">MARKET</option>
                                <option value="LIMIT">LIMIT</option>
                            </select>
                        </td>
                    </tr>
                    <tr>
                        <td>Quantity:</td>
                        <td><input type="number" id="test-quantity" value="1" style="padding:5px;"></td>
                        <td>(Testing with small quantity)</td>
                    </tr>
                    <tr id="test-price-row" style="display:none;">
                        <td>Price:</td>
                        <td><input type="text" id="test-price" value="0" style="padding:5px;"></td>
                    </tr>
                </table>
                <button type="submit" style="background:#6366f1; color:white; border:none; padding:10px 20px; border-radius:5px; cursor:pointer; margin-top:10px;">
                    Place Test Order
                </button>
            </form>
            <div id="order-result" style="margin-top:15px;"></div>
        </div>
        
        <!-- Step 6: Browser Console Check -->
        <div class="card">
            <h2>Step 6: Browser Console Check</h2>
            <p>Open Developer Tools (F12) → Console tab. Look for errors:</p>
            <pre>
✅ No errors = Good
❌ "Failed to fetch" = API endpoint not found
❌ "401 Unauthorized" = Invalid access token
❌ "Invalid IP" = Static IP not whitelisted
❌ "DH-906" = Missing required fields
            </pre>
        </div>
    </div>
    
    <script>
        // Show/hide price field
        document.getElementById('test-order-type').addEventListener('change', function() {
            const priceRow = document.getElementById('test-price-row');
            priceRow.style.display = this.value === 'LIMIT' ? 'table-row' : 'none';
        });
        
        // Test API connection
        async function testConnection() {
            const resultDiv = document.getElementById('connection-result');
            resultDiv.innerHTML = '<div class="warning">Testing connection...</div>';
            
            try {
                // Test expiry API (doesn't require static IP)
                const response = await fetch('api/dhan_api.php?action=expiry&symbol=NIFTY');
                const data = await response.json();
                
                if (data.success) {
                    resultDiv.innerHTML = `<div class="success">✅ API Connection Working! Found ${data.data.length} expiries.</div>`;
                } else {
                    resultDiv.innerHTML = `<div class="error">❌ API Error: ${data.message || 'Unknown'}</div>`;
                }
            } catch (error) {
                resultDiv.innerHTML = `<div class="error">❌ Connection Failed: ${error.message}</div>`;
            }
        }
        
        // Test order placement
        document.getElementById('test-order-form').addEventListener('submit', async function(e) {
            e.preventDefault();
            
            const orderData = {
                dhanClientId: '<?php echo $user['dhan_client_id'] ?? ''; ?>',
                transactionType: document.getElementById('test-transaction').value,
                exchangeSegment: 'NSE_FNO',
                productType: 'INTRADAY',
                orderType: document.getElementById('test-order-type').value,
                validity: 'DAY',
                securityId: document.getElementById('test-security').value,
                quantity: document.getElementById('test-quantity').value,
                price: document.getElementById('test-order-type').value === 'LIMIT' ? document.getElementById('test-price').value : '0'
            };
            
            const resultDiv = document.getElementById('order-result');
            resultDiv.innerHTML = '<div class="warning">Placing order...</div>';
            
            try {
                const response = await fetch('api/place_order_secure.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(orderData)
                });
                
                const result = await response.json();
                
                if (result.success) {
                    resultDiv.innerHTML = `<div class="success">✅ Order Placed! Order ID: ${result.order_id}<br>Status: ${result.status}<br>Local IP: ${result.local_ip}<br>Configured IP: ${result.configured_ip}</div>`;
                } else {
                    resultDiv.innerHTML = `<div class="error">❌ Order Failed!<br>Error: ${result.message}<br>Local IP: ${result.local_ip || 'Unknown'}<br>Configured IP: ${result.configured_ip || 'Unknown'}</div>`;
                    
                    if (result.message.includes('IP')) {
                        resultDiv.innerHTML += '<div class="warning">⚠️ Static IP issue! Make sure your IP is whitelisted in Dhan portal.</div>';
                    }
                }
            } catch (error) {
                resultDiv.innerHTML = `<div class="error">❌ Network Error: ${error.message}</div>`;
            }
        });
    </script>
</body>
</html>