<?php
/**
 * Order handling API endpoint
 */

require_once '../config/config.php';
require_once '../includes/db.php';
require_once '../includes/auth.php';
require_once 'dhan_api.php';

// Set headers for API
header('Content-Type: application/json');

// Initialize authentication
$auth = new Auth();

// Check if user is logged in
if (!$auth->isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit;
}

// Get request method
$method = $_SERVER['REQUEST_METHOD'];

// Get current user
$user = $auth->getCurrentUser();

// Initialize Dhan API with user credentials
$dhanAPI = new DhanAPI($user['dhan_client_id'], $user['dhan_access_token']);

switch ($method) {
    case 'POST':
        placeOrder($dhanAPI, $user);
        break;
    case 'GET':
        getOrders();
        break;
    default:
        echo json_encode(['success' => false, 'message' => 'Invalid request method']);
        break;
}

/**
 * Place a new order
 */
function placeOrder($dhanAPI, $user) {
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        echo json_encode(['success' => false, 'message' => 'Invalid input data']);
        return;
    }
    
    // Validate required fields
    $required = ['symbol', 'quantity', 'order_type', 'transaction_type'];
    foreach ($required as $field) {
        if (!isset($input[$field]) || empty($input[$field])) {
            echo json_encode(['success' => false, 'message' => "Missing field: $field"]);
            return;
        }
    }
    
    // Prepare order data
    $orderData = [
        'symbol' => $input['symbol'],
        'quantity' => $input['quantity'],
        'order_type' => $input['order_type'],
        'transaction_type' => $input['transaction_type'],
        'product_type' => $input['product_type'] ?? 'INTRADAY',
        'validity' => $input['validity'] ?? 'DAY',
        'price' => $input['price'] ?? 0
    ];
    
    // Place order via Dhan API
    $result = $dhanAPI->placeOrder($orderData);
    
    if ($result['success']) {
        // Save order to database
        $db = Database::getInstance();
        $sql = "INSERT INTO orders (user_id, order_id, symbol, quantity, price, order_type, transaction_type, status, exchange_order_id) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $orderId = $result['data']['orderId'] ?? null;
        $exchangeOrderId = $result['data']['exchangeOrderId'] ?? null;
        
        $db->insert($sql, [
            $user['id'],
            $orderId,
            $orderData['symbol'],
            $orderData['quantity'],
            $orderData['price'],
            $orderData['order_type'],
            $orderData['transaction_type'],
            'PLACED',
            $exchangeOrderId
        ], "isssdssss");
        
        echo json_encode([
            'success' => true,
            'message' => 'Order placed successfully',
            'order_id' => $orderId,
            'data' => $result['data']
        ]);
    } else {
        // Save failed order attempt
        $db = Database::getInstance();
        $sql = "INSERT INTO orders (user_id, symbol, quantity, price, order_type, transaction_type, status, error_message) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        
        $db->insert($sql, [
            $user['id'],
            $orderData['symbol'],
            $orderData['quantity'],
            $orderData['price'],
            $orderData['order_type'],
            $orderData['transaction_type'],
            'FAILED',
            json_encode($result['error'])
        ], "isidssss");
        
        echo json_encode([
            'success' => false,
            'message' => 'Order placement failed',
            'error' => $result['error']
        ]);
    }
}

/**
 * Get user's orders
 */
function getOrders() {
    $db = Database::getInstance();
    $userId = $_SESSION['user_id'];
    
    $sql = "SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC LIMIT 50";
    $orders = $db->fetchAll($sql, [$userId], "i");
    
    echo json_encode(['success' => true, 'orders' => $orders]);
}
?>