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
define('PAYPAL_CLIENT_ID', 'Aaf5X5L8uTQu4FSzJx7SGXQcIOpNTaezIQWngKroa4rPPZ0KHbh_ffpCz4eVvrvMx3o8A243U5osfnqR'); // Sandbox test ID
define('PAYPAL_CLIENT_SECRET', 'EKCy61HCQ_A1UPk46yRzVxI_EeUGLueTTnxJgbNOeGdc8crQNw7uQ4vl4edhvUEh9a77xVwxv9veoW6H');
define('PAYPAL_MODE', 'sandbox'); // 'sandbox' or 'live'
define('PAYPAL_SANDBOX_URL', 'https://api-m.sandbox.paypal.com');
define('PAYPAL_LIVE_URL', 'https://api-m.paypal.com');
define('PAYPAL_API_URL', PAYPAL_MODE === 'sandbox' ? PAYPAL_SANDBOX_URL : PAYPAL_LIVE_URL);

// Site configuration
define('SITE_NAME', 'The Wedding Collective');
define('SITE_URL', 'https://www.whiteline3d.co.za');
define('BOOKING_PRICE', 500.00);
define('BOOKING_DURATION', 90); // minutes
define('MAIL_FROM', 'noreply@theweddingcollective.co.za');
define('MAIL_FROM_NAME', 'The Wedding Collective');

/**
 * Send a booking confirmation email to the client.
 * Fetches full booking + studio data internally from the booking ID.
 */
