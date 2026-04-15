/**
 * Trading JavaScript Module
 * Handles order placement and management
 */

class TradingManager {
    constructor() {
        this.init();
    }
    
    init() {
        this.orderForm = document.getElementById('order-form');
        if (this.orderForm) {
            this.orderForm.addEventListener('submit', this.placeOrder.bind(this));
        }
    }
    
    async placeOrder(e) {
        e.preventDefault();
        
        const formData = {
            symbol: document.getElementById('order-symbol').value,
            option_type: document.getElementById('order-option-type').value,
            strike: document.getElementById('order-strike').value,
            transaction_type: document.getElementById('order-transaction-type').value,
            quantity: parseInt(document.getElementById('order-quantity').value),
            order_type: document.getElementById('order-type').value,
            price: parseFloat(document.getElementById('order-price')?.value || 0)
        };
        
        // Validate
        if (!formData.symbol || !formData.quantity || formData.quantity <= 0) {
            this.showNotification('Please fill all required fields', 'error');
            return;
        }
        
        if (formData.order_type === 'LIMIT' && (!formData.price || formData.price <= 0)) {
            this.showNotification('Price is required for LIMIT orders', 'error');
            return;
        }
        
        // Show loading
        const submitBtn = this.orderForm.querySelector('button[type="submit"]');
        const originalText = submitBtn.textContent;
        submitBtn.textContent = 'Placing Order...';
        submitBtn.disabled = true;
        
        try {
            const response = await fetch('api/order.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify(formData)
            });
            
            const result = await response.json();
            
            if (result.success) {
                this.showNotification('Order placed successfully!', 'success');
                document.getElementById('order-modal').style.display = 'none';
                this.orderForm.reset();
                
                // Reload orders if on orders page
                if (window.location.hash === '#orders') {
                    window.location.reload();
                }
            } else {
                this.showNotification(result.message || 'Order placement failed', 'error');
            }
        } catch (error) {
            console.error('Error placing order:', error);
            this.showNotification('Network error. Please try again.', 'error');
        } finally {
            submitBtn.textContent = originalText;
            submitBtn.disabled = false;
        }
    }
    
    showNotification(message, type) {
        // Create notification element
        const notification = document.createElement('div');
        notification.className = `notification notification-${type}`;
        notification.innerHTML = `
            <i class="fas fa-${type === 'success' ? 'check-circle' : 'exclamation-circle'}"></i>
            <span>${message}</span>
        `;
        
        document.body.appendChild(notification);
        
        // Show notification
        setTimeout(() => {
            notification.classList.add('show');
        }, 10);
        
        // Remove after 3 seconds
        setTimeout(() => {
            notification.classList.remove('show');
            setTimeout(() => {
                notification.remove();
            }, 300);
        }, 3000);
    }
}

// Initialize trading manager
document.addEventListener('DOMContentLoaded', () => {
    window.tradingManager = new TradingManager();
});