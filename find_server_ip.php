<?php
/**
 * Find your hosting server's IP address
 * Access: https://bpcapital.online/options_trading_platform/find_server_ip.php
 */

// Method 1: Get server IP
$serverIp = $_SERVER['SERVER_ADDR'] ?? 'Unknown';

// Method 2: Get outgoing IP (the IP that Dhan will see)
$ch = curl_init('https://api.ipify.org');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 10);
$outgoingIp = curl_exec($ch);
curl_close($ch);

// Method 3: Alternative IP service
$ch2 = curl_init('https://icanhazip.com');
curl_setopt($ch2, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch2, CURLOPT_TIMEOUT, 10);
$outgoingIp2 = trim(curl_exec($ch2));
curl_close($ch2);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Find Server IP</title>
    <style>
        body { font-family: monospace; padding: 20px; background: #1a1a2e; color: #eee; }
        .card { background: #16213e; padding: 20px; border-radius: 10px; margin: 10px 0; }
        .ip-box { background: #0f3460; padding: 15px; border-radius: 5px; font-size: 24px; text-align: center; margin: 10px 0; }
        .success { color: #10b981; }
        .warning { color: #f59e0b; }
        .info { color: #60a5fa; }
    </style>
</head>
<body>
    <div class="card">
        <h1>🔍 Find Your Server's Outgoing IP</h1>
        
        <h2>This IP must be whitelisted in Dhan Portal</h2>
        
        <div class="ip-box">
            <?php echo $outgoingIp ?: $outgoingIp2; ?>
        </div>
        
        <div class="success">✅ This is the IP address that Dhan API will see from your server</div>
        
        <div class="card">
            <h3>📋 Server Information:</h3>
            <table style="width:100%">
                <tr><td>Server IP (Internal):</td><td><?php echo $serverIp; ?></td></tr>
                <tr><td>Outgoing IP (External):</td><td><strong><?php echo $outgoingIp ?: $outgoingIp2; ?></strong></td></tr>
                <tr><td>Your Office IP:</td><td>106.215.95.104</td></tr>
            </table>
        </div>
        
        <div class="card">
            <h3>⚠️ Important Note:</h3>
            <p>Your office IP (106.215.95.104) is DIFFERENT from your server's outgoing IP.</p>
            <p>You need to whitelist the <strong>SERVER's outgoing IP</strong> in Dhan portal, NOT your office IP.</p>
        </div>
        
        <div class="card">
            <h3>📖 Next Steps:</h3>
            <ol>
                <li>Copy this IP: <strong><?php echo $outgoingIp ?: $outgoingIp2; ?></strong></li>
                <li>Go to <a href="https://web.dhan.co" target="_blank">Dhan Portal</a></li>
                <li>Profile → DhanHQ Trading APIs → Static IP Setting</li>
                <li>Check the box and enter: <strong><?php echo $outgoingIp ?: $outgoingIp2; ?></strong></li>
                <li>Click Save</li>
                <li>Wait 2-3 minutes</li>
                <li>Test again</li>
            </ol>
        </div>
    </div>
</body>
</html>