<?php
/**
 * Main Dashboard - User-Friendly Trading Interface with Activity Log
 * Updated with improved security, performance, UI enhancements, and AUTO-SCROLL on index/expiry selection
 */

require_once 'config/config.php';
require_once 'includes/auth.php';
require_once 'includes/db.php';

$auth = new Auth();

if (!$auth->isLoggedIn()) {
    header('Location: login.php');
    exit;
}

$user = $auth->getCurrentUser();
$db = Database::getInstance();

$sql = "SELECT 
            COUNT(CASE WHEN DATE(created_at) = CURDATE() THEN 1 END) as today_orders,
            COUNT(CASE WHEN status = 'PENDING' THEN 1 END) as pending_orders,
            COUNT(CASE WHEN status = 'COMPLETED' THEN 1 END) as completed_orders,
            COALESCE(SUM(CASE WHEN status = 'COMPLETED' THEN quantity * price END), 0) as total_turnover
        FROM orders WHERE user_id = ?";
$summary = $db->fetchOne($sql, [$user['id']], "i");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?php echo bin2hex(random_bytes(32)); ?>">
    <title>Trading Dashboard - <?php echo APP_NAME; ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            overflow-x: hidden;
        }

        .top-nav {
            background: rgba(255,255,255,0.95);
            backdrop-filter: blur(10px);
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 1000;
            padding: 0.75rem 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .logo-area {
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .logo-area i {
            font-size: 1.75rem;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }

        .logo-area h2 {
            font-size: 1.35rem;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
            font-weight: 800;
        }

        .nav-tabs {
            display: flex;
            gap: 0.5rem;
            background: #f3f4f6;
            padding: 0.25rem;
            border-radius: 0.75rem;
        }

        .nav-tab {
            padding: 0.5rem 1.5rem;
            border: none;
            background: transparent;
            cursor: pointer;
            border-radius: 0.5rem;
            font-weight: 600;
            transition: all 0.3s;
        }

        .nav-tab:hover {
            background: #e5e7eb;
            transform: translateY(-1px);
        }

        .nav-tab.active {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            box-shadow: 0 2px 8px rgba(102,126,234,0.3);
        }

        .user-menu {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .user-name {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5rem 1rem;
            background: linear-gradient(135deg, #f3f4f6, #e5e7eb);
            border-radius: 0.75rem;
            font-weight: 500;
        }

        .logout-btn {
            padding: 0.5rem 1.25rem;
            background: linear-gradient(135deg, #ef4444, #dc2626);
            color: white;
            text-decoration: none;
            border-radius: 0.75rem;
            transition: all 0.3s;
            font-weight: 500;
        }

        .logout-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(239,68,68,0.3);
        }

        .main-content {
            margin-top: 80px;
            padding: 1.5rem;
            max-width: 1600px;
            margin-left: auto;
            margin-right: auto;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
            gap: 1.25rem;
            margin-bottom: 1.5rem;
        }

        .stat-card {
            background: white;
            padding: 1.25rem;
            border-radius: 1rem;
            box-shadow: 0 4px 6px rgba(0,0,0,0.07);
            display: flex;
            justify-content: space-between;
            align-items: center;
            transition: all 0.3s;
            cursor: pointer;
        }

        .stat-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 24px rgba(0,0,0,0.1);
        }

        .stat-info h4 {
            font-size: 0.875rem;
            color: #6b7280;
            margin-bottom: 0.5rem;
            letter-spacing: 0.5px;
        }

        .stat-number {
            font-size: 1.75rem;
            font-weight: 800;
            background: linear-gradient(135deg, #1f2937, #374151);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }

        .stat-icon {
            width: 52px;
            height: 52px;
            background: linear-gradient(135deg, #eef2ff, #e0e7ff);
            border-radius: 1rem;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            color: #667eea;
        }

        .trading-panel {
            background: white;
            border-radius: 1rem;
            box-shadow: 0 4px 6px rgba(0,0,0,0.07);
            overflow: hidden;
            margin-bottom: 1.5rem;
            transition: all 0.3s;
        }

        .trading-panel:hover {
            box-shadow: 0 8px 16px rgba(0,0,0,0.1);
        }

        .panel-header {
            padding: 1rem 1.5rem;
            background: linear-gradient(135deg, #f9fafb, #ffffff);
            border-bottom: 2px solid #e5e7eb;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .panel-header h3 {
            font-size: 1rem;
            font-weight: 700;
            color: #374151;
        }

        .order-controls {
            display: flex;
            gap: 1rem;
            align-items: center;
            flex-wrap: wrap;
        }

        .order-controls select, .order-controls input {
            padding: 0.5rem 1rem;
            border: 2px solid #e5e7eb;
            border-radius: 0.5rem;
            font-size: 0.875rem;
            transition: all 0.3s;
        }

        .order-controls select:focus, .order-controls input:focus {
            border-color: #667eea;
            outline: none;
        }

        .order-entry {
            padding: 1.5rem;
            background: linear-gradient(135deg, #fffbeb, #fef3c7);
            border-bottom: 3px solid #f59e0b;
        }

        .order-form-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
            gap: 1rem;
            margin-bottom: 1rem;
        }

        .form-field {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }

        .form-field label {
            font-size: 0.75rem;
            font-weight: 700;
            color: #374151;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .form-field input, .form-field select {
            padding: 0.625rem;
            border: 2px solid #d1d5db;
            border-radius: 0.5rem;
            font-size: 0.875rem;
            transition: all 0.3s;
        }

        .form-field input:focus, .form-field select:focus {
            border-color: #667eea;
            outline: none;
            box-shadow: 0 0 0 3px rgba(102,126,234,0.1);
        }

        .place-order-btn {
            background: linear-gradient(135deg, #10b981, #059669);
            color: white;
            border: none;
            padding: 0.75rem 1.5rem;
            border-radius: 0.5rem;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s;
            width: 100%;
        }

        .place-order-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(16,185,129,0.3);
        }

        .option-chain-wrapper {
            overflow-x: auto;
            max-height: 600px;
            overflow-y: auto;
            scroll-behavior: smooth;
        }

        .option-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            font-size: 0.813rem;
        }

        .option-table th {
            background: linear-gradient(135deg, #f8fafc, #f1f5f9);
            padding: 0.875rem 0.5rem;
            text-align: center;
            font-weight: 800;
            color: #1e293b;
            border-bottom: 2px solid #e2e8f0;
            position: sticky;
            top: 0;
            z-index: 10;
            font-size: 0.75rem;
        }

        .option-table td {
            padding: 0.75rem 0.5rem;
            text-align: center;
            border-bottom: 1px solid #f1f5f9;
            vertical-align: middle;
        }

        .option-table tr {
            transition: all 0.2s;
            cursor: pointer;
        }

        .option-table tr:hover {
            background: linear-gradient(135deg, #f8fafc, #f0fdf4);
            transform: scale(1.01);
        }

        .strike-price {
            font-weight: 800;
            color: #667eea;
            background: linear-gradient(135deg, #f8fafc, #ffffff);
            font-size: 0.875rem;
        }

        .atm-row {
            background: linear-gradient(135deg, #fffbeb, #fef3c7) !important;
            border-left: 4px solid #f59e0b;
            box-shadow: 0 2px 8px rgba(245,158,11,0.2);
        }
        
        .atm-row td {
            background: transparent;
        }

        .btn-buy-ce {
            background: linear-gradient(135deg, #059669, #047857);
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: 8px;
            font-size: 0.7rem;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.2s ease;
            min-width: 85px;
        }

        .btn-buy-ce:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(5,150,105,0.3);
        }

        .btn-buy-pe {
            background: linear-gradient(135deg, #ea580c, #c2410c);
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: 8px;
            font-size: 0.7rem;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.2s ease;
            min-width: 85px;
        }

        .btn-buy-pe:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(234,88,12,0.3);
        }

        .btn-buy-ce.disabled, .btn-buy-pe.disabled {
            opacity: 0.5;
            cursor: not-allowed;
            transform: none;
            pointer-events: none;
        }
        
        .ltp-value {
            font-weight: 800;
            font-size: 0.875rem;
        }
        
        .ltp-call {
            color: #059669;
        }
        
        .ltp-put {
            color: #ea580c;
        }
        
        .oi-value {
            font-size: 0.7rem;
            color: #64748b;
            font-weight: 500;
        }

        .action-btn {
            background: linear-gradient(135deg, #667eea, #5a67d8);
            color: white;
            border: none;
            border-radius: 0.5rem;
            padding: 0.5rem 1rem;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 0.75rem;
            font-weight: 600;
            transition: all 0.2s;
        }
        
        .action-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(102,126,234,0.3);
        }
        
        .action-btn:active {
            transform: translateY(0);
        }
        
        .action-btn.atm-btn {
            background: linear-gradient(135deg, #f59e0b, #d97706);
        }
        
        .action-btn.atm-btn:hover {
            box-shadow: 0 4px 12px rgba(245,158,11,0.3);
        }
        
        .action-btn.loading i {
            animation: spin 0.8s linear infinite;
        }
        
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        .orders-section, .log-section {
            background: white;
            border-radius: 1rem;
            box-shadow: 0 4px 6px rgba(0,0,0,0.07);
            overflow: hidden;
        }

        .orders-table, .log-table {
            width: 100%;
            border-collapse: collapse;
        }

        .orders-table th, .log-table th {
            background: linear-gradient(135deg, #f9fafb, #ffffff);
            padding: 0.875rem;
            text-align: left;
            font-size: 0.75rem;
            font-weight: 700;
            color: #374151;
            border-bottom: 2px solid #e5e7eb;
        }

        .orders-table td, .log-table td {
            padding: 0.875rem;
            border-bottom: 1px solid #f3f4f6;
            font-size: 0.813rem;
        }

        .orders-table tr:hover, .log-table tr:hover {
            background: #f9fafb;
        }

        .status {
            display: inline-block;
            padding: 0.25rem 0.75rem;
            border-radius: 2rem;
            font-size: 0.688rem;
            font-weight: 700;
        }

        .status-placed { background: #dbeafe; color: #1e40af; }
        .status-pending { background: #fef3c7; color: #92400e; }
        .status-completed { background: #d1fae5; color: #065f46; }
        .status-cancelled { background: #fee2e2; color: #991b1b; }
        .status-rejected { background: #fecaca; color: #991b1b; }

        .cancel-order {
            background: linear-gradient(135deg, #ef4444, #dc2626);
            color: white;
            border: none;
            padding: 0.375rem 0.75rem;
            border-radius: 0.5rem;
            font-size: 0.688rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s;
        }

        .cancel-order:hover {
            transform: translateY(-1px);
            box-shadow: 0 2px 8px rgba(239,68,68,0.3);
        }

        .clear-log-btn {
            background: linear-gradient(135deg, #6b7280, #4b5563);
            color: white;
            border: none;
            padding: 0.5rem 1rem;
            border-radius: 0.5rem;
            font-size: 0.75rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s;
        }
        
        .clear-log-btn:hover {
            transform: translateY(-1px);
            box-shadow: 0 2px 8px rgba(107,114,128,0.3);
        }

        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0,0,0,0.6);
            backdrop-filter: blur(4px);
            z-index: 2000;
            align-items: center;
            justify-content: center;
        }

        .modal.active {
            display: flex;
            animation: fadeIn 0.2s ease;
        }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        .modal-content {
            background: white;
            border-radius: 1rem;
            padding: 1.5rem;
            max-width: 450px;
            width: 90%;
            animation: slideUp 0.3s ease;
        }

        @keyframes slideUp {
            from {
                transform: translateY(50px);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
            padding-bottom: 0.5rem;
            border-bottom: 2px solid #e5e7eb;
        }

        .modal-header h3 {
            font-size: 1.25rem;
            font-weight: 700;
            background: linear-gradient(135deg, #667eea, #764ba2);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }

        .modal-close {
            cursor: pointer;
            font-size: 1.5rem;
            color: #6b7280;
            transition: all 0.2s;
        }

        .modal-close:hover {
            color: #ef4444;
            transform: scale(1.1);
        }

        .loading {
            text-align: center;
            padding: 2rem;
            color: #6b7280;
        }

        .toast-notification {
            position: fixed;
            bottom: 30px;
            left: 50%;
            transform: translateX(-50%);
            padding: 12px 28px;
            border-radius: 50px;
            font-size: 14px;
            font-weight: 600;
            z-index: 9999;
            animation: slideInUp 0.3s ease;
            box-shadow: 0 8px 24px rgba(0,0,0,0.2);
            white-space: nowrap;
            backdrop-filter: blur(10px);
        }

        .toast-success {
            background: linear-gradient(135deg, #10b981, #059669);
            color: white;
        }

        .toast-error {
            background: linear-gradient(135deg, #ef4444, #dc2626);
            color: white;
        }

        .toast-info {
            background: linear-gradient(135deg, #3b82f6, #2563eb);
            color: white;
        }

        @keyframes slideInUp {
            from {
                transform: translateX(-50%) translateY(100%);
                opacity: 0;
            }
            to {
                transform: translateX(-50%) translateY(0);
                opacity: 1;
            }
        }

        @keyframes slideOutDown {
            from {
                transform: translateX(-50%) translateY(0);
                opacity: 1;
            }
            to {
                transform: translateX(-50%) translateY(100%);
                opacity: 0;
            }
        }
        
        @keyframes strikeFlash {
            0% { background-color: #fffbeb; }
            50% { background: linear-gradient(135deg, #fbbf24, #f59e0b); color: white; }
            100% { background-color: #fffbeb; }
        }
        
        .strike-flash {
            animation: strikeFlash 0.6s ease-in-out 2;
        }

        @keyframes highlightPulse {
            0% { background: linear-gradient(135deg, #fffbeb, #fef3c7); }
            50% { background: linear-gradient(135deg, #fde68a, #fbbf24); transform: scale(1.02); }
            100% { background: linear-gradient(135deg, #fffbeb, #fef3c7); }
        }
        
        .highlight-atm {
            animation: highlightPulse 0.6s ease-in-out 2;
        }

        ::-webkit-scrollbar {
            width: 8px;
            height: 8px;
        }

        ::-webkit-scrollbar-track {
            background: #f1f1f1;
            border-radius: 10px;
        }

        ::-webkit-scrollbar-thumb {
            background: linear-gradient(135deg, #667eea, #764ba2);
            border-radius: 10px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: linear-gradient(135deg, #5a67d8, #6b46c1);
        }

        @media (max-width: 768px) {
            .top-nav {
                padding: 0.5rem 1rem;
                flex-wrap: wrap;
            }
            
            .nav-tabs {
                order: 3;
                width: 100%;
                margin-top: 0.5rem;
                justify-content: center;
            }
            
            .nav-tab {
                padding: 0.375rem 1rem;
                font-size: 0.75rem;
            }
            
            .order-form-row {
                grid-template-columns: 1fr;
            }
            
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .order-controls {
                flex-direction: column;
                align-items: stretch;
            }
        }

        @media (max-width: 480px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .stat-number {
                font-size: 1.25rem;
            }
        }
    </style>
</head>
<body>
    <div class="top-nav">
        <div class="logo-area">
            <i class="fas fa-chart-line"></i>
            <h2>OptiTrade Pro</h2>
        </div>
        <div class="nav-tabs">
            <button class="nav-tab active" data-tab="trade"><i class="fas fa-chart-line"></i> Trade</button>
            <button class="nav-tab" data-tab="orders"><i class="fas fa-history"></i> Orders</button>
            <button class="nav-tab" data-tab="activity"><i class="fas fa-clipboard-list"></i> Activity</button>
            <button class="nav-tab" data-tab="strategies"><i class="fas fa-cubes"></i> Strategies</button>
            <button class="nav-tab" data-tab="settings"><i class="fas fa-cog"></i> Settings</button>
        </div>
        <div class="user-menu">
            <div class="user-name">
                <i class="fas fa-user-circle"></i>
                <span><?php echo htmlspecialchars($user['username']); ?></span>
            </div>
            <a href="logout.php" class="logout-btn">
                <i class="fas fa-sign-out-alt"></i> Logout
            </a>
        </div>
    </div>

    <div class="main-content">
        <div class="stats-grid">
            <div class="stat-card" onclick="document.querySelector('[data-tab=\'orders\']').click()">
                <div class="stat-info">
                    <h4><i class="fas fa-shopping-cart"></i> Today's Orders</h4>
                    <div class="stat-number" id="today-orders"><?php echo $summary['today_orders'] ?? 0; ?></div>
                </div>
                <div class="stat-icon">
                    <i class="fas fa-chart-simple"></i>
                </div>
            </div>
            <div class="stat-card" onclick="document.querySelector('[data-tab=\'orders\']').click()">
                <div class="stat-info">
                    <h4><i class="fas fa-clock"></i> Pending Orders</h4>
                    <div class="stat-number" id="pending-orders"><?php echo $summary['pending_orders'] ?? 0; ?></div>
                </div>
                <div class="stat-icon">
                    <i class="fas fa-hourglass-half"></i>
                </div>
            </div>
            <div class="stat-card" onclick="document.querySelector('[data-tab=\'orders\']').click()">
                <div class="stat-info">
                    <h4><i class="fas fa-check-circle"></i> Completed Orders</h4>
                    <div class="stat-number" id="completed-orders"><?php echo $summary['completed_orders'] ?? 0; ?></div>
                </div>
                <div class="stat-icon">
                    <i class="fas fa-check-double"></i>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-info">
                    <h4><i class="fas fa-bullseye"></i> Current ATM</h4>
                    <div class="stat-number" id="atm-strike-display">-</div>
                </div>
                <div class="stat-icon">
                    <i class="fas fa-crosshairs"></i>
                </div>
            </div>
        </div>

        <div id="trade-tab" class="tab-content active">
            <div class="trading-panel">
                <div class="panel-header">
                    <h3><i class="fas fa-bolt"></i> Quick Order Entry</h3>
                    <div class="order-controls">
                        <select id="quick-symbol">
                            <option value="NIFTY">🇮🇳 NIFTY 50</option>
                            <option value="BANKNIFTY">🏦 BANK NIFTY</option>
                            <option value="FINNIFTY">💰 FIN NIFTY</option>
                            <option value="MIDCPNIFTY">📊 MIDCP NIFTY</option>
                        </select>
                        <select id="quick-expiry"></select>
                    </div>
                </div>
                <div class="order-entry">
                    <div class="order-form-row">
                        <div class="form-field">
                            <label><i class="fas fa-chart-line"></i> Option Type</label>
                            <select id="order-type-select">
                                <option value="CE">📈 CALL (CE)</option>
                                <option value="PE">📉 PUT (PE)</option>
                            </select>
                        </div>
                        <div class="form-field">
                            <label><i class="fas fa-hashtag"></i> Strike Price</label>
                            <input type="number" id="order-strike-input" placeholder="Enter strike price">
                        </div>
                        <div class="form-field">
                            <label><i class="fas fa-exchange-alt"></i> Action</label>
                            <select id="order-action">
                                <option value="BUY">🟢 BUY</option>
                                <option value="SELL">🔴 SELL</option>
                            </select>
                        </div>
                        <div class="form-field">
                            <label><i class="fas fa-layer-group"></i> Quantity</label>
                            <input type="number" id="order-quantity" value="1" min="1" step="1">
                        </div>
                        <div class="form-field">
                            <label><i class="fas fa-tag"></i> Order Type</label>
                            <select id="order-type">
                                <option value="MARKET">🚀 MARKET</option>
                                <option value="LIMIT">⚡ LIMIT</option>
                            </select>
                        </div>
                        <div class="form-field" id="price-field" style="display:none;">
                            <label><i class="fas fa-dollar-sign"></i> Limit Price</label>
                            <input type="number" id="order-price" step="0.05" placeholder="Enter limit price">
                        </div>
                    </div>
                    <button class="place-order-btn" onclick="placeQuickOrder()">
                        <i class="fas fa-paper-plane"></i> Place Order
                    </button>
                </div>
            </div>

            <div class="trading-panel">
                <div class="panel-header">
                    <h3><i class="fas fa-table"></i> Option Chain</h3>
                    <div class="order-controls">
                        <span id="last-update" style="font-size:0.75rem; color:#6b7280;"></span>
                        <button id="atmJumpBtn" class="action-btn atm-btn" title="Jump to ATM Strike">
                            <i class="fas fa-bullseye"></i> ATM
                        </button>
                        <button id="refreshChainBtn" class="action-btn" title="Refresh Option Chain">
                            <i class="fas fa-sync-alt"></i> Refresh
                        </button>
                    </div>
                </div>
                <div class="option-chain-wrapper" id="option-chain-wrapper">
                    <table class="option-table" id="option-table">
                        <thead>
                            <tr>
                                <th rowspan="2" style="vertical-align: middle; width: 100px;">🎯 Strike</th>
                                <th colspan="3" style="background: linear-gradient(135deg, #ecfdf5, #d1fae5);">📈 CALL (CE)</th>
                                <th colspan="3" style="background: linear-gradient(135deg, #fff7ed, #ffedd5);">📉 PUT (PE)</th>
                            </tr>
                            <tr>
                                <th>💰 LTP</th>
                                <th>📊 OI</th>
                                <th>⚡ Action</th>
                                <th>💰 LTP</th>
                                <th>📊 OI</th>
                                <th>⚡ Action</th>
                            </tr>
                        </thead>
                        <tbody id="option-chain-body">
                            <tr><td colspan="7" class="loading"><i class="fas fa-spinner fa-spin"></i> Loading option chain...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div id="orders-tab" class="tab-content" style="display:none;">
            <div class="orders-section">
                <div class="panel-header">
                    <h3><i class="fas fa-history"></i> My Orders</h3>
                    <button onclick="loadOrders()" class="action-btn">
                        <i class="fas fa-sync-alt"></i> Refresh
                    </button>
                </div>
                <div style="overflow-x: auto;">
                    <table class="orders-table" id="orders-table">
                        <thead>
                            <tr>
                                <th>🕐 Time</th>
                                <th>📈 Symbol</th>
                                <th>📝 Details</th>
                                <th>🔢 Qty</th>
                                <th>💰 Price</th>
                                <th>📊 Status</th>
                                <th>⚙️ Action</th>
                            </tr>
                        </thead>
                        <tbody id="orders-list">
                            <tr><td colspan="7" class="loading"><i class="fas fa-spinner fa-spin"></i> Loading orders...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div id="activity-tab" class="tab-content" style="display:none;">
            <div class="log-section">
                <div class="panel-header">
                    <h3><i class="fas fa-clipboard-list"></i> User Activity Log</h3>
                    <button id="clearLogBtn" class="clear-log-btn">
                        <i class="fas fa-trash-alt"></i> Clear Log
                    </button>
                </div>
                <div style="overflow-x: auto; max-height: 500px; overflow-y: auto;">
                    <table class="log-table" id="log-table">
                        <thead>
                            <tr>
                                <th>🕐 Timestamp</th>
                                <th>👤 User</th>
                                <th>⚡ Action</th>
                                <th>📝 Details</th>
                            </tr>
                        </thead>
                        <tbody id="log-list">
                            <tr><td colspan="4" class="loading"><i class="fas fa-spinner fa-spin"></i> Loading activity...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div id="strategies-tab" class="tab-content" style="display:none;">
            <div class="trading-panel">
                <div class="panel-header">
                    <h3><i class="fas fa-cubes"></i> Strategy Builder</h3>
                </div>
                <div style="padding:1.5rem;">
                    <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(200px,1fr)); gap:1rem; margin-bottom:1.5rem;">
                        <button onclick="loadPresetStrategy('straddle')" class="action-btn" style="background: linear-gradient(135deg, #667eea, #764ba2);">📊 ATM Straddle</button>
                        <button onclick="loadPresetStrategy('strangle')" class="action-btn" style="background: linear-gradient(135deg, #667eea, #764ba2);">🎯 OTM Strangle</button>
                        <button onclick="loadPresetStrategy('iron_condor')" class="action-btn" style="background: linear-gradient(135deg, #667eea, #764ba2);">🦅 Iron Condor</button>
                        <button onclick="loadPresetStrategy('butterfly')" class="action-btn" style="background: linear-gradient(135deg, #667eea, #764ba2);">🦋 Butterfly</button>
                    </div>
                    <div id="strategy-legs">
                        <div class="leg-item" style="display:flex; gap:0.5rem; margin-bottom:0.5rem; flex-wrap:wrap;">
                            <select style="padding:0.5rem; border:2px solid #e5e7eb; border-radius:0.5rem;">
                                <option value="CE">📈 CE</option>
                                <option value="PE">📉 PE</option>
                            </select>
                            <select style="padding:0.5rem; border:2px solid #e5e7eb; border-radius:0.5rem;">
                                <option value="BUY">🟢 BUY</option>
                                <option value="SELL">🔴 SELL</option>
                            </select>
                            <input type="number" placeholder="Strike" style="padding:0.5rem; border:2px solid #e5e7eb; border-radius:0.5rem; width:100px;">
                            <input type="number" placeholder="Premium" step="0.05" style="padding:0.5rem; border:2px solid #e5e7eb; border-radius:0.5rem; width:100px;">
                            <input type="number" placeholder="Qty" value="1" style="padding:0.5rem; border:2px solid #e5e7eb; border-radius:0.5rem; width:80px;">
                            <button onclick="this.parentElement.remove()" style="background:#ef4444; color:white; border:none; border-radius:0.5rem; padding:0.5rem 1rem; cursor:pointer;">✖</button>
                        </div>
                    </div>
                    <button onclick="addStrategyLeg()" class="action-btn" style="background: linear-gradient(135deg, #667eea, #764ba2); margin-top:0.5rem;">
                        <i class="fas fa-plus"></i> Add Leg
                    </button>
                    <button onclick="calculatePayoff()" class="place-order-btn" style="margin-top:1rem;">
                        <i class="fas fa-chart-line"></i> Calculate Payoff
                    </button>
                    <canvas id="payoff-chart" style="margin-top:1.5rem; max-height:350px;"></canvas>
                </div>
            </div>
        </div>

        <div id="settings-tab" class="tab-content" style="display:none;">
            <div class="trading-panel">
                <div class="panel-header">
                    <h3><i class="fas fa-cog"></i> API Settings</h3>
                </div>
                <div style="padding:1.5rem;">
                    <form id="dhan-settings-form">
                        <div class="form-field" style="margin-bottom:1rem;">
                            <label><i class="fas fa-id-card"></i> Dhan Client ID</label>
                            <input type="text" id="dhan-client-id" value="<?php echo htmlspecialchars($user['dhan_client_id'] ?? ''); ?>" placeholder="Enter your Dhan Client ID">
                        </div>
                        <div class="form-field" style="margin-bottom:1rem;">
                            <label><i class="fas fa-key"></i> Dhan Access Token</label>
                            <input type="password" id="dhan-access-token" value="<?php echo htmlspecialchars($user['dhan_access_token'] ?? ''); ?>" placeholder="Enter your Dhan Access Token">
                        </div>
                        <button type="submit" class="place-order-btn">
                            <i class="fas fa-save"></i> Save Settings
                        </button>
                    </form>
                    <div style="margin-top:1rem; padding:1rem; background:#f3f4f6; border-radius:0.5rem;">
                        <small class="text-muted">
                            <i class="fas fa-info-circle"></i> 
                            Don't have API credentials? 
                            <a href="https://dhan.co/" target="_blank" style="color:#667eea;">Get from Dhan</a>
                        </small>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div id="order-modal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-check-circle"></i> Confirm Order</h3>
                <span class="modal-close" onclick="closeModal()">&times;</span>
            </div>
            <div id="modal-details"></div>
            <button onclick="confirmOrder()" class="place-order-btn" style="width:100%; margin-top:1rem;">
                <i class="fas fa-paper-plane"></i> Confirm Order
            </button>
        </div>
    </div>

    <script>
    // Global variables
    let currentSymbol = 'NIFTY';
    let currentExpiry = '';
    let currentOptionChain = {};
    let pendingOrder = null;
    let currentATMStrike = null;
    let isRefreshing = false;
    let autoRefreshInterval = null;
    let payoffChart = null;
    
    const loggedInUser = '<?php echo htmlspecialchars($user['username']); ?>';
    let activityLog = [];

    const atmJumpBtn = document.getElementById('atmJumpBtn');
    const refreshChainBtn = document.getElementById('refreshChainBtn');
    const optionTableBody = document.getElementById('option-chain-body');
    const logList = document.getElementById('log-list');
    const clearLogBtn = document.getElementById('clearLogBtn');
    const userDhanClientId = '<?php echo htmlspecialchars($user['dhan_client_id'] ?? ''); ?>';
    const userDhanAccessToken = '<?php echo htmlspecialchars($user['dhan_access_token'] ?? ''); ?>';
    const optionChainWrapper = document.getElementById('option-chain-wrapper');

    // ============================================
    // AUTO-SCROLL FUNCTIONS
    // ============================================
    
    // Scroll to option chain table smoothly (triggered on index/expiry change)
    function scrollToOptionChain() {
        if (optionChainWrapper) {
            optionChainWrapper.scrollIntoView({ 
                behavior: 'smooth', 
                block: 'start',
                inline: 'nearest'
            });
            // Visual feedback
            optionChainWrapper.style.transition = 'all 0.3s';
            optionChainWrapper.style.boxShadow = '0 0 0 2px #667eea';
            setTimeout(function() {
                optionChainWrapper.style.boxShadow = '';
            }, 1000);
            console.log('Scrolled to option chain');
        }
    }
    
    // Scroll to ATM strike after data loads
    function scrollToATMStrike() {
        if (!currentATMStrike) {
            // If no ATM strike, scroll to middle of table
            if (optionChainWrapper) {
                const middlePosition = optionChainWrapper.scrollHeight / 3;
                optionChainWrapper.scrollTo({
                    top: middlePosition,
                    behavior: 'smooth'
                });
            }
            return;
        }
        
        const rows = document.querySelectorAll('#option-chain-body tr');
        for (let i = 0; i < rows.length; i++) {
            const strikeCell = rows[i].querySelector('.strike-price');
            if (strikeCell) {
                const strikeValue = parseInt(strikeCell.innerText.replace(/,/g, ''));
                if (strikeValue === currentATMStrike) {
                    rows[i].scrollIntoView({ behavior: 'smooth', block: 'center' });
                    rows[i].classList.add('highlight-atm');
                    setTimeout(function() {
                        rows[i].classList.remove('highlight-atm');
                    }, 1200);
                    console.log('Scrolled to ATM strike:', currentATMStrike);
                    break;
                }
            }
        }
    }
    
    // Helper: Highlight strike row
    function highlightStrikeRow(strikeValue) {
        const rows = document.querySelectorAll('#option-chain-body tr');
        for (let i = 0; i < rows.length; i++) {
            const strikeCell = rows[i].querySelector('.strike-price');
            if (strikeCell) {
                const currentStrike = parseInt(strikeCell.innerText.replace(/,/g, ''));
                if (currentStrike === parseInt(strikeValue)) {
                    rows[i].classList.add('strike-flash');
                    setTimeout(() => rows[i].classList.remove('strike-flash'), 800);
                    rows[i].scrollIntoView({ behavior: 'smooth', block: 'center' });
                    break;
                }
            }
        }
    }

    // Activity Log Functions
    function addLogEntry(action, details) {
        const now = new Date();
        const timestamp = now.toLocaleString();
        activityLog.unshift({ timestamp, user: loggedInUser, action, details });
        renderLog();
        if (activityLog.length > 200) activityLog.pop();
        
        try {
            localStorage.setItem('activityLog_' + loggedInUser, JSON.stringify(activityLog.slice(0, 100)));
        } catch(e) {}
    }

    function renderLog() {
        if (!logList) return;
        if (activityLog.length === 0) {
            logList.innerHTML = '<tr><td colspan="4" class="loading"><i class="fas fa-inbox"></i> No activity yet</td></tr>';
            return;
        }
        let html = '';
        for (let i = 0; i < Math.min(activityLog.length, 100); i++) {
            const entry = activityLog[i];
            html += '<tr>' +
                '<td style="white-space: nowrap;"><i class="far fa-clock"></i> ' + escapeHtml(entry.timestamp) + '</td>' +
                '<td><strong><i class="fas fa-user-circle"></i> ' + escapeHtml(entry.user) + '</strong></td>' +
                '<td><span class="status status-placed">' + escapeHtml(entry.action) + '</span></td>' +
                '<td>' + escapeHtml(entry.details) + '</td>' +
            '</tr>';
        }
        logList.innerHTML = html;
    }

    function clearLog() {
        if (confirm('Are you sure you want to clear all activity logs?')) {
            activityLog = [];
            renderLog();
            localStorage.removeItem('activityLog_' + loggedInUser);
            showToast('Activity log cleared', 'info');
        }
    }
    if (clearLogBtn) clearLogBtn.addEventListener('click', clearLog);

    function escapeHtml(str) {
        if (!str) return '';
        return str.replace(/[&<>]/g, function(m) {
            if (m === '&') return '&amp;';
            if (m === '<') return '&lt;';
            if (m === '>') return '&gt;';
            return m;
        });
    }

    function loadSavedActivityLog() {
        try {
            const saved = localStorage.getItem('activityLog_' + loggedInUser);
            if (saved) {
                activityLog = JSON.parse(saved);
                renderLog();
            }
        } catch(e) {}
    }

    // Tab switching
    const tabs = document.querySelectorAll('.nav-tab');
    for (let i = 0; i < tabs.length; i++) {
        tabs[i].addEventListener('click', function() {
            const tabName = this.dataset.tab;
            for (let j = 0; j < tabs.length; j++) {
                tabs[j].classList.remove('active');
            }
            this.classList.add('active');
            const contents = document.querySelectorAll('.tab-content');
            for (let j = 0; j < contents.length; j++) {
                contents[j].style.display = 'none';
            }
            document.getElementById(tabName + '-tab').style.display = 'block';
            if (tabName === 'orders') loadOrders();
            if (tabName === 'activity') loadSavedActivityLog();
        });
    }

    const orderTypeSelect = document.getElementById('order-type');
    if (orderTypeSelect) {
        orderTypeSelect.addEventListener('change', function() {
            const priceField = document.getElementById('price-field');
            priceField.style.display = this.value === 'LIMIT' ? 'block' : 'none';
        });
    }

    // ATM Jump
    function jumpToATMStrike() {
        if (!currentATMStrike) {
            showToast('No ATM strike found yet', 'info');
            return;
        }
        const rows = document.querySelectorAll('#option-chain-body tr');
        for (let i = 0; i < rows.length; i++) {
            const strikeCell = rows[i].querySelector('.strike-price');
            if (strikeCell) {
                const strikeValue = parseInt(strikeCell.innerText.replace(/,/g, ''));
                if (strikeValue === currentATMStrike) {
                    rows[i].scrollIntoView({ behavior: 'smooth', block: 'center' });
                    rows[i].classList.add('highlight-atm');
                    setTimeout(function() {
                        rows[i].classList.remove('highlight-atm');
                    }, 1200);
                    showToast('Jumped to ATM Strike: ' + currentATMStrike.toLocaleString(), 'success');
                    break;
                }
            }
        }
    }
    if (atmJumpBtn) atmJumpBtn.addEventListener('click', jumpToATMStrike);

    // Refresh Option Chain
    async function refreshOptionChain(showToastMsg = true) {
        if (!currentExpiry || isRefreshing) return;
        isRefreshing = true;
        if (refreshChainBtn) refreshChainBtn.classList.add('loading');
        if (optionTableBody) optionTableBody.style.opacity = '0.6';
        try {
            await loadOptionChain();
            if (showToastMsg) showToast('📊 Option chain updated', 'success');
        } catch (error) {
            console.error('Refresh error:', error);
            if (showToastMsg) showToast('Failed to refresh data', 'error');
        } finally {
            isRefreshing = false;
            if (refreshChainBtn) refreshChainBtn.classList.remove('loading');
            if (optionTableBody) optionTableBody.style.opacity = '1';
        }
    }
    if (refreshChainBtn) refreshChainBtn.addEventListener('click', function() { refreshOptionChain(true); });

    // Load Expiry List with AUTO-SCROLL after selection
    async function loadExpiryList() {
        const symbolSelect = document.getElementById('quick-symbol');
        const symbol = symbolSelect ? symbolSelect.value : 'NIFTY';
        currentSymbol = symbol;
        try {
            const response = await fetch('api/dhan_api.php?action=expiry&symbol=' + symbol);
            const data = await response.json();
            const expirySelect = document.getElementById('quick-expiry');
            if (data.success && data.data && data.data.length > 0) {
                expirySelect.innerHTML = '<option value="">Select Expiry</option>';
                for (let i = 0; i < data.data.length; i++) {
                    const option = document.createElement('option');
                    option.value = data.data[i];
                    option.textContent = data.data[i];
                    expirySelect.appendChild(option);
                }
                if (data.data.length > 0) {
                    currentExpiry = data.data[0];
                    expirySelect.value = currentExpiry;
                    await loadOptionChain();
                    // AUTO-SCROLL: After loading data, scroll to option chain
                    setTimeout(function() {
                        scrollToOptionChain();
                    }, 300);
                }
            } else {
                expirySelect.innerHTML = '<option value="">No expiry data</option>';
                showToast('Failed to load expiry data', 'error');
            }
        } catch (error) {
            console.error('Error loading expiry:', error);
            showToast('Error loading expiry list', 'error');
        }
    }

    // Load Option Chain
    async function loadOptionChain() {
        if (!currentExpiry) return;
        const tbody = document.getElementById('option-chain-body');
        tbody.innerHTML = '<tr><td colspan="7" class="loading"><i class="fas fa-spinner fa-spin"></i> Loading option chain...</td></tr>';
        try {
            const response = await fetch('api/dhan_api.php?action=optionchain&symbol=' + currentSymbol + '&expiry=' + currentExpiry);
            const data = await response.json();
            if (data.success && data.data && Object.keys(data.data).length > 0) {
                currentOptionChain = data.data;
                renderOptionChain(data.data);
                updateLastUpdateTime();
                // AUTO-SCROLL: After loading option chain, scroll to ATM strike
                setTimeout(function() {
                    scrollToATMStrike();
                }, 300);
            } else {
                tbody.innerHTML = '<tr><td colspan="7" class="loading"><i class="fas fa-exclamation-triangle"></i> No data available</td></tr>';
            }
        } catch (error) {
            console.error('Error loading option chain:', error);
            tbody.innerHTML = '<tr><td colspan="7" class="loading"><i class="fas fa-exclamation-circle"></i> Error loading data</td></tr>';
            showToast('Failed to load option chain', 'error');
        }
    }

    function renderOptionChain(data) {
        const tbody = document.getElementById('option-chain-body');
        const strikes = Object.keys(data).sort(function(a, b) {
            return parseFloat(a) - parseFloat(b);
        });
        if (strikes.length === 0) {
            tbody.innerHTML = '<tr><td colspan="7" class="loading">No data available</td></tr>';
            return;
        }
        
        // Find ATM strike
        let minDiff = Infinity;
        let atmStrike = null;
        for (let s = 0; s < strikes.length; s++) {
            const strike = strikes[s];
            const ceLTP = data[strike].ce ? (data[strike].ce.ltp || 0) : 0;
            const peLTP = data[strike].pe ? (data[strike].pe.ltp || 0) : 0;
            if (ceLTP > 0 && peLTP > 0) {
                const diff = Math.abs(ceLTP - peLTP);
                if (diff < minDiff) {
                    minDiff = diff;
                    atmStrike = parseFloat(strike);
                }
            }
        }
        // Fallback: use strike with highest OI
        if (!atmStrike && strikes.length > 0) {
            let maxOI = 0;
            for (let s = 0; s < strikes.length; s++) {
                const strike = strikes[s];
                const ceOI = data[strike].ce ? (data[strike].ce.oi || 0) : 0;
                const peOI = data[strike].pe ? (data[strike].pe.oi || 0) : 0;
                if (ceOI + peOI > maxOI) {
                    maxOI = ceOI + peOI;
                    atmStrike = parseFloat(strike);
                }
            }
        }
        
        currentATMStrike = atmStrike;
        const atmDisplay = document.getElementById('atm-strike-display');
        if (atmDisplay) atmDisplay.textContent = atmStrike ? atmStrike.toLocaleString() : '-';
        
        let html = '';
        for (let s = 0; s < strikes.length; s++) {
            const strike = strikes[s];
            const strikeData = data[strike];
            const ce = strikeData.ce || {};
            const pe = strikeData.pe || {};
            const isATM = parseFloat(strike) === atmStrike;
            const ceLTP = ce.ltp ? '₹' + ce.ltp.toFixed(2) : '-';
            const peLTP = pe.ltp ? '₹' + pe.ltp.toFixed(2) : '-';
            const ceOI = ce.oi ? formatNumber(ce.oi) : '-';
            const peOI = pe.oi ? formatNumber(pe.oi) : '-';
            const ceDisabled = !ce.ltp;
            const peDisabled = !pe.ltp;
            
            html += '<tr ' + (isATM ? 'class="atm-row"' : '') + ' data-strike="' + strike + '" onclick="selectStrikeRow(' + strike + ')">';
            html += '<td class="strike-price"><strong>' + parseInt(strike).toLocaleString() + '</strong></td>';
            html += '<td class="ltp-value ltp-call">' + ceLTP + '</td>';
            html += '<td class="oi-value"><i class="fas fa-chart-bar"></i> ' + ceOI + '</td>';
            html += '<td>';
            if (!ceDisabled) {
                html += '<button class="btn-buy-ce" onclick="event.stopPropagation(); quickBuyCE(' + strike + ', ' + ce.ltp + ')"><i class="fas fa-arrow-up"></i> BUY CE</button>';
            } else {
                html += '<button class="btn-buy-ce disabled" disabled><i class="fas fa-ban"></i> NO CE</button>';
            }
            html += '</td>';
            html += '<td class="ltp-value ltp-put">' + peLTP + '</td>';
            html += '<td class="oi-value"><i class="fas fa-chart-bar"></i> ' + peOI + '</td>';
            html += '<td>';
            if (!peDisabled) {
                html += '<button class="btn-buy-pe" onclick="event.stopPropagation(); quickBuyPE(' + strike + ', ' + pe.ltp + ')"><i class="fas fa-arrow-down"></i> BUY PE</button>';
            } else {
                html += '<button class="btn-buy-pe disabled" disabled><i class="fas fa-ban"></i> NO PE</button>';
            }
            html += '</td></tr>';
        }
        tbody.innerHTML = html;
    }

    function selectStrikeRow(strike) {
        document.getElementById('order-strike-input').value = strike;
        showToast('Strike ' + parseInt(strike).toLocaleString() + ' selected', 'info');
    }

    // Quick Buy Functions
    function quickBuyCE(strike, ltp) {
        highlightStrikeRow(strike);
        addLogEntry('STRIKE SELECTED', currentSymbol + ' ' + strike + ' CE (Call) at ₹' + ltp);
        
        document.getElementById('order-type-select').value = 'CE';
        document.getElementById('order-strike-input').value = strike;
        document.getElementById('order-action').value = 'BUY';
        document.getElementById('order-price').value = ltp;
        const orderEntryDiv = document.querySelector('.order-entry');
        orderEntryDiv.style.background = 'linear-gradient(135deg, #d1fae5, #a7f3d0)';
        setTimeout(function() { orderEntryDiv.style.background = 'linear-gradient(135deg, #fffbeb, #fef3c7)'; }, 1000);
        showToast('📈 CALL selected: Strike ' + parseInt(strike).toLocaleString() + ' at ₹' + ltp, 'success');
    }
    
    function quickBuyPE(strike, ltp) {
        highlightStrikeRow(strike);
        addLogEntry('STRIKE SELECTED', currentSymbol + ' ' + strike + ' PE (Put) at ₹' + ltp);
        
        document.getElementById('order-type-select').value = 'PE';
        document.getElementById('order-strike-input').value = strike;
        document.getElementById('order-action').value = 'BUY';
        document.getElementById('order-price').value = ltp;
        const orderEntryDiv = document.querySelector('.order-entry');
        orderEntryDiv.style.background = 'linear-gradient(135deg, #fed7aa, #fdba74)';
        setTimeout(function() { orderEntryDiv.style.background = 'linear-gradient(135deg, #fffbeb, #fef3c7)'; }, 1000);
        showToast('📉 PUT selected: Strike ' + parseInt(strike).toLocaleString() + ' at ₹' + ltp, 'success');
    }

    // Order placement
    async function placeQuickOrder() {
        const optionType = document.getElementById('order-type-select').value;
        const strikePrice = document.getElementById('order-strike-input').value;
        const action = document.getElementById('order-action').value;
        const quantity = parseInt(document.getElementById('order-quantity').value);
        const orderType = document.getElementById('order-type').value;
        const limitPrice = parseFloat(document.getElementById('order-price').value || 0);
        
        if (!strikePrice) { showToast('Please enter strike price', 'error'); return; }
        if (!quantity || quantity <= 0) { showToast('Please enter valid quantity', 'error'); return; }
        if (quantity > 1000) { showToast('Maximum quantity is 1000', 'error'); return; }
        if (orderType === 'LIMIT' && (!limitPrice || limitPrice <= 0)) { showToast('Price required for LIMIT orders', 'error'); return; }
        if (!userDhanClientId || !userDhanAccessToken) {
            showToast('Please configure your Dhan API credentials in Settings tab first', 'error');
            const settingsTab = document.querySelector('[data-tab="settings"]');
            if (settingsTab) settingsTab.click();
            return;
        }
        
        // Generate security ID
        const expiryClean = currentExpiry.replace(/-/g, '');
        const securityId = currentSymbol + expiryClean + strikePrice + optionType;
        
        pendingOrder = {
            securityId: securityId,
            symbol: currentSymbol,
            expiry: currentExpiry,
            strike: strikePrice,
            optionType: optionType,
            transactionType: action,
            quantity: quantity,
            orderType: orderType,
            price: orderType === 'LIMIT' ? limitPrice : null,
            displayPrice: orderType === 'LIMIT' ? limitPrice : 'MARKET'
        };
        showOrderConfirmation(pendingOrder);
    }
    
    function showOrderConfirmation(order) {
        const modal = document.getElementById('order-modal');
        const modalDetails = document.getElementById('modal-details');
        const orderTypeDisplay = order.orderType === 'LIMIT' ? 'LIMIT @ ₹' + order.price.toFixed(2) : 'MARKET';
        const actionDisplay = order.transactionType === 'BUY' ? 'BUY' : 'SELL';
        const optionDisplay = order.optionType === 'CE' ? 'CALL (CE)' : 'PUT (PE)';
        const optionColor = order.optionType === 'CE' ? '#059669' : '#ea580c';
        modalDetails.innerHTML = '<div style="margin-bottom:1rem; padding:1rem; background:#f8fafc; border-radius:0.5rem; border-left:4px solid ' + optionColor + ';">' +
            '<table style="width:100%; font-size:0.875rem;">' +
            '<tr><td style="padding:4px 0;"><strong>Symbol:</strong></td><td>' + order.symbol + '</td></tr>' +
            '<tr><td style="padding:4px 0;"><strong>Expiry:</strong></td><td>' + order.expiry + '</td></tr>' +
            '<tr><td style="padding:4px 0;"><strong>Strike:</strong></td><td>' + parseInt(order.strike).toLocaleString() + '</td></tr>' +
            '<tr><td style="padding:4px 0;"><strong>Option:</strong></td><td><span style="color:' + optionColor + '; font-weight:bold;">' + optionDisplay + '</span></td></tr>' +
            '<tr><td style="padding:4px 0;"><strong>Action:</strong></td><td><span style="color:' + (order.transactionType === 'BUY' ? '#10b981' : '#ef4444') + '; font-weight:bold;">' + actionDisplay + '</span></td></tr>' +
            '<tr><td style="padding:4px 0;"><strong>Quantity:</strong></td><td>' + order.quantity + '</td></tr>' +
            '<tr><td style="padding:4px 0;"><strong>Order Type:</strong></td><td>' + orderTypeDisplay + '</td></tr>' +
            '</table>' +
            '</div><p style="font-size:0.75rem; color:#6b7280; text-align:center;">Please verify details before confirming.</p>';
        modal.classList.add('active');
    }
    
    async function confirmOrder() {
        if (!pendingOrder) { closeModal(); return; }
        closeModal();
        
        const orderPayload = {
            dhanClientId: userDhanClientId,
            transactionType: pendingOrder.transactionType,
            exchangeSegment: 'NSE_FNO',
            productType: 'INTRADAY',
            orderType: pendingOrder.orderType,
            validity: 'DAY',
            securityId: pendingOrder.securityId,
            quantity: pendingOrder.quantity.toString(),
            price: pendingOrder.orderType === 'LIMIT' ? pendingOrder.price.toString() : '0'
        };
        
        const submitBtn = document.querySelector('.place-order-btn');
        const originalText = submitBtn.innerHTML;
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Placing Order...';
        submitBtn.disabled = true;
        
        try {
            const response = await fetch('api/place_order_secure.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(orderPayload)
            });
            const result = await response.json();
            if (result.success) {
                showToast('✅ Order placed successfully! Order ID: ' + (result.order_id || 'N/A'), 'success');
                const orderDesc = pendingOrder.symbol + ' ' + parseInt(pendingOrder.strike).toLocaleString() + ' ' + pendingOrder.optionType + ' ' + pendingOrder.transactionType + ' Qty:' + pendingOrder.quantity + ' @ ' + pendingOrder.displayPrice;
                addLogEntry('ORDER PLACED', orderDesc);
                document.getElementById('order-strike-input').value = '';
                document.getElementById('order-quantity').value = '1';
                document.getElementById('order-price').value = '';
                loadOrders();
                updateStats();
                refreshOptionChain(false);
            } else {
                showToast('❌ Order failed: ' + result.message, 'error');
                addLogEntry('ORDER FAILED', result.message);
            }
        } catch (error) {
            showToast('Network error: ' + error.message, 'error');
            addLogEntry('ORDER ERROR', error.message);
        } finally {
            submitBtn.innerHTML = originalText;
            submitBtn.disabled = false;
            pendingOrder = null;
        }
    }
    
    function closeModal() {
        const modal = document.getElementById('order-modal');
        modal.classList.remove('active');
        pendingOrder = null;
    }
    const modal = document.getElementById('order-modal');
    if (modal) {
        modal.addEventListener('click', function(e) {
            if (e.target === this) closeModal();
        });
    }

    function showToast(message, type) {
        if (!type) type = 'info';
        const existingToasts = document.querySelectorAll('.toast-notification');
        for (let i = 0; i < existingToasts.length; i++) {
            existingToasts[i].remove();
        }
        const toast = document.createElement('div');
        toast.className = 'toast-notification toast-' + type;
        toast.innerHTML = '<i class="fas fa-' + (type === 'success' ? 'check-circle' : type === 'error' ? 'exclamation-circle' : 'info-circle') + '"></i> ' + message;
        document.body.appendChild(toast);
        setTimeout(function() {
            toast.style.animation = 'slideOutDown 0.3s ease';
            setTimeout(function() { toast.remove(); }, 300);
        }, 3000);
    }

    // Orders Management
    async function loadOrders() {
        try {
            const response = await fetch('api/order_manager.php?action=get_orders');
            const data = await response.json();
            if (data.success) renderOrders(data.orders);
        } catch (error) {
            console.error('Error loading orders:', error);
        }
    }

    function renderOrders(orders) {
        const tbody = document.getElementById('orders-list');
        if (!orders || orders.length === 0) {
            tbody.innerHTML = '<tr><td colspan="7" class="loading"><i class="fas fa-inbox"></i> No orders found</td></tr>';
            return;
        }
        let html = '';
        for (let i = 0; i < orders.length; i++) {
            const order = orders[i];
            const statusClass = 'status-' + (order.status || 'pending').toLowerCase();
            const statusIcon = order.status === 'COMPLETED' ? '✅' : order.status === 'PENDING' ? '⏳' : order.status === 'CANCELLED' ? '❌' : '📋';
            const orderDetails = (order.symbol || '') + ' ' + (order.strike ? parseInt(order.strike).toLocaleString() : '') + ' ' + (order.option_type || '');
            html += '<tr>' +
                '<td style="white-space: nowrap;">' + new Date(order.created_at).toLocaleString() + '</td>' +
                '<td><strong>' + (order.symbol || '-') + '</strong></td>' +
                '<td>' + orderDetails + '<br><small>' + (order.transaction_type || '-') + ' | ' + (order.order_type || '-') + '</small></td>' +
                '<td>' + (order.quantity || 0) + '</td>' +
                '<td>' + (order.price ? '₹' + order.price : 'MARKET') + '</td>' +
                '<td><span class="status ' + statusClass + '">' + statusIcon + ' ' + (order.status || 'PENDING') + '</span></td>' +
                '<td>' + ((order.status === 'PENDING' || order.status === 'PLACED') ? '<button class="cancel-order" onclick="cancelOrder(' + order.id + ', \'' + orderDetails + '\')"><i class="fas fa-times"></i> Cancel</button>' : '-') + '</td>' +
            '</tr>';
        }
        tbody.innerHTML = html;
    }

    async function cancelOrder(orderId, orderDesc) {
        if (!confirm('Are you sure you want to cancel this order?')) return;
        try {
            const response = await fetch('api/order_manager.php?action=cancel_order', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ order_id: orderId })
            });
            const data = await response.json();
            if (data.success) {
                showToast('Order cancelled successfully', 'success');
                addLogEntry('ORDER CANCELLED', orderDesc);
                loadOrders();
                updateStats();
            } else {
                showToast('Failed to cancel order: ' + (data.message || 'Unknown error'), 'error');
            }
        } catch (error) {
            showToast('Failed to cancel order', 'error');
        }
    }

    async function updateStats() {
        try {
            const response = await fetch('api/order_manager.php?action=get_summary');
            const data = await response.json();
            if (data.success && data.summary) {
                const todayOrders = document.getElementById('today-orders');
                const pendingOrders = document.getElementById('pending-orders');
                const completedOrders = document.getElementById('completed-orders');
                if (todayOrders) todayOrders.textContent = data.summary.today_trades || 0;
                if (pendingOrders) pendingOrders.textContent = data.summary.pending_orders || 0;
                if (completedOrders) completedOrders.textContent = data.summary.completed_orders || 0;
            }
        } catch (error) {
            console.error('Error updating stats:', error);
        }
    }

    // Utility Functions
    function formatNumber(num) {
        if (num >= 10000000) return (num / 10000000).toFixed(2) + ' Cr';
        if (num >= 100000) return (num / 100000).toFixed(2) + ' L';
        if (num >= 1000) return (num / 1000).toFixed(2) + ' K';
        return num.toLocaleString();
    }
    
    function updateLastUpdateTime() {
        const lastUpdate = document.getElementById('last-update');
        if (lastUpdate) lastUpdate.innerHTML = '<i class="far fa-clock"></i> ' + new Date().toLocaleTimeString();
    }

    // Strategy Functions
    function addStrategyLeg() {
        const container = document.getElementById('strategy-legs');
        const legHtml = '<div class="leg-item" style="display:flex; gap:0.5rem; margin-bottom:0.5rem; flex-wrap:wrap;">' +
            '<select style="padding:0.5rem; border:2px solid #e5e7eb; border-radius:0.5rem;"><option value="CE">📈 CE</option><option value="PE">📉 PE</option></select>' +
            '<select style="padding:0.5rem; border:2px solid #e5e7eb; border-radius:0.5rem;"><option value="BUY">🟢 BUY</option><option value="SELL">🔴 SELL</option></select>' +
            '<input type="number" placeholder="Strike" style="padding:0.5rem; border:2px solid #e5e7eb; border-radius:0.5rem; width:100px;">' +
            '<input type="number" placeholder="Premium" step="0.05" style="padding:0.5rem; border:2px solid #e5e7eb; border-radius:0.5rem; width:100px;">' +
            '<input type="number" placeholder="Qty" value="1" style="padding:0.5rem; border:2px solid #e5e7eb; border-radius:0.5rem; width:80px;">' +
            '<button onclick="this.parentElement.remove()" style="background:#ef4444; color:white; border:none; border-radius:0.5rem; padding:0.5rem 1rem; cursor:pointer;"><i class="fas fa-trash"></i></button>' +
        '</div>';
        container.insertAdjacentHTML('beforeend', legHtml);
    }
    
    function calculatePayoff() {
        const legs = document.querySelectorAll('#strategy-legs .leg-item');
        const strikes = [];
        const premiums = [];
        const qties = [];
        const types = [];
        const actions = [];
        
        for (let i = 0; i < legs.length; i++) {
            const selects = legs[i].querySelectorAll('select');
            const inputs = legs[i].querySelectorAll('input');
            types.push(selects[0].value);
            actions.push(selects[1].value);
            strikes.push(parseFloat(inputs[0].value) || 0);
            premiums.push(parseFloat(inputs[1].value) || 0);
            qties.push(parseInt(inputs[2].value) || 1);
        }
        
        if (strikes.length === 0) {
            showToast('Please add at least one leg', 'error');
            return;
        }
        
        const centerStrike = strikes.reduce((a, b) => a + b, 0) / strikes.length;
        const minPrice = centerStrike - 500;
        const maxPrice = centerStrike + 500;
        const step = 10;
        
        const prices = [];
        const payoffs = [];
        
        for (let price = minPrice; price <= maxPrice; price += step) {
            let totalPayoff = 0;
            for (let i = 0; i < legs.length; i++) {
                let optionPayoff = 0;
                if (types[i] === 'CE') {
                    optionPayoff = Math.max(0, price - strikes[i]);
                } else {
                    optionPayoff = Math.max(0, strikes[i] - price);
                }
                
                const netPayoff = (optionPayoff - premiums[i]) * qties[i];
                if (actions[i] === 'SELL') {
                    totalPayoff -= netPayoff;
                } else {
                    totalPayoff += netPayoff;
                }
            }
            prices.push(price);
            payoffs.push(totalPayoff);
        }
        
        if (payoffChart) payoffChart.destroy();
        const ctx = document.getElementById('payoff-chart').getContext('2d');
        payoffChart = new Chart(ctx, {
            type: 'line',
            data: {
                labels: prices,
                datasets: [{
                    label: 'Strategy Payoff',
                    data: payoffs,
                    borderColor: '#667eea',
                    backgroundColor: 'rgba(102, 126, 234, 0.1)',
                    borderWidth: 3,
                    fill: true,
                    tension: 0.4,
                    pointRadius: 0,
                    pointHoverRadius: 5
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                plugins: {
                    legend: {
                        position: 'top',
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return 'Payoff: ₹' + context.raw.toFixed(2);
                            }
                        }
                    }
                },
                scales: {
                    x: {
                        title: {
                            display: true,
                            text: 'Underlying Price',
                            font: { weight: 'bold' }
                        }
                    },
                    y: {
                        title: {
                            display: true,
                            text: 'Profit/Loss (₹)',
                            font: { weight: 'bold' }
                        },
                        grid: {
                            color: '#e5e7eb'
                        }
                    }
                }
            }
        });
        
        showToast('Payoff chart generated', 'success');
    }
    
    function loadPresetStrategy(type) {
        const container = document.getElementById('strategy-legs');
        container.innerHTML = '';
        
        switch(type) {
            case 'straddle':
                if (currentATMStrike) {
                    addStrategyLegWithValues('CE', 'BUY', currentATMStrike, 100, 1);
                    addStrategyLegWithValues('PE', 'BUY', currentATMStrike, 100, 1);
                    showToast('ATM Straddle loaded at ' + currentATMStrike.toLocaleString(), 'success');
                } else {
                    showToast('Please load option chain first', 'error');
                }
                break;
            case 'strangle':
                if (currentATMStrike) {
                    addStrategyLegWithValues('CE', 'BUY', currentATMStrike + 100, 50, 1);
                    addStrategyLegWithValues('PE', 'BUY', currentATMStrike - 100, 50, 1);
                    showToast('OTM Strangle loaded', 'success');
                } else {
                    showToast('Please load option chain first', 'error');
                }
                break;
            case 'iron_condor':
                if (currentATMStrike) {
                    addStrategyLegWithValues('CE', 'SELL', currentATMStrike + 100, 80, 1);
                    addStrategyLegWithValues('CE', 'BUY', currentATMStrike + 200, 40, 1);
                    addStrategyLegWithValues('PE', 'SELL', currentATMStrike - 100, 80, 1);
                    addStrategyLegWithValues('PE', 'BUY', currentATMStrike - 200, 40, 1);
                    showToast('Iron Condor loaded', 'success');
                } else {
                    showToast('Please load option chain first', 'error');
                }
                break;
            case 'butterfly':
                if (currentATMStrike) {
                    addStrategyLegWithValues('CE', 'BUY', currentATMStrike - 100, 50, 1);
                    addStrategyLegWithValues('CE', 'SELL', currentATMStrike, 100, 2);
                    addStrategyLegWithValues('CE', 'BUY', currentATMStrike + 100, 50, 1);
                    showToast('Butterfly Spread loaded', 'success');
                } else {
                    showToast('Please load option chain first', 'error');
                }
                break;
        }
    }
    
    function addStrategyLegWithValues(type, action, strike, premium, qty) {
        const container = document.getElementById('strategy-legs');
        const legHtml = '<div class="leg-item" style="display:flex; gap:0.5rem; margin-bottom:0.5rem; flex-wrap:wrap;">' +
            '<select style="padding:0.5rem; border:2px solid #e5e7eb; border-radius:0.5rem;"><option value="CE"' + (type === 'CE' ? ' selected' : '') + '>📈 CE</option><option value="PE"' + (type === 'PE' ? ' selected' : '') + '>📉 PE</option></select>' +
            '<select style="padding:0.5rem; border:2px solid #e5e7eb; border-radius:0.5rem;"><option value="BUY"' + (action === 'BUY' ? ' selected' : '') + '>🟢 BUY</option><option value="SELL"' + (action === 'SELL' ? ' selected' : '') + '>🔴 SELL</option></select>' +
            '<input type="number" placeholder="Strike" value="' + strike + '" style="padding:0.5rem; border:2px solid #e5e7eb; border-radius:0.5rem; width:100px;">' +
            '<input type="number" placeholder="Premium" step="0.05" value="' + premium + '" style="padding:0.5rem; border:2px solid #e5e7eb; border-radius:0.5rem; width:100px;">' +
            '<input type="number" placeholder="Qty" value="' + qty + '" style="padding:0.5rem; border:2px solid #e5e7eb; border-radius:0.5rem; width:80px;">' +
            '<button onclick="this.parentElement.remove()" style="background:#ef4444; color:white; border:none; border-radius:0.5rem; padding:0.5rem 1rem; cursor:pointer;"><i class="fas fa-trash"></i></button>' +
        '</div>';
        container.insertAdjacentHTML('beforeend', legHtml);
    }

    // Settings Save
    const settingsForm = document.getElementById('dhan-settings-form');
    if (settingsForm) {
        settingsForm.addEventListener('submit', async function(e) {
            e.preventDefault();
            const clientId = document.getElementById('dhan-client-id').value;
            const accessToken = document.getElementById('dhan-access-token').value;
            
            if (!clientId || !accessToken) {
                showToast('Please enter both Client ID and Access Token', 'error');
                return;
            }
            
            const submitBtn = settingsForm.querySelector('button[type="submit"]');
            const originalText = submitBtn.innerHTML;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Saving...';
            submitBtn.disabled = true;
            
            try {
                const response = await fetch('api/user_settings.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ client_id: clientId, access_token: accessToken })
                });
                const result = await response.json();
                showToast(result.message, result.success ? 'success' : 'error');
                if (result.success) {
                    addLogEntry('API SETTINGS UPDATED', 'Dhan API credentials updated');
                    setTimeout(function() { location.reload(); }, 1500);
                }
            } catch (error) {
                showToast('Error saving credentials', 'error');
            } finally {
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
            }
        });
    }

    // ============================================
    // EVENT LISTENERS FOR AUTO-SCROLL ON INDEX/EXPIRY CHANGE
    // ============================================
    
    const quickSymbol = document.getElementById('quick-symbol');
    if (quickSymbol) {
        quickSymbol.addEventListener('change', function() {
            currentSymbol = this.value;
            loadExpiryList();
            // AUTO-SCROLL: When index changes, scroll to option chain after load
            setTimeout(function() {
                scrollToOptionChain();
            }, 500);
        });
    }
    
    const quickExpiry = document.getElementById('quick-expiry');
    if (quickExpiry) {
        quickExpiry.addEventListener('change', function() {
            currentExpiry = this.value;
            if (currentExpiry) {
                loadOptionChain();
                // AUTO-SCROLL: When expiry changes, scroll to option chain
                setTimeout(function() {
                    scrollToOptionChain();
                }, 500);
            }
        });
    }
    
    // Auto-refresh every 10 seconds
    function startAutoRefresh() {
        if (autoRefreshInterval) clearInterval(autoRefreshInterval);
        autoRefreshInterval = setInterval(function() {
            const tradeTab = document.getElementById('trade-tab');
            const tradeTabVisible = tradeTab ? tradeTab.style.display !== 'none' : false;
            if (tradeTabVisible && currentExpiry && !isRefreshing) {
                refreshOptionChain(false);
            }
        }, 10000);
    }
    
    // Keyboard shortcuts
    document.addEventListener('keydown', function(e) {
        if (e.ctrlKey && e.key === 'r') {
            e.preventDefault();
            if (currentExpiry) refreshOptionChain(true);
        }
        if (e.key === 'Escape') {
            closeModal();
        }
    });
    
    // Initialize
    loadSavedActivityLog();
    loadExpiryList();
    loadOrders();
    startAutoRefresh();
    
    setInterval(updateStats, 30000);
    </script>
</body>
</html>