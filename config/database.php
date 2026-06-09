<?php
// Database configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'whiteln8a9r9_twc');
define('DB_PASS', 'EthanF201204!_');
define('DB_NAME', 'whiteln8a9r9_wedding_collective');

// Create connection
function getDBConnection() {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    
    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }
    
    $conn->set_charset("utf8mb4");
    return $conn;
}

// PayFast configuration
define('PAYFAST_MERCHANT_ID', '10047705');
define('PAYFAST_MERCHANT_KEY', 'imyqicpjeqflq');
define('PAYFAST_PASSPHRASE', 'Titp4theweddingcollective');
define('PAYFAST_URL', 'https://sandbox.payfast.co.za/eng/process');
// define('PAYFAST_MERCHANT_ID', '12221198');
// define('PAYFAST_MERCHANT_KEY', 'usql9vquxuwa9');
// define('PAYFAST_PASSPHRASE', 'Titp4theweddingcollective');
// define('PAYFAST_URL', 'https://sandbox.payfast.co.za/eng/process'); // Use https://www.payfast.co.za/eng/process for production

// PayPal configuration
// Get your own credentials at https://developer.paypal.com/dashboard/
// Below is a sandbox test client ID - replace with your own for production
define('PAYPAL_CLIENT_ID', 'AZDxjDScFpQtjWTOUtWKbyN_bDt4OgqaF4eYXlewfBP4-8aqX3PiV8e1GWU6liB2CU21J7RCbt3eO6Jb'); // Sandbox test ID
define('PAYPAL_CLIENT_SECRET', 'YOUR_PAYPAL_CLIENT_SECRET');
define('PAYPAL_MODE', 'sandbox'); // 'sandbox' or 'live'
define('PAYPAL_SANDBOX_URL', 'https://api-m.sandbox.paypal.com');
define('PAYPAL_LIVE_URL', 'https://api-m.paypal.com');
define('PAYPAL_API_URL', PAYPAL_MODE === 'sandbox' ? PAYPAL_SANDBOX_URL : PAYPAL_LIVE_URL);

// Site configuration
define('SITE_NAME', 'The Wedding Collective');
define('SITE_URL', 'http://localhost:8000');
define('BOOKING_PRICE', 550.00);
define('BOOKING_DURATION', 90); // minutes

function generatePayFastSignature(array $data, ?string $passPhrase = null): string {
    // PayFast signature excludes the signature field itself and empty values.
    $payload = [];
    foreach ($data as $key => $val) {
        if ($key === 'signature') {
            continue;
        }

        if ($val === null || $val === '') {
            continue;
        }

        $payload[] = $key . '=' . urlencode(trim((string)$val));
    }

    $queryString = implode('&', $payload);

    if ($passPhrase !== null && trim($passPhrase) !== '') {
        $queryString .= '&passphrase=' . urlencode(trim($passPhrase));
    }

    return md5($queryString);
}

function buildPayFastPaymentUrl(array $data): string {
    $data['signature'] = generatePayFastSignature($data, PAYFAST_PASSPHRASE);
    return PAYFAST_URL . '?' . http_build_query($data);
}
?>
