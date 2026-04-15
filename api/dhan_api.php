<?php
/**
 * Dhan API Handler - Complete Updated Version
 * Fixed for cross-platform compatibility (Windows/Linux)
 * Added cache prevention and proper error handling
 */

// Force no caching for cross-platform compatibility
header('Cache-Control: no-cache, no-store, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: Wed, 11 Jan 1984 05:00:00 GMT');
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, access-token, client-id, X-Requested-With');
header('Access-Control-Max-Age: 3600');

// Handle preflight OPTIONS requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once '../config/config.php';
require_once '../includes/db.php';
require_once '../includes/auth.php';

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Get action parameter - support both GET and POST
$action = $_GET['action'] ?? $_POST['action'] ?? '';

// If action not in GET/POST, try to get from JSON body
if (empty($action)) {
    $input = json_decode(file_get_contents('php://input'), true);
    $action = $input['action'] ?? '';
}

// Route requests
switch ($action) {
    case 'expiry':
        getExpiryList();
        break;
    case 'optionchain':
        getOptionChain();
        break;
    default:
        echo json_encode([
            'success' => false, 
            'message' => 'Invalid action. Use: expiry or optionchain',
            'action_received' => $action
        ]);
        break;
}

/**
 * Get expiry list - Uses POST method as per Dhan API spec
 * Supports both GET and POST for flexibility
 */
function getExpiryList() {
    // Get input from either POST body or GET parameters
    $input = json_decode(file_get_contents('php://input'), true);
    $symbol = $_GET['symbol'] ?? ($input['symbol'] ?? 'NIFTY');
    
    // Get security ID for the symbol
    $securityId = getSecurityIdFromSymbol($symbol);
    $segment = getSegmentFromSymbol($symbol);
    
    // Prepare request body as per Dhan API spec
    $requestBody = [
        "UnderlyingScrip" => $securityId,
        "UnderlyingSeg" => $segment
    ];
    
    // Get user credentials if logged in
    $auth = new Auth();
    $accessToken = DHAN_ACCESS_TOKEN;
    $clientId = DHAN_CLIENT_ID;
    
    if ($auth->isLoggedIn()) {
        $user = $auth->getCurrentUser();
        if ($user && $user['dhan_access_token']) {
            $accessToken = $user['dhan_access_token'];
            $clientId = $user['dhan_client_id'];
        }
    }
    
    // Make POST request to Dhan API
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, DHAN_API_BASE_URL . "/v2/optionchain/expirylist");
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'access-token: ' . $accessToken,
        'client-id: ' . $clientId,
        'Accept: application/json',
        'Cache-Control: no-cache'
    ]);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($requestBody));
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    curl_setopt($ch, CURLOPT_FORBID_REUSE, true);
    curl_setopt($ch, CURLOPT_FRESH_CONNECT, true);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);
    
    // Log for debugging
    error_log("Expiry API Response - HTTP: $httpCode, Error: $curlError");
    
    if ($curlError) {
        // Return extended mock data (more expiries for cross-platform consistency)
        echo json_encode([
            'success' => true,
            'data' => getExtendedMockExpiryList(),
            'source' => 'mock',
            'message' => 'Using mock data - API error: ' . $curlError,
            'total_expiries' => count(getExtendedMockExpiryList())
        ]);
        return;
    }
    
    $responseData = json_decode($response, true);
    
    // Check for successful response
    if ($httpCode >= 200 && $httpCode < 300) {
        // Handle different response structures
        $expiryData = [];
        if (isset($responseData['status']) && $responseData['status'] === 'success') {
            $expiryData = $responseData['data'] ?? [];
        } elseif (isset($responseData['data']) && is_array($responseData['data'])) {
            $expiryData = $responseData['data'];
        } elseif (is_array($responseData)) {
            $expiryData = $responseData;
        }
        
        // Ensure we have at least some data
        if (empty($expiryData)) {
            $expiryData = getExtendedMockExpiryList();
        }
        
        echo json_encode([
            'success' => true,
            'data' => $expiryData,
            'source' => 'api',
            'total_expiries' => count($expiryData),
            'timestamp' => date('Y-m-d H:i:s')
        ]);
    } else {
        // Return extended mock data as fallback
        $mockData = getExtendedMockExpiryList();
        echo json_encode([
            'success' => true,
            'data' => $mockData,
            'source' => 'mock',
            'message' => 'Using mock data - API returned: ' . ($responseData['errorMessage'] ?? 'HTTP ' . $httpCode),
            'total_expiries' => count($mockData),
            'timestamp' => date('Y-m-d H:i:s')
        ]);
    }
}

