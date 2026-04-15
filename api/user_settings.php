<?php
/**
 * User Settings API - Save Dhan Credentials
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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $clientId = $input['client_id'] ?? '';
    $accessToken = $input['access_token'] ?? '';
    
    if (empty($clientId) || empty($accessToken)) {
        echo json_encode(['success' => false, 'message' => 'Client ID and Access Token are required']);
        exit;
    }
    
    $sql = "UPDATE users SET dhan_client_id = ?, dhan_access_token = ? WHERE id = ?";
    $result = $db->update($sql, [$clientId, $accessToken, $user['id']], "ssi");
    
    echo json_encode([
        'success' => $result > 0,
        'message' => $result > 0 ? 'Credentials saved successfully' : 'Failed to save credentials'
    ]);
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}
?>