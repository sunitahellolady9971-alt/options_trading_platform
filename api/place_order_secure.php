<?php
/**
 * Secure Order Placement API - For Shared Hosting
 * No IP binding - uses server's default IP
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
$input = json_decode(file_get_contents('php://input'), true);

if (!$input) {
    echo json_encode(['success' => false, 'message' => 'Invalid input']);
    exit;
}

// Get user's Dhan credentials
$sql = "SELECT dhan_client_id, dhan_access_token FROM users WHERE id = ?";
$userCreds = $db->fetchOne($sql, [$user['id']], "i");

if (!$userCreds || !$userCreds['dhan_client_id'] || !$userCreds['dhan_access_token']) {
    echo json_encode(['success' => false, 'message' => 'Dhan credentials not configured. Please add in Settings tab.']);
    exit;
}

// Prepare order payload
$payload = [
    'dhanClientId' => $userCreds['dhan_client_id'],
    'transactionType' => $input['transactionType'] ?? $input['transaction_type'],
    'exchangeSegment' => 'NSE_FNO',
    'productType' => 'INTRADAY',
    'orderType' => $input['orderType'] ?? $input['order_type'],
    'validity' => 'DAY',
    'securityId' => $input['securityId'] ?? $input['security_id'],
    'quantity' => (string)($input['quantity'] ?? 1),
    'price' => (string)($input['price'] ?? 0)
];

// For LIMIT orders, price is required
if ($payload['orderType'] === 'LIMIT' && $payload['price'] <= 0) {
    echo json_encode(['success' => false, 'message' => 'Price required for LIMIT orders']);
    exit;
}

// Make API call - NO IP BINDING (let server use default IP)
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, 'https://api.dhan.co/v2/orders');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Content-Type: application/json',
    'access-token: ' . $userCreds['dhan_access_token'],
    'Accept: application/json'
]);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
curl_setopt($ch, CURLOPT_TIMEOUT, 30);

// IMPORTANT: Do NOT use CURLOPT_INTERFACE on shared hosting
// It causes "bind failed with errno 99" error

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curlError = curl_error($ch);
curl_close($ch);

if ($curlError) {
    echo json_encode([
        'success' => false,
        'message' => 'cURL Error: ' . $curlError
    ]);
    exit;
}

$responseData = json_decode($response, true);

if ($httpCode >= 200 && $httpCode < 300) {
    // Save order to database
    $sql = "INSERT INTO orders (user_id, order_id, symbol, quantity, price, order_type, transaction_type, status) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
    $db->insert($sql, [
        $user['id'],
        $responseData['orderId'] ?? null,
        $payload['securityId'],
        $payload['quantity'],
        $payload['price'],
        $payload['orderType'],
        $payload['transactionType'],
        $responseData['orderStatus'] ?? 'PENDING'
    ], "isssdsss");
    
    echo json_encode([
        'success' => true,
        'message' => 'Order placed successfully',
        'order_id' => $responseData['orderId'] ?? null,
        'status' => $responseData['orderStatus'] ?? 'PENDING'
    ]);
} else {
    echo json_encode([
        'success' => false,
        'message' => $responseData['errorMessage'] ?? $responseData['message'] ?? 'Order placement failed',
        'error_code' => $responseData['errorCode'] ?? null,
        'http_code' => $httpCode
    ]);
}
?>