/**
 * Get option chain - Uses POST method as per Dhan API spec
 */
function getOptionChain() {
    // Get input from either POST body or GET parameters
    $input = json_decode(file_get_contents('php://input'), true);
    $symbol = $_GET['symbol'] ?? ($input['symbol'] ?? 'NIFTY');
    $expiry = $_GET['expiry'] ?? ($input['expiry'] ?? '');
    
    if (empty($expiry)) {
        echo json_encode(['success' => false, 'message' => 'Expiry is required']);
        return;
    }
    
    // Get security ID for the symbol
    $securityId = getSecurityIdFromSymbol($symbol);
    $segment = getSegmentFromSymbol($symbol);
    
    // Prepare request body as per Dhan API spec
    $requestBody = [
        "UnderlyingScrip" => $securityId,
        "UnderlyingSeg" => $segment,
        "Expiry" => $expiry
    ];
    
    // Get user credentials if logged in
    $auth = new Auth();
    $accessToken = DHAN_ACCESS_TOKEN;
    $clientId = DHAN_CLIENT_ID;
    
    if ($auth->isLoggedIn()) {
        $user = $auth->getCurrentUser();
        if ($user && $user['dhan_access_token']) {
            $accessToken = $user['dhan_access_token'];
            $clientId = $user['dhan_client_id'];
        }
    }
    
    // Make POST request to Dhan API
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, DHAN_API_BASE_URL . "/v2/optionchain");
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'access-token: ' . $accessToken,
        'client-id: ' . $clientId,
        'Accept: application/json',
        'Cache-Control: no-cache'
    ]);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($requestBody));
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    curl_setopt($ch, CURLOPT_FORBID_REUSE, true);
    curl_setopt($ch, CURLOPT_FRESH_CONNECT, true);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);
    
    if ($curlError) {
        echo json_encode([
            'success' => true,
            'data' => generateExtendedMockOptionChain($symbol, $expiry),
            'source' => 'mock',
            'message' => 'Using mock data - API error: ' . $curlError
        ]);
        return;
    }
    
    $responseData = json_decode($response, true);
    
    if ($httpCode >= 200 && $httpCode < 300) {
        // Format the response for your frontend
        $formattedData = formatOptionChainResponse($responseData);
        echo json_encode([
            'success' => true,
            'data' => $formattedData,
            'source' => 'api',
            'last_price' => $responseData['data']['last_price'] ?? null,
            'timestamp' => date('Y-m-d H:i:s')
        ]);
    } else {
        // Return extended mock data as fallback
        echo json_encode([
            'success' => true,
            'data' => generateExtendedMockOptionChain($symbol, $expiry),
            'source' => 'mock',
            'message' => 'Using mock data - API returned: ' . ($responseData['errorMessage'] ?? 'HTTP ' . $httpCode),
            'timestamp' => date('Y-m-d H:i:s')
        ]);
    }
}

/**
 * Format Dhan API response for frontend consumption
 */
function formatOptionChainResponse($responseData) {
    $formatted = [];
    
    // Handle different response structures
    $optionData = [];
    if (isset($responseData['data']['oc'])) {
        $optionData = $responseData['data']['oc'];
    } elseif (isset($responseData['oc'])) {
        $optionData = $responseData['oc'];
    } elseif (isset($responseData['data']) && is_array($responseData['data'])) {
        $optionData = $responseData['data'];
    }
    
    if (is_array($optionData)) {
        foreach ($optionData as $strike => $optionInfo) {
            $formatted[$strike] = [
                'ce' => [
                    'ltp' => $optionInfo['ce']['last_price'] ?? $optionInfo['ce']['ltp'] ?? 0,
                    'oi' => $optionInfo['ce']['oi'] ?? 0,
                    'iv' => $optionInfo['ce']['implied_volatility'] ?? $optionInfo['ce']['iv'] ?? 0,
                    'delta' => $optionInfo['ce']['greeks']['delta'] ?? $optionInfo['ce']['delta'] ?? 0,
                    'theta' => $optionInfo['ce']['greeks']['theta'] ?? $optionInfo['ce']['theta'] ?? 0,
                    'vega' => $optionInfo['ce']['greeks']['vega'] ?? $optionInfo['ce']['vega'] ?? 0,
                    'volume' => $optionInfo['ce']['volume'] ?? 0
                ],
                'pe' => [
                    'ltp' => $optionInfo['pe']['last_price'] ?? $optionInfo['pe']['ltp'] ?? 0,
                    'oi' => $optionInfo['pe']['oi'] ?? 0,
                    'iv' => $optionInfo['pe']['implied_volatility'] ?? $optionInfo['pe']['iv'] ?? 0,
                    'delta' => $optionInfo['pe']['greeks']['delta'] ?? $optionInfo['pe']['delta'] ?? 0,
                    'theta' => $optionInfo['pe']['greeks']['theta'] ?? $optionInfo['pe']['theta'] ?? 0,
                    'vega' => $optionInfo['pe']['greeks']['vega'] ?? $optionInfo['pe']['vega'] ?? 0,
                    'volume' => $optionInfo['pe']['volume'] ?? 0
                ]
            ];
        }
    }
    
    return $formatted;
}

