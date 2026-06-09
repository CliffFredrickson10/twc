<?php
require_once '../config/database.php';

// Retry payment for an existing booking
$bookingId = isset($_GET['id']) ? intval($_GET['id']) : 0;
$method = isset($_GET['method']) ? $_GET['method'] : '';

if ($bookingId <= 0) {
    header('Location: ' . SITE_URL . '/pages/booking.php');
    exit;
}

// Get booking details
$conn = getDBConnection();
$stmt = $conn->prepare("SELECT * FROM bookings WHERE id = ?");
$stmt->bind_param("i", $bookingId);
$stmt->execute();
$result = $stmt->get_result();
$booking = $result->fetch_assoc();
$stmt->close();
$conn->close();

if (!$booking) {
    header('Location: ' . SITE_URL . '/pages/booking.php');
    exit;
}

// If already paid, redirect to confirmation
if ($booking['payment_status'] === 'paid') {
    header('Location: ' . SITE_URL . '/pages/booking-confirmation.php?id=' . $bookingId);
    exit;
}

// Generate payment URL based on method
if ($method === 'payfast') {
    // Generate PayFast payment data
    $data = [
        'merchant_id' => PAYFAST_MERCHANT_ID,
        'merchant_key' => PAYFAST_MERCHANT_KEY,
        'return_url' => SITE_URL . '/pages/payment-return.php?id=' . $bookingId . '&method=payfast',
        'cancel_url' => SITE_URL . '/pages/payment-cancel.php?id=' . $bookingId . '&method=payfast',
        'notify_url' => SITE_URL . '/api/payfast-notify.php',
        'name_first' => $booking['customer_name'],
        'email_address' => $booking['customer_email'],
        'cell_number' => $booking['customer_phone'],
        'm_payment_id' => $bookingId,
        'amount' => number_format($booking['price'], 2, '.', ''),
        'item_name' => 'Bridal Appointment - ' . date('Y-m-d', strtotime($booking['booking_date'])),
        'item_description' => 'Wedding Collective Bridal Appointment',
        'custom_str1' => $bookingId,
    ];

    // Redirect to PayFast using shared signature logic.
    $paymentUrl = buildPayFastPaymentUrl($data);
    header('Location: ' . $paymentUrl);
    exit;
    
} elseif ($method === 'paypal') {
    // Redirect to PayPal payment page
    header('Location: ' . SITE_URL . '/pages/paypal-payment.php?booking_id=' . $bookingId);
    exit;
    
} else {
    // Unknown method, go back to booking
    header('Location: ' . SITE_URL . '/pages/booking.php');
    exit;
}
?>
