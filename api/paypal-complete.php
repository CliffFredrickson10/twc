<?php
require_once '../config/database.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

// Get JSON data
$json = file_get_contents('php://input');
$data = json_decode($json, true);

if (!$data) {
    echo json_encode(['success' => false, 'message' => 'Invalid JSON data']);
    exit;
}

$bookingId = intval($data['booking_id'] ?? 0);
$orderId = $data['order_id'] ?? '';
$payerId = $data['payer_id'] ?? '';
$details = $data['details'] ?? [];

if ($bookingId <= 0 || empty($orderId)) {
    echo json_encode(['success' => false, 'message' => 'Missing required data']);
    exit;
}

// Verify the payment with PayPal API
$accessToken = getPayPalAccessToken();

if (!$accessToken) {
    echo json_encode(['success' => false, 'message' => 'Failed to verify payment']);
    exit;
}

// Get order details from PayPal
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, PAYPAL_API_URL . '/v2/checkout/orders/' . $orderId);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Content-Type: application/json',
    'Authorization: Bearer ' . $accessToken
]);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($httpCode !== 200) {
    echo json_encode(['success' => false, 'message' => 'Failed to verify payment with PayPal']);
    exit;
}

$orderDetails = json_decode($response, true);

// Check if payment is completed
if ($orderDetails['status'] !== 'COMPLETED') {
    echo json_encode(['success' => false, 'message' => 'Payment not completed']);
    exit;
}

// Update booking status
$conn = getDBConnection();
$stmt = $conn->prepare("UPDATE bookings SET payment_status = 'paid', status = 'confirmed', payment_reference = ? WHERE id = ?");
$stmt->bind_param("si", $orderId, $bookingId);

if (!$stmt->execute()) {
    echo json_encode(['success' => false, 'message' => 'Failed to update booking']);
    $stmt->close();
    $conn->close();
    exit;
}

$stmt->close();
$conn->close();

// Send confirmation email
sendBookingConfirmationEmail($bookingId);

// Generate + email invoice
require_once __DIR__ . '/../config/invoices.php';
$invoice = createInvoiceForBooking($bookingId);
if ($invoice) {
    sendInvoiceEmail((int)$invoice['id']);
}

echo json_encode([
    'success' => true,
    'message' => 'Payment completed successfully',
    'booking_id' => $bookingId
]);

// Function to get PayPal access token
function getPayPalAccessToken() {
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, PAYPAL_API_URL . '/v1/oauth2/token');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, 'grant_type=client_credentials');
    curl_setopt($ch, CURLOPT_USERPWD, PAYPAL_CLIENT_ID . ':' . PAYPAL_CLIENT_SECRET);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/x-www-form-urlencoded'
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpCode !== 200) {
        return false;
    }

    $data = json_decode($response, true);
    return $data['access_token'] ?? false;
}
?>
