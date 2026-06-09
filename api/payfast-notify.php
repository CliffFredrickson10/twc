<?php
require_once '../config/database.php';

// PayFast ITN (Instant Transaction Notification) handler
// This script is called by PayFast to notify about payment status

// Get POST data from PayFast
$pfData = $_POST;

if (empty($pfData)) {
    // Try getting from php://input
    $pfData = json_decode(file_get_contents('php://input'), true);
}

// Log the notification (for debugging)
$logFile = dirname(__FILE__) . '/../logs/payfast-notifications.log';
$logDir = dirname($logFile);
if (!file_exists($logDir)) {
    mkdir($logDir, 0755, true);
}
file_put_contents($logFile, date('Y-m-d H:i:s') . ' - ' . print_r($pfData, true) . "\n\n", FILE_APPEND);

// Verify the payment data
if (empty($pfData)) {
    exit;
}

// Get payment ID
$paymentId = $pfData['m_payment_id'] ?? null;
$payfastPaymentId = $pfData['pf_payment_id'] ?? null;
$paymentStatus = $pfData['payment_status'] ?? null;

if (!$paymentId || !$payfastPaymentId || !$paymentStatus) {
    exit;
}

// Verify signature
$signature = $pfData['signature'] ?? '';
unset($pfData['signature']);

$generatedSignature = generatePayFastSignature($pfData, PAYFAST_PASSPHRASE);

if ($signature !== $generatedSignature) {
    file_put_contents($logFile, date('Y-m-d H:i:s') . " - Invalid signature for booking ID: $paymentId\n\n", FILE_APPEND);
    exit;
}

// Update booking in database
$conn = getDBConnection();

if ($paymentStatus === 'COMPLETE') {
    $newPaymentStatus = 'paid';
    $newStatus = 'confirmed';
} else {
    $newPaymentStatus = 'failed';
    $newStatus = 'pending';
}

$stmt = $conn->prepare("UPDATE bookings SET payment_status = ?, status = ?, payment_reference = ? WHERE id = ?");
$stmt->bind_param("sssi", $newPaymentStatus, $newStatus, $payfastPaymentId, $paymentId);
$stmt->execute();
$stmt->close();
$conn->close();

file_put_contents($logFile, date('Y-m-d H:i:s') . " - Updated booking ID: $paymentId - Status: $newPaymentStatus\n\n", FILE_APPEND);

// Send confirmation email on successful payment
if ($paymentStatus === 'COMPLETE') {
    $emailSent = sendBookingConfirmationEmail((int)$paymentId);
    file_put_contents($logFile, date('Y-m-d H:i:s') . ' - Confirmation email ' . ($emailSent ? 'sent' : 'FAILED') . " for booking ID: $paymentId\n\n", FILE_APPEND);

    require_once __DIR__ . '/../config/invoices.php';
    $invoice = createInvoiceForBooking((int)$paymentId);
    if ($invoice) {
        $invoiceSent = sendInvoiceEmail((int)$invoice['id']);
        file_put_contents($logFile, date('Y-m-d H:i:s') . ' - Invoice ' . $invoice['invoice_number'] . ' ' . ($invoiceSent ? 'sent' : 'FAILED') . " for booking ID: $paymentId\n\n", FILE_APPEND);
    }
}

header('HTTP/1.0 200 OK');
flush();
?>
