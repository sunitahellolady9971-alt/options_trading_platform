<?php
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

switch ($action) {
    case 'get_orders':
        $sql = "SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC LIMIT 50";
        $orders = $db->fetchAll($sql, [$user['id']], "i");
        echo json_encode(['success' => true, 'orders' => $orders]);
        break;
        
    case 'cancel_order':
        $input = json_decode(file_get_contents('php://input'), true);
        $orderId = $input['order_id'] ?? 0;
        
        $sql = "UPDATE orders SET status = 'CANCELLED' WHERE id = ? AND user_id = ?";
        $result = $db->update($sql, [$orderId, $user['id']], "ii");
        echo json_encode(['success' => $result > 0]);
        break;
        
    case 'get_summary':
        $sql = "SELECT COUNT(*) as today_trades FROM orders WHERE user_id = ? AND DATE(created_at) = CURDATE()";
        $summary = $db->fetchOne($sql, [$user['id']], "i");
        echo json_encode(['success' => true, 'summary' => $summary]);
        break;
        
    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
        break;
}
?>