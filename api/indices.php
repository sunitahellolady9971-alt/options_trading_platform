<?php
// api/indices.php - Real-time Index Data
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

require_once __DIR__ . '/../config/config.php';

$index = $_GET['index'] ?? 'NIFTY';

// Map index names to Dhan security IDs
$indexMap = [
    'NIFTY' => ['id' => 13, 'segment' => 'IDX_I', 'multiplier' => 1],
    'BANKNIFTY' => ['id' => 25, 'segment' => 'IDX_I', 'multiplier' => 1],
    'FINNIFTY' => ['id' => 27, 'segment' => 'IDX_I', 'multiplier' => 1],
    'SENSEX' => ['id' => 999, 'segment' => 'BSE_IDX', 'multiplier' => 1],
    'MIDCAPNIFTY' => ['id' => 35, 'segment' => 'IDX_I', 'multiplier' => 1],
    'NIFTYNEXT50' => ['id' => 36, 'segment' => 'IDX_I', 'multiplier' => 1],
];

$indexInfo = $indexMap[$index] ?? $indexMap['NIFTY'];

// Mock data - Replace with actual Dhan API call
$data = [
    'success' => true,
    'index' => $index,
    'value' => $index === 'NIFTY' ? 47300.25 : ($index === 'BANKNIFTY' ? 48500.75 : 22000.50),
    'change' => rand(-200, 200),
    'change_percent' => round(rand(-200, 200) / 47300 * 100, 2),
    'high' => 47500,
    'low' => 47100,
    'open' => 47250,
    'prev_close' => 47300,
    'volume' => rand(100000, 500000),
    'timestamp' => time()
];

echo json_encode($data);
?>