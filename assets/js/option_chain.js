// Load expiry list - Updated to use POST
async function loadExpiryList() {
    const symbol = document.getElementById('quick-symbol')?.value || 'NIFTY';
    currentSymbol = symbol;
    
    try {
        const response = await fetch(`api/dhan_api.php?action=expiry&symbol=${symbol}`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({ symbol: symbol })
        });
        const data = await response.json();
        
        const expirySelect = document.getElementById('quick-expiry');
        if (data.success && data.data) {
            expirySelect.innerHTML = '<option value="">Select Expiry</option>';
            data.data.forEach(expiry => {
                const option = document.createElement('option');
                option.value = expiry;
                option.textContent = expiry;
                expirySelect.appendChild(option);
            });
            
            if (data.data.length > 0) {
                currentExpiry = data.data[0];
                expirySelect.value = currentExpiry;
                loadOptionChain();
            }
        } else {
            console.error('Failed to load expiries:', data);
            expirySelect.innerHTML = '<option value="">Error loading expiries</option>';
        }
    } catch (error) {
        console.error('Error loading expiry:', error);
        const expirySelect = document.getElementById('quick-expiry');
        if (expirySelect) {
            expirySelect.innerHTML = '<option value="">Error loading expiries</option>';
        }
    }
}

// Load option chain - Updated to use POST
async function loadOptionChain() {
    if (!currentExpiry) return;
    
    const tbody = document.getElementById('option-chain-body');
    tbody.innerHTML = '<tr><td colspan="6" class="loading">Loading...<br><small>Fetching from Dhan API...</small></td></tr>';
    
    try {
        const response = await fetch(`api/dhan_api.php?action=optionchain`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({ 
                symbol: currentSymbol, 
                expiry: currentExpiry 
            })
        });
        const data = await response.json();
        
        if (data.success && data.data) {
            currentOptionChain = data.data;
            renderOptionChain(data.data);
            updateLastUpdateTime();
            
            // Show source indicator
            const sourceIndicator = document.getElementById('data-source');
            if (sourceIndicator) {
                sourceIndicator.textContent = data.source === 'api' ? 'Live Data' : 'Mock Data (API unavailable)';
                sourceIndicator.style.color = data.source === 'api' ? '#10b981' : '#f59e0b';
            }
        } else {
            tbody.innerHTML = '<tr><td colspan="6" class="loading">No data available: ' + (data.message || 'Unknown error') + '</td></tr>';
        }
    } catch (error) {
        console.error('Error loading option chain:', error);
        tbody.innerHTML = '<tr><td colspan="6" class="loading">Error loading data: ' + error.message + '<br>Please refresh</td></tr>';
    }
}