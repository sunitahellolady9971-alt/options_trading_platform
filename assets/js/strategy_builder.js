/**
 * Strategy Builder JavaScript Module
 * Handles strategy creation, payoff calculation, and chart generation
 */

class StrategyBuilder {
    constructor() {
        this.legs = [];
        this.chart = null;
        this.init();
    }
    
    init() {
        this.legsContainer = document.getElementById('legs-container');
        this.addLegBtn = document.getElementById('add-leg');
        this.saveStrategyBtn = document.getElementById('save-strategy');
        this.presetBtns = document.querySelectorAll('.preset-btn');
        
        this.bindEvents();
        this.addLeg(); // Add initial leg
    }
    
    bindEvents() {
        if (this.addLegBtn) {
            this.addLegBtn.addEventListener('click', () => this.addLeg());
        }
        
        if (this.saveStrategyBtn) {
            this.saveStrategyBtn.addEventListener('click', () => this.saveStrategy());
        }
        
        this.presetBtns.forEach(btn => {
            btn.addEventListener('click', () => this.loadPresetStrategy(btn.dataset.strategy));
        });
        
        // Listen for changes in legs
        this.legsContainer.addEventListener('change', () => this.updatePayoffChart());
        this.legsContainer.addEventListener('input', () => this.updatePayoffChart());
    }
    
    addLeg(legData = null) {
        const legId = Date.now();
        const legHtml = `
            <div class="leg-item" data-leg-id="${legId}">
                <select class="leg-type">
                    <option value="CE" ${legData?.type === 'CE' ? 'selected' : ''}>CE</option>
                    <option value="PE" ${legData?.type === 'PE' ? 'selected' : ''}>PE</option>
                </select>
                <select class="leg-action">
                    <option value="BUY" ${legData?.action === 'BUY' ? 'selected' : ''}>Buy</option>
                    <option value="SELL" ${legData?.action === 'SELL' ? 'selected' : ''}>Sell</option>
                </select>
                <input type="number" class="leg-strike" placeholder="Strike" value="${legData?.strike || ''}" step="50">
                <input type="number" class="leg-premium" placeholder="Premium" value="${legData?.premium || ''}" step="0.05">
                <input type="number" class="leg-quantity" placeholder="Qty" value="${legData?.quantity || 1}" step="1">
                <button class="remove-leg">×</button>
            </div>
        `;
        
        this.legsContainer.insertAdjacentHTML('beforeend', legHtml);
        
        // Add remove functionality
        const newLeg = this.legsContainer.lastElementChild;
        newLeg.querySelector('.remove-leg').addEventListener('click', () => {
            newLeg.remove();
            this.updatePayoffChart();
        });
        
        this.updatePayoffChart();
    }
    
    getLegsData() {
        const legs = [];
        const legElements = document.querySelectorAll('.leg-item');
        
        legElements.forEach(leg => {
            legs.push({
                type: leg.querySelector('.leg-type').value,
                action: leg.querySelector('.leg-action').value,
                strike: parseFloat(leg.querySelector('.leg-strike').value),
                premium: parseFloat(leg.querySelector('.leg-premium').value),
                quantity: parseInt(leg.querySelector('.leg-quantity').value)
            });
        });
        
        return legs.filter(leg => leg.strike && leg.premium);
    }
    
    updatePayoffChart() {
        const legs = this.getLegsData();
        if (legs.length === 0) return;
        
        // Calculate price range
        const strikes = legs.map(l => l.strike);
        const minStrike = Math.min(...strikes);
        const maxStrike = Math.max(...strikes);
        const priceRange = (maxStrike - minStrike) * 1.5;
        
        const minPrice = minStrike - priceRange;
        const maxPrice = maxStrike + priceRange;
        const step = (maxPrice - minPrice) / 100;
        
        const prices = [];
        const payoffs = [];
        
        for (let price = minPrice; price <= maxPrice; price += step) {
            prices.push(price);
            let totalPL = 0;
            
            legs.forEach(leg => {
                let intrinsic = 0;
                if (leg.type === 'CE') {
                    intrinsic = Math.max(0, price - leg.strike);
                } else {
                    intrinsic = Math.max(0, leg.strike - price);
                }
                
                let pl = 0;
                if (leg.action === 'BUY') {
                    pl = (intrinsic - leg.premium) * leg.quantity;
                } else {
                    pl = (leg.premium - intrinsic) * leg.quantity;
                }
                
                totalPL += pl;
            });
            
            payoffs.push(totalPL);
        }
        
        this.renderChart(prices, payoffs);
        this.calculateMetrics(payoffs, legs);
    }
    
