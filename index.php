<?php
/**
 * Main entry point of the application
 */

require_once 'config/config.php';
require_once 'includes/auth.php';

$auth = new Auth();

// If user is logged in, redirect to dashboard
if ($auth->isLoggedIn()) {
    header('Location: dashboard.php');
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <title><?php echo APP_NAME; ?> - Professional Options Trading Platform</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <div class="landing-container">
        <nav class="landing-nav">
            <div class="logo">
                <i class="fas fa-chart-line"></i>
                <span>OptiTrade</span>
            </div>
            <div class="nav-links">
                <a href="#features">Features</a>
                <a href="#pricing">Pricing</a>
                <a href="login.php" class="btn-login">Login</a>
                <a href="register.php" class="btn-register">Get Started</a>
            </div>
        </nav>

        <main class="landing-main">
            <div class="hero-section">
                <div class="hero-content">
                    <h1>Professional Options Trading Platform</h1>
                    <p>Build, backtest, and execute complex options strategies with real-time market data. Powered by Dhan API.</p>
                    <div class="hero-buttons">
                        <a href="register.php" class="btn-primary">Start Trading Free</a>
                        <a href="#features" class="btn-secondary">Learn More</a>
                    </div>
                </div>
                <div class="hero-stats">
                    <div class="stat">
                        <span class="stat-number">10,000+</span>
                        <span class="stat-label">Active Traders</span>
                    </div>
                    <div class="stat">
                        <span class="stat-number">₹500Cr+</span>
                        <span class="stat-label">Trading Volume</span>
                    </div>
                    <div class="stat">
                        <span class="stat-number">99.9%</span>
                        <span class="stat-label">Uptime</span>
                    </div>
                </div>
            </div>

            <div id="features" class="features-section">
                <h2>Powerful Features for Serious Traders</h2>
                <div class="features-grid">
                    <div class="feature-card">
                        <i class="fas fa-chart-line"></i>
                        <h3>Real-time Option Chain</h3>
                        <p>Live option chain with automatic refresh every 3 seconds. Track OI, IV, and Greeks in real-time.</p>
                    </div>
                    <div class="feature-card">
                        <i class="fas fa-cubes"></i>
                        <h3>Strategy Builder</h3>
                        <p>Build complex multi-leg strategies like Straddle, Strangle, Iron Condor with custom legs.</p>
                    </div>
                    <div class="feature-card">
                        <i class="fas fa-chart-simple"></i>
                        <h3>Payoff Analysis</h3>
                        <p>Visual payoff charts with max profit, max loss, and breakeven points calculation.</p>
                    </div>
                    <div class="feature-card">
                        <i class="fas fa-calculator"></i>
                        <h3>Greeks Analysis</h3>
                        <p>Delta, Theta, Vega calculations to understand option sensitivity and risk.</p>
                    </div>
                    <div class="feature-card">
                        <i class="fas fa-bolt"></i>
                        <h3>One-Click Trading</h3>
                        <p>Place MARKET and LIMIT orders directly from option chain with instant execution.</p>
                    </div>
                    <div class="feature-card">
                        <i class="fas fa-chart-pie"></i>
                        <h3>Risk Management</h3>
                        <p>PCR calculation, ATM detection, and risk metrics for informed decision making.</p>
                    </div>
                </div>
            </div>

            <div class="cta-section">
                <h2>Ready to Start Trading?</h2>
                <p>Join thousands of traders using OptiTrade for professional options trading</p>
                <a href="register.php" class="btn-primary">Create Free Account</a>
            </div>
        </main>

        <footer class="landing-footer">
            <p>&copy; 2024 <?php echo APP_NAME; ?>. All rights reserved. Powered by Dhan API.</p>
        </footer>
    </div>
</body>
</html>