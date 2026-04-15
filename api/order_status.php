<?php
/**
 * Get Order Status from Dhan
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
$orderId = $_GET['order_id'] ?? '';

if (!$orderId) {
    echo json_encode(['success' => false, 'message' => 'Order ID required']);
    exit;
}

// Get user credentials
$sql = "SELECT dhan_client_id, dhan_access_token FROM users WHERE id = ?";
$userCreds = $db->fetchOne($sql, [$user['id']], "i");

if (!$userCreds) {
    echo json_encode(['success' => false, 'message' => 'User not found']);
    exit;
}

// Call Dhan API to get order status [citation:1]
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, "https://api.dhan.co/v2/orders/{$orderId}");
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Content-Type: application/json',
    'access-token: ' . $userCreds['dhan_access_token'],
    'client-id: ' . $userCreds['dhan_client_id']
]);
curl_setopt($ch, CURLOPT_INTERFACE, OFFICE_STATIC_IP);

$response = curl_exec($ch);
curl_close($ch);

$orderStatus = json_decode($response, true);

// Update local database
if ($orderStatus && isset($orderStatus['orderStatus'])) {
    $sql = "UPDATE orders SET status = ? WHERE order_id = ? AND user_id = ?";
    $db->update($sql, [$orderStatus['orderStatus'], $orderId, $user['id']], "ssi");
}

echo $response;
?>