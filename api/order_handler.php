<?php
/**
 * Order Handler for Multi-User Office Setup
 * All users share same office static IP
 */

require_once '../config/config.php';
require_once '../includes/db.php';
require_once '../includes/auth.php';

header('Content-Type: application/json');

$auth = new Auth();

if (!$auth->isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$user = $auth->getCurrentUser();
$db = Database::getInstance();
$action = $_GET['action'] ?? '';

// Office static IP (configure once)
define('OFFICE_STATIC_IP', '106.215.95.104'); // Replace with your actual office IP

switch ($action) {
    case 'place':
        placeOrder($db, $user);
        break;
    case 'batch':
        placeBatchOrders($db, $user);
        break;
    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
        break;
}

/**
 * Place single order - all users share same office IP
 */
function placeOrder($db, $user) {
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        echo json_encode(['success' => false, 'message' => 'Invalid input']);
        return;
    }
    
    // Get user's Dhan credentials
    $sql = "SELECT dhan_client_id, dhan_access_token FROM users WHERE id = ?";
    $userCreds = $db->fetchOne($sql, [$user['id']], "i");
    
    if (!$userCreds || !$userCreds['dhan_client_id'] || !$userCreds['dhan_access_token']) {
        echo json_encode(['success' => false, 'message' => 'Dhan credentials not configured']);
        return;
    }
    
    // Prepare order payload
    $payload = [
        'dhanClientId' => $userCreds['dhan_client_id'],
        'transactionType' => $input['transaction_type'],
        'exchangeSegment' => 'NSE_FNO',
        'productType' => 'INTRADAY',
        'orderType' => $input['order_type'],
        'validity' => 'DAY',
        'securityId' => $input['security_id'],
        'quantity' => (int)$input['quantity'],
        'price' => $input['price'] ?? 0
    ];
    
    // Send order to Dhan API (coming from office static IP)
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, "https://api.dhan.co/v2/orders");
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'access-token: ' . $userCreds['dhan_access_token'],
        'client-id: ' . $userCreds['dhan_client_id']
    ]);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
    
    // Important: Bind to office IP (if server has multiple IPs)
    curl_setopt($ch, CURLOPT_INTERFACE, OFFICE_STATIC_IP);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);
    
    if ($error) {
        echo json_encode(['success' => false, 'message' => 'cURL error: ' . $error]);
        return;
    }
    
    // Save order to database
    $orderResult = json_decode($response, true);
    $sql = "INSERT INTO orders (user_id, order_id, symbol, quantity, price, order_type, transaction_type, status) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
    $db->insert($sql, [
        $user['id'],
        $orderResult['orderId'] ?? null,
        $input['symbol'],
        $input['quantity'],
        $input['price'] ?? 0,
        $input['order_type'],
        $input['transaction_type'],
        $orderResult['orderStatus'] ?? 'PENDING'
    ], "isssdsss");
    
    echo $response;
}

/**
 * Place batch orders (multiple orders from same user in one request)
 * Useful for strategy legs
 */
function placeBatchOrders($db, $user) {
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input || !isset($input['orders']) || !is_array($input['orders'])) {
        echo json_encode(['success' => false, 'message' => 'Invalid batch orders']);
        return;
    }
    
    $userCreds = $db->fetchOne("SELECT dhan_client_id, dhan_access_token FROM users WHERE id = ?", [$user['id']], "i");
    
    if (!$userCreds) {
        echo json_encode(['success' => false, 'message' => 'User not found']);
        return;
    }
    
    $results = [];
    foreach ($input['orders'] as $order) {
        $payload = [
            'dhanClientId' => $userCreds['dhan_client_id'],
            'transactionType' => $order['transaction_type'],
            'exchangeSegment' => 'NSE_FNO',
            'productType' => 'INTRADAY',
            'orderType' => $order['order_type'],
            'validity' => 'DAY',
            'securityId' => $order['security_id'],
            'quantity' => (int)$order['quantity'],
            'price' => $order['price'] ?? 0
        ];
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, "https://api.dhan.co/v2/orders");
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'access-token: ' . $userCreds['dhan_access_token'],
            'client-id: ' . $userCreds['dhan_client_id']
        ]);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
        curl_setopt($ch, CURLOPT_INTERFACE, OFFICE_STATIC_IP);
        
        $response = curl_exec($ch);
        $results[] = json_decode($response, true);
        curl_close($ch);
        
        // Small delay between orders to avoid rate limits
        usleep(100000); // 0.1 second
    }
    
    echo json_encode(['success' => true, 'orders' => $results]);
}
?>