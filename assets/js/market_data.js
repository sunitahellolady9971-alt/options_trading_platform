// assets/js/market_data.js - Multi-Exchange Market Data Manager
class MarketDataManager {
    constructor() {
        this.refreshInterval = null;
        this.init();
    }
    
    init() {
        this.loadAllMarketData();
        this.startAutoRefresh();
        
        const refreshBtn = document.getElementById('refresh-market-data');
        if (refreshBtn) {
            refreshBtn.addEventListener('click', () => this.loadAllMarketData());
        }
    }
    
    startAutoRefresh() {
        if (this.refreshInterval) clearInterval(this.refreshInterval);
        this.refreshInterval = setInterval(() => this.loadAllMarketData(), 5000);
    }
    
    async loadAllMarketData() {
        await Promise.all([
            this.loadIndices(),
            this.loadFutures(),
            this.loadCommodities(),
            this.loadStocks()
        ]);
    }
    
    async loadIndices() {
        const container = document.getElementById('indices-container');
        if (!container) return;
        
        try {
            const response = await fetch('api/market_data.php?action=indices');
            const data = await response.json();
            
            if (data.success) {
                let html = '';
                data.data.forEach(index => {
                    const isPositive = index.change >= 0;
                    html += `
                        <div class="index-card">
                            <div class="index-name">${index.name}</div>
                            <div class="index-value">${index.value.toLocaleString('en-IN')}</div>
                            <div class="index-change ${isPositive ? 'positive' : 'negative'}">
                                ${isPositive ? '+' : ''}${index.change.toFixed(2)} (${index.change_percent}%)
                            </div>
                            <div class="index-range">
                                <span>H: ${index.high.toLocaleString('en-IN')}</span>
                                <span>L: ${index.low.toLocaleString('en-IN')}</span>
                            </div>
                            <div class="index-volume">Vol: ${(index.volume / 100000).toFixed(2)}L</div>
                        </div>
                    `;
                });
                container.innerHTML = html;
            }
        } catch (error) {
            console.error('Error loading indices:', error);
            container.innerHTML = '<div class="error">Error loading indices data</div>';
        }
    }
    
    async loadFutures() {
        const container = document.getElementById('futures-container');
        if (!container) return;
        
        const symbols = ['NIFTY', 'BANKNIFTY', 'FINNIFTY'];
        
        try {
            let html = '<div class="futures-grid">';
            for (const symbol of symbols) {
                const response = await fetch(`api/market_data.php?action=futures&symbol=${symbol}`);
                const data = await response.json();
                
                if (data.success) {
                    const isPositive = data.data.change >= 0;
                    html += `
                        <div class="futures-card">
                            <div class="futures-name">${symbol} FUT</div>
                            <div class="futures-expiry">${data.data.expiry}</div>
                            <div class="futures-ltp">₹${data.data.ltp.toLocaleString('en-IN')}</div>
                            <div class="futures-change ${isPositive ? 'positive' : 'negative'}">
                                ${isPositive ? '+' : ''}${data.data.change} (${data.data.change_percent}%)
                            </div>
                            <div class="futures-oi">OI: ${(data.data.open_interest / 100000).toFixed(2)}L</div>
                            <div class="futures-volume">Vol: ${(data.data.volume / 1000).toFixed(2)}K</div>
                            <div class="futures-lot">Lot Size: ${data.data.lot_size}</div>
                        </div>
                    `;
                }
            }
            html += '</div>';
            container.innerHTML = html;
        } catch (error) {
            console.error('Error loading futures:', error);
            container.innerHTML = '<div class="error">Error loading futures data</div>';
        }
    }
    
    async loadCommodities() {
        const container = document.getElementById('commodities-container');
        if (!container) return;
        
        try {
            const response = await fetch('api/market_data.php?action=commodities');
            const data = await response.json();
            
            if (data.success) {
                let html = '<div class="commodities-grid">';
                data.data.forEach(commodity => {
                    const isPositive = commodity.change >= 0;
                    html += `
                        <div class="commodity-card">
                            <div class="commodity-name">${commodity.name}</div>
                            <div class="commodity-ltp">₹${commodity.ltp.toLocaleString('en-IN')}</div>
                            <div class="commodity-change ${isPositive ? 'positive' : 'negative'}">
                                ${isPositive ? '+' : ''}${commodity.change} (${commodity.change_percent}%)
                            </div>
                            <div class="commodity-lot">Lot Size: ${commodity.lot_size}</div>
                            <button class="btn-small" onclick="window.location.href='#option-chain'; document.getElementById('symbol-select').value='${commodity.name}'; document.querySelector('[data-page=\"option-chain\"]').click();">
                                View Options
                            </button>
                        </div>
                    `;
                });
                html += '</div>';
                container.innerHTML = html;
            }
        } catch (error) {
            console.error('Error loading commodities:', error);
            container.innerHTML = '<div class="error">Error loading commodities data</div>';
        }
    }
    
    async loadStocks() {
        const tbody = document.getElementById('stocks-tbody');
        if (!tbody) return;
        
        try {
            const response = await fetch('api/market_data.php?action=stocks');
            const data = await response.json();
            
            if (data.success) {
                let html = '';
                data.data.forEach(stock => {
                    const isPositive = stock.change >= 0;
                    html += `
                        <tr>
                            <td><strong>${stock.symbol}</strong><br><small>${stock.exchange}</small></td>
                            <td>₹${stock.ltp.toLocaleString('en-IN')}</td>
                            <td class="${isPositive ? 'positive' : 'negative'}">${isPositive ? '+' : ''}${stock.change}</td>
                            <td class="${isPositive ? 'positive' : 'negative'}">${stock.change_percent}%</td>
                            <td>${(stock.volume / 100000).toFixed(2)}L</td>
                        </tr>
                    `;
                });
                tbody.innerHTML = html;
            }
        } catch (error) {
            console.error('Error loading stocks:', error);
            tbody.innerHTML = '<tr><td colspan="5" class="error">Error loading stocks</td></tr>';
        }
    }
}

// Initialize on page load
document.addEventListener('DOMContentLoaded', () => {
    window.marketDataManager = new MarketDataManager();
});