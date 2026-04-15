<?php
/**
 * Check if credentials are saved
 * Access: https://bpcapital.online/options_trading_platform/check_credentials.php
 */

require_once 'config/config.php';
require_once 'includes/db.php';
require_once 'includes/auth.php';

$auth = new Auth();

if (!$auth->isLoggedIn()) {
    echo "Please login first: <a href='login.php'>Login</a>";
    exit;
}

$user = $auth->getCurrentUser();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Check Credentials</title>
    <style>
        body { font-family: monospace; padding: 20px; background: #1a1a2e; color: #eee; }
        .card { background: #16213e; padding: 20px; border-radius: 10px; margin: 10px 0; }
        .success { color: #10b981; }
        .error { color: #ef4444; }
        pre { background: #0f3460; padding: 10px; border-radius: 5px; }
    </style>
</head>
<body>
    <div class="card">
        <h2>Credentials Status</h2>
        <pre>
User ID: <?php echo $user['id']; ?>
Username: <?php echo $user['username']; ?>
Client ID: <?php echo $user['dhan_client_id'] ?: 'NOT SET'; ?>
Access Token: <?php echo $user['dhan_access_token'] ? substr($user['dhan_access_token'], 0, 50) . '...' : 'NOT SET'; ?>
        </pre>
        
        <?php if ($user['dhan_client_id'] && $user['dhan_access_token']): ?>
            <div class="success">✅ Credentials are properly configured!</div>
            <br>
            <a href="dashboard.php" style="color:#10b981;">Go to Dashboard →</a>
        <?php else: ?>
            <div class="error">❌ Credentials are NOT configured!</div>
            <a href="add_credentials.php" style="color:#f59e0b;">Click here to add credentials →</a>
        <?php endif; ?>
    </div>
</body>
</html>