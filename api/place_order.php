<?php
/**
 * Dhan Order API Integration - Complete Working Code
 * Place orders from your website to Dhan
 */

require_once '../config/config.php';
require_once '../includes/db.php';
require_once '../includes/auth.php';

header('Content-Type: application/json');

$auth = new Auth();

// Check if user is logged in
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
    echo json_encode(['success' => false, 'message' => 'Dhan credentials not configured. Please add in Settings.']);
    exit;
}

// Get the security ID for the symbol
$securityId = getSecurityId($input['symbol'], $input['exchange'] ?? 'NSE_FNO');

// Prepare order payload as per Dhan API spec [citation:1]
$payload = [
    'dhanClientId' => $userCreds['dhan_client_id'],
    'transactionType' => $input['transaction_type'], // BUY or SELL
    'exchangeSegment' => $input['exchange_segment'] ?? 'NSE_FNO', // NSE_EQ, NSE_FNO, MCX
    'productType' => $input['product_type'] ?? 'INTRADAY', // CNC, INTRADAY, MARGIN, MTF
    'orderType' => $input['order_type'], // MARKET, LIMIT, STOP_LOSS, STOP_LOSS_MARKET
    'validity' => $input['validity'] ?? 'DAY', // DAY, IOC
    'securityId' => $securityId,
    'quantity' => (int)$input['quantity'],
    'disclosedQuantity' => $input['disclosed_quantity'] ?? 0,
    'price' => (float)($input['price'] ?? 0),
    'triggerPrice' => (float)($input['trigger_price'] ?? 0),
    'afterMarketOrder' => $input['after_market'] ?? false,
    'amoTime' => $input['amo_time'] ?? ''
];

// Validate based on order type
if ($payload['orderType'] === 'LIMIT' && $payload['price'] <= 0) {
    echo json_encode(['success' => false, 'message' => 'Price required for LIMIT orders']);
    exit;
}

if (($payload['orderType'] === 'STOP_LOSS' || $payload['orderType'] === 'STOP_LOSS_MARKET') && $payload['triggerPrice'] <= 0) {
    echo json_encode(['success' => false, 'message' => 'Trigger price required for STOP LOSS orders']);
    exit;
}

// Make API call to Dhan
$result = placeDhanOrder($payload, $userCreds['dhan_access_token']);

// Save order to database
if ($result['success']) {
    $sql = "INSERT INTO orders (user_id, order_id, symbol, quantity, price, order_type, transaction_type, status, exchange_order_id) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
    $db->insert($sql, [
        $user['id'],
        $result['order_id'],
        $input['symbol'],
        $input['quantity'],
        $input['price'] ?? 0,
        $input['order_type'],
        $input['transaction_type'],
        $result['status'],
        $result['order_id']
    ], "isssdssss");
}

echo json_encode($result);

/**
 * Place order with Dhan API
 */
function placeDhanOrder($payload, $accessToken) {
    $ch = curl_init();
    
    curl_setopt($ch, CURLOPT_URL, "https://api.dhan.co/v2/orders");
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'access-token: ' . $accessToken,
        'Accept: application/json'
    ]);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
    
    // IMPORTANT: Bind to office static IP [citation:7]
    // This ensures the request comes from whitelisted IP
    curl_setopt($ch, CURLOPT_INTERFACE, OFFICE_STATIC_IP); // Define in config.php
    
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    
    curl_close($ch);
    
    if ($curlError) {
        return [
            'success' => false,
            'message' => 'cURL Error: ' . $curlError
        ];
    }
    
    $responseData = json_decode($response, true);
    
    if ($httpCode >= 200 && $httpCode < 300) {
        return [
            'success' => true,
            'message' => 'Order placed successfully',
            'order_id' => $responseData['orderId'] ?? null,
            'status' => $responseData['orderStatus'] ?? 'PENDING',
            'data' => $responseData
        ];
    } else {
        return [
            'success' => false,
            'message' => $responseData['errorMessage'] ?? 'Order placement failed',
            'error_code' => $responseData['errorCode'] ?? null,
            'http_code' => $httpCode
        ];
    }
}

/**
 * Get security ID for symbol (you need to map this)
 * For options: Format is like "NIFTY24A1019800CE"
 */
function getSecurityId($symbol, $exchange) {
    // This mapping should be maintained in your database
    // For now, return the symbol as is or fetch from your mapping table
    
    $map = [
        'NIFTY' => '13',
        'BANKNIFTY' => '25',
        // Add more mappings
    ];
    
    return $map[$symbol] ?? $symbol;
}
?>