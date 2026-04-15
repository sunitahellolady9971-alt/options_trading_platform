<?php
/**
 * Strategy management API endpoint
 */

require_once '../config/config.php';
require_once '../includes/db.php';
require_once '../includes/auth.php';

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

switch ($method) {
    case 'GET':
        getStrategies();
        break;
    case 'POST':
        saveStrategy();
        break;
    case 'DELETE':
        deleteStrategy();
        break;
    default:
        echo json_encode(['success' => false, 'message' => 'Invalid request method']);
        break;
}

/**
 * Get user's saved strategies
 */
function getStrategies() {
    $db = Database::getInstance();
    $userId = $_SESSION['user_id'];
    
    $sql = "SELECT * FROM strategies WHERE user_id = ? ORDER BY created_at DESC";
    $strategies = $db->fetchAll($sql, [$userId], "i");
    
    // Decode JSON data for each strategy
    foreach ($strategies as &$strategy) {
        $strategy['legs_data'] = json_decode($strategy['legs_data'], true);
    }
    
    echo json_encode(['success' => true, 'strategies' => $strategies]);
}

/**
 * Save a new strategy
 */
function saveStrategy() {
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        echo json_encode(['success' => false, 'message' => 'Invalid input data']);
        return;
    }
    
    // Validate required fields
    if (!isset($input['name']) || empty($input['name'])) {
        echo json_encode(['success' => false, 'message' => 'Strategy name is required']);
        return;
    }
    
    if (!isset($input['type']) || empty($input['type'])) {
        echo json_encode(['success' => false, 'message' => 'Strategy type is required']);
        return;
    }
    
    if (!isset($input['legs']) || empty($input['legs'])) {
        echo json_encode(['success' => false, 'message' => 'Strategy legs are required']);
        return;
    }
    
    $db = Database::getInstance();
    $userId = $_SESSION['user_id'];
    
    $sql = "INSERT INTO strategies (user_id, name, type, legs_data) VALUES (?, ?, ?, ?)";
    $strategyId = $db->insert($sql, [
        $userId,
        $input['name'],
        $input['type'],
        json_encode($input['legs'])
    ], "isss");
    
    if ($strategyId) {
        echo json_encode([
            'success' => true,
            'message' => 'Strategy saved successfully',
            'strategy_id' => $strategyId
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to save strategy']);
    }
}

/**
 * Delete a strategy
 */
function deleteStrategy() {
    if (!isset($_GET['id'])) {
        echo json_encode(['success' => false, 'message' => 'Strategy ID is required']);
        return;
    }
    
    $db = Database::getInstance();
    $userId = $_SESSION['user_id'];
    $strategyId = $_GET['id'];
    
    $sql = "DELETE FROM strategies WHERE id = ? AND user_id = ?";
    $affected = $db->update($sql, [$strategyId, $userId], "ii");
    
    if ($affected > 0) {
        echo json_encode(['success' => true, 'message' => 'Strategy deleted successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Strategy not found']);
    }
}

/**
 * Calculate strategy payoff
 */
function calculatePayoff($legs, $underlyingPrices) {
    $payoffs = [];
    
    foreach ($underlyingPrices as $price) {
        $totalPL = 0;
        
        foreach ($legs as $leg) {
            $strike = $leg['strike'];
            $premium = $leg['premium'];
            $type = $leg['type']; // CE or PE
            $action = $leg['action']; // BUY or SELL
            $quantity = $leg['quantity'];
            
            $pl = 0;
            
            if ($type === 'CE') {
                $intrinsic = max(0, $price - $strike);
            } else { // PE
                $intrinsic = max(0, $strike - $price);
            }
            
            if ($action === 'BUY') {
                $pl = ($intrinsic - $premium) * $quantity;
            } else { // SELL
                $pl = ($premium - $intrinsic) * $quantity;
            }
            
            $totalPL += $pl;
        }
        
        $payoffs[] = $totalPL;
    }
    
    return $payoffs;
}
?>