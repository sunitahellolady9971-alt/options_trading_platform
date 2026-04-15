<?php
// test_api.php - Test API endpoint
header('Content-Type: application/json');

echo json_encode([
    'success' => true,
    'message' => 'API is working!',
    'timestamp' => date('Y-m-d H:i:s'),
    'data' => [
        ['strike' => 22000, 'ce_ltp' => 150, 'pe_ltp' => 120, 'ce_oi' => 1000000, 'pe_oi' => 950000],
        ['strike' => 22050, 'ce_ltp' => 120, 'pe_ltp' => 145, 'ce_oi' => 980000, 'pe_oi' => 1020000],
        ['strike' => 22100, 'ce_ltp' => 95, 'pe_ltp' => 175, 'ce_oi' => 950000, 'pe_oi' => 1080000]
    ]
]);
?>