<!DOCTYPE html>
<html>
<head>
    <title>Test Option Chain API</title>
    <style>
        body { font-family: monospace; padding: 20px; }
        .success { color: green; }
        .error { color: red; }
        pre { background: #f4f4f4; padding: 10px; overflow: auto; }
    </style>
</head>
<body>
    <h1>Option Chain API Test</h1>
    
    <h2>Test 1: Expiry List API</h2>
    <div id="expiry-result">Loading...</div>
    
    <h2>Test 2: Option Chain API</h2>
    <div id="optionchain-result">Loading...</div>
    
    <script>
        // Test Expiry API
        fetch('api/dhan_api.php?action=expiry&symbol=NIFTY')
            .then(response => response.json())
            .then(data => {
                document.getElementById('expiry-result').innerHTML = 
                    '<pre class="success">' + JSON.stringify(data, null, 2) + '</pre>';
            })
            .catch(error => {
                document.getElementById('expiry-result').innerHTML = 
                    '<pre class="error">Error: ' + error.message + '</pre>';
            });
        
        // Test Option Chain API
        fetch('api/dhan_api.php?action=optionchain&symbol=NIFTY&expiry=2024-04-15')
            .then(response => response.json())
            .then(data => {
                document.getElementById('optionchain-result').innerHTML = 
                    '<pre class="success">' + JSON.stringify(data, null, 2) + '</pre>';
            })
            .catch(error => {
                document.getElementById('optionchain-result').innerHTML = 
                    '<pre class="error">Error: ' + error.message + '</pre>';
            });
    </script>
</body>
</html>