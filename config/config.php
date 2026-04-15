<?php
// config/config.php - UPDATED with Static IP Support

// Error reporting (disable in production)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Session configuration
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
ini_set('session.cookie_secure', 0);
ini_set('session.gc_maxlifetime', 7200);

// Database configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'prabhusharma_options_trading');
define('DB_USER', 'prabhusharma_options_trading');
define('DB_PASS', 'BZj{fG,MsrOdyT{i');

// ============================================
// STATIC IP CONFIGURATION - FOR ORDER PLACEMENT
// ============================================
// As per SEBI guidelines from April 1, 2026, order placement APIs 
// require static IP whitelisting in Dhan portal.
// 
// TO FIND YOUR OFFICE STATIC IP:
// Visit https://whatismyipaddress.com/ from your office network
// ============================================

// IMPORTANT: Replace 'YOUR_ACTUAL_STATIC_IP_HERE' with your real office static IP
// Example: define('OFFICE_STATIC_IP', '203.0.113.45');
define('OFFICE_STATIC_IP', '184.168.115.88');  // ← PUT YOUR ACTUAL STATIC IP HERE

// Enable static IP binding for cURL requests (set to true for production)
define('ENFORCE_STATIC_IP_BINDING', true);

// Network interface (leave as 'eth0' for most servers)
define('NETWORK_INTERFACE', 'eth0');

// ============================================
// DHAN API CONFIGURATION
// ============================================

// Dhan API Configuration
define('DHAN_API_BASE_URL', 'https://api.dhan.co');
define('DHAN_CLIENT_ID', '1100785577');
define('DHAN_ACCESS_TOKEN', 'eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzUxMiJ9.eyJwX2lwIjoiMTg0LjE2OC4xMjEuMTEwIiwic19pcCI6IiIsImlzcyI6ImRoYW4iLCJwYXJ0bmVySWQiOiIiLCJleHAiOjE3NzYzMTA3MTIsImlhdCI6MTc3NjIyNDMxMiwidG9rZW5Db25zdW1lclR5cGUiOiJTRUxGIiwid2ViaG9va1VybCI6Imh0dHBzOi8vYnBjYXBpdGFsLm9ubGluZS9vcHRpb25zX3RyYWRpbmdfcGxhdGZvcm0vIiwiZGhhbkNsaWVudElkIjoiMTEwMDc4NTU3NyJ9.3xEDabUJyfsM9k4VQhnOJu3O5RqLfIneuU0R0dKHH3azxmvH3tLEYNvTjDGQoyZ4GdKfDrMYxR22oooz5SLfYQ');

// Application configuration
define('APP_NAME', 'Options Trading Platform');
define('APP_URL', 'https://bpcapital.online/options_trading_platform');
define('TIMEZONE', 'Asia/Kolkata');

// Exchange Segments
define('EXCHANGE_NSE_EQ', 'NSE_EQ');
define('EXCHANGE_NSE_FNO', 'NSE_FNO');
define('EXCHANGE_BSE_EQ', 'BSE_EQ');
define('EXCHANGE_BSE_FNO', 'BSE_FNO');
define('EXCHANGE_MCX_COMM', 'MCX_COMM');
define('EXCHANGE_IDX_I', 'IDX_I');

// Index Security IDs (Dhan)
$indices = [
    'NIFTY' => ['security_id' => 13, 'segment' => 'IDX_I', 'lot_size' => 75],
    'BANKNIFTY' => ['security_id' => 25, 'segment' => 'IDX_I', 'lot_size' => 25],
    'FINNIFTY' => ['security_id' => 27, 'segment' => 'IDX_I', 'lot_size' => 40],
    'SENSEX' => ['security_id' => 999, 'segment' => 'BSE_IDX', 'lot_size' => 15],
    'MIDCAPNIFTY' => ['security_id' => 35, 'segment' => 'IDX_I', 'lot_size' => 75],
    'NIFTYNEXT50' => ['security_id' => 36, 'segment' => 'IDX_I', 'lot_size' => 75],
];

// MCX Commodities
$commodities = [
    'GOLD' => ['security_id' => 100, 'segment' => 'MCX_COMM', 'lot_size' => 100],
    'SILVER' => ['security_id' => 101, 'segment' => 'MCX_COMM', 'lot_size' => 30],
    'CRUDEOIL' => ['security_id' => 102, 'segment' => 'MCX_COMM', 'lot_size' => 100],
    'NATURALGAS' => ['security_id' => 103, 'segment' => 'MCX_COMM', 'lot_size' => 1250],
    'COPPER' => ['security_id' => 104, 'segment' => 'MCX_COMM', 'lot_size' => 2500],
];

// Set timezone
date_default_timezone_set(TIMEZONE);

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>