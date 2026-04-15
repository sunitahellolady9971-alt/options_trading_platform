<?php
// api/market_data.php - Multi-Exchange Market Data
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/dhan_api_helper.php';

$action = $_GET['action'] ?? '';

switch ($action) {
    case 'indices':
        getIndicesData();
        break;
    case 'futures':
        getFuturesData();
        break;
    case 'commodities':
        getCommoditiesData();
        break;
    case 'stocks':
        getStocksData();
        break;
    case 'all':
        getAllMarketData();
        break;
    default:
        echo json_encode(['success' => false, 'error' => 'Invalid action']);
        break;
}

function getIndicesData() {
    global $indices;
    $result = [];
    
    foreach ($indices as $name => $details) {
        $response = callDhanAPI(DHAN_API_BASE_URL . '/v2/marketstatus', 'GET');
        
        // Mock data for indices (replace with actual API call)
        $result[] = [
            'name' => $name,
            'value' => rand(45000, 48000),
            'change' => rand(-500, 500),
            'change_percent' => rand(-2, 2) + rand(0, 100) / 100,
            'high' => rand(45000, 48500),
            'low' => rand(44500, 47500),
            'volume' => rand(100000, 500000),
            'prev_close' => rand(45000, 47500)
        ];
    }
    
    echo json_encode(['success' => true, 'data' => $result, 'timestamp' => time()]);
}

function getFuturesData() {
    $symbol = $_GET['symbol'] ?? 'NIFTY';
    $expiry = $_GET['expiry'] ?? date('Y-m-d', strtotime('next thursday'));
    
    // Mock futures data
    $spotPrice = $symbol === 'NIFTY' ? 47300 : 48500;
    
    $futuresData = [
        'symbol' => $symbol,
        'expiry' => $expiry,
        'ltp' => $spotPrice + rand(-200, 200),
        'change' => rand(-150, 150),
        'change_percent' => rand(-1, 1) + rand(0, 99) / 100,
        'open_interest' => rand(1000000, 5000000),
        'volume' => rand(50000, 200000),
        'prev_close' => $spotPrice,
        'high' => $spotPrice + rand(50, 200),
        'low' => $spotPrice - rand(50, 200),
        'lot_size' => $symbol === 'NIFTY' ? 75 : 25,
        'expiry_date' => $expiry
    ];
    
    echo json_encode(['success' => true, 'data' => $futuresData]);
}

function getCommoditiesData() {
    global $commodities;
    $result = [];
    
    foreach ($commodities as $name => $details) {
        $basePrice = 0;
        switch($name) {
            case 'GOLD': $basePrice = 72000; break;
            case 'SILVER': $basePrice = 85000; break;
            case 'CRUDEOIL': $basePrice = 6500; break;
            case 'NATURALGAS': $basePrice = 250; break;
            case 'COPPER': $basePrice = 800; break;
        }
        
        $result[] = [
            'name' => $name,
            'ltp' => $basePrice + rand(-500, 500),
            'change' => rand(-100, 100),
            'change_percent' => rand(-2, 2) + rand(0, 99) / 100,
            'open_interest' => rand(100000, 1000000),
            'volume' => rand(10000, 100000),
            'lot_size' => $details['lot_size']
        ];
    }
    
    echo json_encode(['success' => true, 'data' => $result]);
}

function getStocksData() {
    $exchange = $_GET['exchange'] ?? 'NSE';
    $symbols = $_GET['symbols'] ?? '';
    
    // Popular NSE/BSE stocks
    $popularStocks = [
        'RELIANCE', 'TCS', 'HDFC', 'INFY', 'ICICIBANK', 
        'SBIN', 'BHARTIARTL', 'ITC', 'KOTAKBANK', 'HINDUNILVR'
    ];
    
    $result = [];
    foreach ($popularStocks as $symbol) {
        $result[] = [
            'symbol' => $symbol,
            'exchange' => $exchange,
            'ltp' => rand(500, 3000),
            'change' => rand(-50, 50),
            'change_percent' => rand(-3, 3) + rand(0, 99) / 100,
            'volume' => rand(100000, 5000000),
            'high' => rand(600, 3200),
            'low' => rand(400, 2800),
            'prev_close' => rand(500, 3000)
        ];
    }
    
    echo json_encode(['success' => true, 'data' => $result]);
}

function getAllMarketData() {
    $indices = getIndicesDataMock();
    $futures = getFuturesDataMock();
    $commodities = getCommoditiesDataMock();
    $stocks = getStocksDataMock();
    
    echo json_encode([
        'success' => true,
        'timestamp' => time(),
        'indices' => $indices,
        'futures' => $futures,
        'commodities' => $commodities,
        'stocks' => $stocks
    ]);
}

// Mock data functions
function getIndicesDataMock() {
    global $indices;
    $result = [];
    $indexValues = ['NIFTY' => 47300, 'BANKNIFTY' => 48500, 'FINNIFTY' => 22000, 'SENSEX' => 156000, 'MIDCAPNIFTY' => 12500];
    
    foreach ($indices as $name => $details) {
        $spot = $indexValues[$name] ?? 47300;
        $result[] = [
            'name' => $name,
            'value' => $spot + rand(-200, 200),
            'change' => rand(-150, 150),
            'change_percent' => round((rand(-150, 150) / $spot) * 100, 2),
            'high' => $spot + rand(50, 200),
            'low' => $spot - rand(50, 200),
            'volume' => rand(100000, 500000)
        ];
    }
    return $result;
}

function getFuturesDataMock() {
    return [
        'symbol' => 'NIFTY',
        'ltp' => 47300 + rand(-200, 200),
        'change' => rand(-150, 150),
        'change_percent' => round((rand(-150, 150) / 47300) * 100, 2),
        'open_interest' => rand(1000000, 5000000),
        'volume' => rand(50000, 200000),
        'lot_size' => 75
    ];
}

function getCommoditiesDataMock() {
    global $commodities;
    $result = [];
    $basePrices = ['GOLD' => 72000, 'SILVER' => 85000, 'CRUDEOIL' => 6500, 'NATURALGAS' => 250, 'COPPER' => 800];
    
    foreach ($commodities as $name => $details) {
        $base = $basePrices[$name];
        $result[] = [
            'name' => $name,
            'ltp' => $base + rand(-500, 500),
            'change' => rand(-100, 100),
            'change_percent' => round((rand(-100, 100) / $base) * 100, 2),
            'lot_size' => $details['lot_size']
        ];
    }
    return $result;
}

function getStocksDataMock() {
    $popularStocks = ['RELIANCE', 'TCS', 'HDFC', 'INFY', 'ICICIBANK', 'SBIN', 'BHARTIARTL', 'ITC', 'KOTAKBANK', 'HINDUNILVR'];
    $result = [];
    
    foreach ($popularStocks as $symbol) {
        $price = rand(500, 3000);
        $result[] = [
            'symbol' => $symbol,
            'ltp' => $price,
            'change' => rand(-50, 50),
            'change_percent' => round((rand(-50, 50) / $price) * 100, 2),
            'volume' => rand(100000, 5000000)
        ];
    }
    return $result;
}
?>