function sendBookingConfirmationEmail(int $bookingId): bool {
    $conn = getDBConnection();

    $stmt = $conn->prepare("
        SELECT b.*, s.name AS studio_name,
               l.name AS location_name, l.address AS location_address, l.city AS location_city
        FROM bookings b
        JOIN studios  s ON s.id = b.studio_id
        JOIN locations l ON l.id = s.location_id
        WHERE b.id = ?
    ");
    $stmt->bind_param('i', $bookingId);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    $conn->close();

    if (!$row) {
        return false;
    }

    $to          = $row['customer_email'];
    $name        = htmlspecialchars($row['customer_name'], ENT_QUOTES);
    $refNo       = str_pad($bookingId, 6, '0', STR_PAD_LEFT);
    $date        = date('l, F j, Y', strtotime($row['booking_date']));
    $time        = date('g:i A', strtotime($row['booking_time']));
    $studio      = htmlspecialchars($row['studio_name'], ENT_QUOTES);
    $location    = htmlspecialchars($row['location_name'], ENT_QUOTES);
    $address     = htmlspecialchars($row['location_address'] . ', ' . $row['location_city'], ENT_QUOTES);
    $price       = 'R' . number_format($row['price'], 2);
    $payMethod   = $row['payment_method'] === 'payfast' ? 'PayFast' : 'PayPal';
    $siteName    = SITE_NAME;
    $siteUrl     = SITE_URL;

    $subject = "Booking Confirmed – {$siteName} (#$refNo)";

    $html = <<<HTML
<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><title>Booking Confirmation</title></head>
<body style="margin:0;padding:0;background:#f5f5f5;font-family:Georgia,serif;">
  <table width="100%" cellpadding="0" cellspacing="0" style="background:#f5f5f5;padding:40px 0;">
    <tr><td align="center">
      <table width="600" cellpadding="0" cellspacing="0" style="background:#fff;border-radius:8px;overflow:hidden;">
        <!-- Header -->
        <tr><td style="background:#1a1a2e;padding:32px 40px;text-align:center;">
          <h1 style="margin:0;color:#d4af37;font-size:1.8rem;letter-spacing:0.05em;">{$siteName}</h1>
          <p style="margin:8px 0 0;color:#ccc;font-size:0.95rem;">Bridal Appointment Confirmation</p>
        </td></tr>
        <!-- Body -->
        <tr><td style="padding:40px;">
          <p style="font-size:1rem;color:#333;">Dear {$name},</p>
          <p style="font-size:1rem;color:#333;line-height:1.6;">Your booking is confirmed and payment has been received. We look forward to helping you find the one!</p>

          <!-- Detail card -->
          <table width="100%" cellpadding="0" cellspacing="0" style="background:#fafaf5;border:1px solid #e8e0cc;border-radius:6px;margin:24px 0;">
            <tr><td style="padding:20px 24px;">
              <table width="100%" cellpadding="6" cellspacing="0">
                <tr><td style="border-bottom:1px solid #eee;color:#888;font-size:0.8rem;letter-spacing:0.08em;text-transform:uppercase;">Booking Reference</td>
                    <td style="border-bottom:1px solid #eee;text-align:right;font-weight:bold;color:#1a1a2e;">#$refNo</td></tr>
                <tr><td style="border-bottom:1px solid #eee;color:#888;font-size:0.8rem;letter-spacing:0.08em;text-transform:uppercase;">Date</td>
                    <td style="border-bottom:1px solid #eee;text-align:right;color:#333;">{$date}</td></tr>
                <tr><td style="border-bottom:1px solid #eee;color:#888;font-size:0.8rem;letter-spacing:0.08em;text-transform:uppercase;">Time</td>
                    <td style="border-bottom:1px solid #eee;text-align:right;color:#333;">{$time}</td></tr>
                <tr><td style="border-bottom:1px solid #eee;color:#888;font-size:0.8rem;letter-spacing:0.08em;text-transform:uppercase;">Studio</td>
                    <td style="border-bottom:1px solid #eee;text-align:right;color:#333;">{$studio}</td></tr>
                <tr><td style="border-bottom:1px solid #eee;color:#888;font-size:0.8rem;letter-spacing:0.08em;text-transform:uppercase;">Location</td>
                    <td style="border-bottom:1px solid #eee;text-align:right;color:#333;">{$location}</td></tr>
                <tr><td style="border-bottom:1px solid #eee;color:#888;font-size:0.8rem;letter-spacing:0.08em;text-transform:uppercase;">Address</td>
                    <td style="border-bottom:1px solid #eee;text-align:right;color:#333;">{$address}</td></tr>
                <tr><td style="border-bottom:1px solid #eee;color:#888;font-size:0.8rem;letter-spacing:0.08em;text-transform:uppercase;">Amount Paid</td>
                    <td style="border-bottom:1px solid #eee;text-align:right;font-weight:bold;color:#1a1a2e;">{$price}</td></tr>
                <tr><td style="color:#888;font-size:0.8rem;letter-spacing:0.08em;text-transform:uppercase;">Payment Method</td>
                    <td style="text-align:right;color:#333;">{$payMethod}</td></tr>
              </table>
            </td></tr>
          </table>

          <h3 style="color:#1a1a2e;margin-top:32px;">What to Expect</h3>
          <ul style="color:#555;line-height:1.8;padding-left:20px;">
            <li>Please arrive 10 minutes before your scheduled time</li>
            <li>Bring any inspiration photos or ideas you'd like to discuss</li>
            <li>Wear appropriate undergarments (nude colour recommended)</li>
            <li>Bring shoes similar in height to your wedding shoes</li>
          </ul>

          <p style="margin-top:32px;font-size:0.95rem;color:#555;">If you have any questions, please don't hesitate to get in touch.</p>
          <p style="color:#555;">With love,<br><strong style="color:#1a1a2e;">{$siteName}</strong></p>
        </td></tr>
        <!-- Footer -->
        <tr><td style="background:#f0ece0;padding:20px 40px;text-align:center;">
          <p style="margin:0;font-size:0.8rem;color:#999;">&copy; {$siteName} &bull; <a href="{$siteUrl}" style="color:#d4af37;text-decoration:none;">{$siteUrl}</a></p>
        </td></tr>
      </table>
    </td></tr>
  </table>
</body>
</html>
HTML;

    $fromName    = MAIL_FROM_NAME;
    $fromAddress = MAIL_FROM;
    $headers     = implode("\r\n", [
        'MIME-Version: 1.0',
        'Content-Type: text/html; charset=UTF-8',
        "From: {$fromName} <{$fromAddress}>",
        "Reply-To: {$fromAddress}",
        'X-Mailer: PHP/' . PHP_VERSION,
    ]);

    return mail($to, $subject, $html, $headers);
}

function buildPayFastPaymentUrl(array $data): string {
    $payload = [];

    foreach ($data as $key => $value) {
        if ($value === null) {
            continue;
        }

        $value = trim((string) $value);
        if ($value === '') {
            continue;
        }

        $payload[$key] = $value;
    }

    $signaturePayload = $payload;

    if (defined('PAYFAST_PASSPHRASE') && PAYFAST_PASSPHRASE !== '') {
        $signaturePayload['passphrase'] = PAYFAST_PASSPHRASE;
    }

    $signature = md5(http_build_query($signaturePayload, '', '&', PHP_QUERY_RFC1738));
    $payload['signature'] = $signature;

    return PAYFAST_URL . '?' . http_build_query($payload, '', '&', PHP_QUERY_RFC1738);
}
?>