    renderChart(prices, payoffs) {
        const ctx = document.getElementById('payoff-chart').getContext('2d');
        
        if (this.chart) {
            this.chart.destroy();
        }
        
        this.chart = new Chart(ctx, {
            type: 'line',
            data: {
                labels: prices,
                datasets: [{
                    label: 'P&L',
                    data: payoffs,
                    borderColor: '#6366f1',
                    backgroundColor: 'rgba(99, 102, 241, 0.1)',
                    fill: true,
                    tension: 0.1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                plugins: {
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return `P&L: ₹${context.raw.toFixed(2)}`;
                            }
                        }
                    },
                    legend: {
                        display: true,
                        position: 'top'
                    }
                },
                scales: {
                    x: {
                        title: {
                            display: true,
                            text: 'Underlying Price'
                        }
                    },
                    y: {
                        title: {
                            display: true,
                            text: 'Profit & Loss (₹)'
                        }
                    }
                }
            }
        });
    }
    
    calculateMetrics(payoffs, legs) {
        const maxProfit = Math.max(...payoffs);
        const maxLoss = Math.min(...payoffs);
        
        // Calculate breakeven points
        const breakevens = [];
        for (let i = 1; i < payoffs.length; i++) {
            if ((payoffs[i-1] <= 0 && payoffs[i] >= 0) || (payoffs[i-1] >= 0 && payoffs[i] <= 0)) {
                const breakevenPrice = this.linearInterpolate(i-1, i, payoffs[i-1], payoffs[i]);
                breakevens.push(breakevenPrice);
            }
        }
        
        document.getElementById('max-profit').textContent = `₹${maxProfit.toFixed(2)}`;
        document.getElementById('max-loss').textContent = `₹${maxLoss.toFixed(2)}`;
        document.getElementById('breakeven').textContent = breakevens.length > 0 
            ? breakevens.map(b => `₹${b.toFixed(2)}`).join(', ')
            : 'No breakeven';
    }
    
    linearInterpolate(i1, i2, y1, y2) {
        // Simplified interpolation for breakeven calculation
        return i1 + (0 - y1) * (i2 - i1) / (y2 - y1);
    }
    
    loadPresetStrategy(strategyType) {
        // Clear existing legs
        while (this.legsContainer.firstChild) {
            this.legsContainer.removeChild(this.legsContainer.firstChild);
        }
        
        const spotPrice = parseFloat(document.getElementById('spot-price')?.textContent || 0);
        const atmStrike = this.calculateATMStrike(spotPrice);
        
        switch(strategyType) {
            case 'straddle':
                this.addStraddle(atmStrike);
                break;
            case 'strangle':
                this.addStrangle(atmStrike);
                break;
            case 'iron_condor':
                this.addIronCondor(atmStrike);
                break;
        }
        
        this.updatePayoffChart();
    }
    
    addStraddle(atmStrike) {
        // Buy ATM Call and Put
        this.addLeg({
            type: 'CE',
            action: 'BUY',
            strike: atmStrike,
            premium: 100,
            quantity: 1
        });
        
        this.addLeg({
            type: 'PE',
            action: 'BUY',
            strike: atmStrike,
            premium: 100,
            quantity: 1
        });
    }
    
    addStrangle(atmStrike) {
        const lowerStrike = atmStrike - 100;
        const upperStrike = atmStrike + 100;
        
        this.addLeg({
            type: 'CE',
            action: 'BUY',
            strike: upperStrike,
            premium: 50,
            quantity: 1
        });
        
        this.addLeg({
            type: 'PE',
            action: 'BUY',
            strike: lowerStrike,
            premium: 50,
            quantity: 1
        });
    }
    
    addIronCondor(atmStrike) {
        const lowerStrike1 = atmStrike - 100;
        const lowerStrike2 = atmStrike - 50;
        const upperStrike1 = atmStrike + 50;
        const upperStrike2 = atmStrike + 100;
        
        // Sell OTM Call and Put, Buy further OTM Call and Put
        this.addLeg({
            type: 'CE',
            action: 'SELL',
            strike: upperStrike1,
            premium: 80,
            quantity: 1
        });
        
        this.addLeg({
            type: 'CE',
            action: 'BUY',
            strike: upperStrike2,
            premium: 40,
            quantity: 1
        });
        
        this.addLeg({
            type: 'PE',
            action: 'SELL',
            strike: lowerStrike1,
            premium: 80,
            quantity: 1
        });
        
        this.addLeg({
            type: 'PE',
            action: 'BUY',
            strike: lowerStrike2,
            premium: 40,
            quantity: 1
        });
    }
    
    calculateATMStrike(spotPrice) {
        if (!spotPrice) return 0;
        const interval = 50; // For NIFTY
        return Math.round(spotPrice / interval) * interval;
    }
    
    async saveStrategy() {
        const legs = this.getLegsData();
        if (legs.length === 0) {
            alert('Please add at least one leg to the strategy');
            return;
        }
        
        const strategyName = prompt('Enter strategy name:');
        if (!strategyName) return;
        
        const strategyData = {
            name: strategyName,
            type: 'CUSTOM',
            legs: legs
        };
        
        try {
            const response = await fetch('api/strategy.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify(strategyData)
            });
            
            const result = await response.json();
            
            if (result.success) {
                alert('Strategy saved successfully!');
            } else {
                alert('Failed to save strategy: ' + result.message);
            }
        } catch (error) {
            console.error('Error saving strategy:', error);
            alert('Error saving strategy');
        }
    }
}

// Initialize on page load
document.addEventListener('DOMContentLoaded', () => {
    if (document.getElementById('strategy-builder-page')) {
        window.strategyBuilder = new StrategyBuilder();
    }
});