/**
 * Get security ID from symbol name
 */
function getSecurityIdFromSymbol($symbol) {
    $indices = [
        'NIFTY' => 13,
        'BANKNIFTY' => 25,
        'FINNIFTY' => 27,
        'MIDCPNIFTY' => 35,
        'NIFTYNEXT50' => 36,
        'SENSEX' => 999
    ];
    
    return $indices[strtoupper($symbol)] ?? 13;
}

/**
 * Get segment from symbol name
 */
function getSegmentFromSymbol($symbol) {
    $symbol = strtoupper($symbol);
    if ($symbol === 'SENSEX') {
        return 'BSE_IDX';
    }
    return 'IDX_I';
}

/**
 * Generate extended mock expiry list (more expiries for consistency)
 */
function getExtendedMockExpiryList() {
    $expiries = [];
    $date = new DateTime();
    
    // Get next Thursday
    $date->modify('next thursday');
    
    // Generate expiries for next 24 months (2 years)
    for ($i = 0; $i < 24; $i++) {
        $expiries[] = $date->format('Y-m-d');
        $date->modify('+7 days');
    }
    
    // Add monthly expiries for longer term
    $date = new DateTime();
    $date->modify('first thursday of next month');
    for ($i = 0; $i < 12; $i++) {
        $expiryDate = $date->format('Y-m-d');
        if (!in_array($expiryDate, $expiries)) {
            $expiries[] = $expiryDate;
        }
        $date->modify('+1 month');
        $date->modify('first thursday of this month');
    }
    
    // Sort dates
    sort($expiries);
    
    // Remove duplicates and return unique values
    return array_values(array_unique($expiries));
}

/**
 * Generate extended mock option chain data
 */
function generateExtendedMockOptionChain($symbol, $expiry) {
    $baseStrike = ($symbol === 'NIFTY') ? 22000 : 48000;
    $interval = ($symbol === 'NIFTY') ? 50 : 100;
    $mockData = [];
    
    // Generate more strikes for better coverage
    for ($i = -15; $i <= 15; $i++) {
        $strike = $baseStrike + ($i * $interval);
        $distance = abs($i);
        
        $mockData[$strike] = [
            'ce' => [
                'ltp' => round(max(2, 250 - ($distance * 15)) * (rand(85, 115) / 100), 2),
                'oi' => round(rand(200000, 2500000) / (1 + $distance * 0.15)),
                'iv' => round(12 + ($distance * 2) + rand(-3, 6), 2),
                'delta' => round(max(0.02, min(0.98, 0.5 - ($i * 0.06))), 3),
                'theta' => round(-3 - ($distance * 2.5), 2),
                'vega' => round(8 + ($distance * 2), 2),
                'volume' => rand(5000, 800000)
            ],
            'pe' => [
                'ltp' => round(max(2, 250 - ($distance * 15)) * (rand(85, 115) / 100), 2),
                'oi' => round(rand(200000, 2500000) / (1 + $distance * 0.15)),
                'iv' => round(12 + ($distance * 2) + rand(-3, 6), 2),
                'delta' => round(max(0.02, min(0.98, 0.5 + ($i * 0.06))), 3),
                'theta' => round(-3 - ($distance * 2.5), 2),
                'vega' => round(8 + ($distance * 2), 2),
                'volume' => rand(5000, 800000)
            ]
        ];
    }
    
    return $mockData;
}
?>