<?php
ob_start();
require_once '../config/database.php';
header('Content-Type: application/json');

function sendError(string $msg): void {
    ob_clean();
    echo json_encode(['success' => false, 'message' => $msg]);
    exit;
}

set_error_handler(function($errno, $errstr) {
    ob_clean();
    echo json_encode(['success' => false, 'message' => 'Server error: ' . $errstr]);
    exit;
});

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

// Validate and sanitize input
$customerName = trim($_POST['customer_name'] ?? '');
$customerEmail = trim($_POST['customer_email'] ?? '');
$customerPhone = trim($_POST['customer_phone'] ?? '');
$customerLocation = trim($_POST['customer_location'] ?? '');
$studioId = intval($_POST['studio'] ?? 0);
$bookingDate = $_POST['booking_date'] ?? '';
$weddingDate = $_POST['wedding_date'] ?? '';
$bookingTime = $_POST['booking_time'] ?? '';
$paymentMethod = $_POST['payment_method'] ?? '';
$notes = trim($_POST['notes'] ?? '');
$numberOfGuests = intval($_POST['number_of_guests'] ?? 0);
$standardDressSize = trim($_POST['standard_dress_size'] ?? '');
$triedOnDressesBefore = trim($_POST['tried_on_dresses_before'] ?? '');
$howDidYouHear = trim($_POST['how_did_you_hear'] ?? '');
$budget = trim($_POST['budget'] ?? '');

// Validation
$errors = [];

if (empty($customerName)) $errors[] = 'Name is required';
if (empty($customerEmail) || !filter_var($customerEmail, FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email is required';
if (empty($customerPhone)) $errors[] = 'Phone number is required';
if (empty($customerLocation)) $errors[] = 'Location is required';
if ($studioId <= 0) $errors[] = 'Please select a studio';
if (empty($bookingDate)) $errors[] = 'Please select a date';
if (empty($weddingDate)) $errors[] = 'Please enter your wedding date';
if (empty($bookingTime)) $errors[] = 'Please select a time';
if (!in_array($paymentMethod, ['payfast', 'paypal'])) $errors[] = 'Please select a payment method';
if ($numberOfGuests < 0 || $numberOfGuests > 4) $errors[] = 'Maximum of 3 guests allowed';
if (!in_array($standardDressSize, ['6', '8', '10', '12', '14', '16', '18'], true)) $errors[] = 'Please select a valid dress size';
if (!in_array($triedOnDressesBefore, ['yes', 'no'], true)) $errors[] = 'Please tell us if you have tried on wedding dresses before';
if (empty($budget)) $errors[] = 'Please select your budget';

if (!empty($errors)) {
    echo json_encode(['success' => false, 'message' => implode(', ', $errors)]);
    exit;
}

// Check if date is in the future
$bookingDateTime = strtotime($bookingDate . ' ' . $bookingTime);
if ($bookingDateTime <= time()) {
    echo json_encode(['success' => false, 'message' => 'Booking must be in the future']);
    exit;
}

if (strtotime($weddingDate) === false) {
    echo json_encode(['success' => false, 'message' => 'Please enter a valid wedding date']);
    exit;
}

$conn = getDBConnection();

$conn->query("CREATE TABLE IF NOT EXISTS booking_day_time_blocks (
    id INT PRIMARY KEY AUTO_INCREMENT,
    block_date DATE NOT NULL,
    studio_id INT NOT NULL,
    block_start_time TIME NOT NULL,
    duration_minutes INT NOT NULL,
    blocked_for_booking_id INT DEFAULT NULL,
    blocked_for_name VARCHAR(255) NOT NULL,
    created_by VARCHAR(100) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (studio_id) REFERENCES studios(id) ON DELETE CASCADE,
    FOREIGN KEY (blocked_for_booking_id) REFERENCES bookings(id) ON DELETE SET NULL,
    INDEX idx_block_date_studio (block_date, studio_id),
    INDEX idx_block_booking (blocked_for_booking_id)
)");

// Pretoria Studio B is unavailable on Saturdays
if ((int)date('w', strtotime($bookingDate)) === 6) {
    $studioCheck = $conn->prepare("SELECT COUNT(*) AS cnt FROM studios s JOIN locations l ON s.location_id = l.id WHERE s.id = ? AND LOWER(l.city) LIKE '%pretoria%' AND LOWER(s.name) LIKE '%studio b%'");
    $studioCheck->bind_param("i", $studioId);
    $studioCheck->execute();
    $checkRow = $studioCheck->get_result()->fetch_assoc();
    $studioCheck->close();

    if ((int)($checkRow['cnt'] ?? 0) > 0) {
        echo json_encode(['success' => false, 'message' => 'Pretoria Studio B is unavailable on Saturdays. Please select another date.']);
        $conn->close();
        exit;
    }
}

// Check if time slot is still available
$stmt = $conn->prepare("SELECT COUNT(*) as count FROM bookings WHERE studio_id = ? AND booking_date = ? AND booking_time = ? AND status != 'cancelled'");
$stmt->bind_param("iss", $studioId, $bookingDate, $bookingTime);
$stmt->execute();
$result = $stmt->get_result();
$row = $result->fetch_assoc();

if ($row['count'] > 0) {
    echo json_encode(['success' => false, 'message' => 'This time slot is no longer available. Please select another time.']);
    $stmt->close();
    $conn->close();
    exit;
}
$stmt->close();

$blockStmt = $conn->prepare("SELECT blocked_for_name, block_start_time, duration_minutes
        FROM booking_day_time_blocks
        WHERE studio_id = ?
            AND block_date = ?
            AND TIME(?) < ADDTIME(block_start_time, SEC_TO_TIME(duration_minutes * 60))
            AND ADDTIME(TIME(?), SEC_TO_TIME(? * 60)) > block_start_time
        ORDER BY block_start_time ASC
        LIMIT 1");
$duration = BOOKING_DURATION;
$blockStmt->bind_param("isssi", $studioId, $bookingDate, $bookingTime, $bookingTime, $duration);
$blockStmt->execute();
$blockedWindow = $blockStmt->get_result()->fetch_assoc();
$blockStmt->close();

if ($blockedWindow) {
        echo json_encode(['success' => false, 'message' => 'That time is currently unavailable. Please choose another slot.']);
        $conn->close();
        exit;
}

// Insert booking
// Calculate price based on guest count
$basePrice = BOOKING_PRICE;
if ($numberOfGuests === 3) {
    $price = 650.00;
} elseif ($numberOfGuests === 4) {
    $price = 750.00;
} else {
    $price = $basePrice;
}
$duration = BOOKING_DURATION;
$paymentStatus = 'pending';
$status = 'pending';

$stmt = $conn->prepare("INSERT INTO bookings (studio_id, customer_name, customer_email, customer_phone, customer_location, booking_date, wedding_date, booking_time, duration, price, payment_method, payment_status, status, notes, number_of_guests, standard_dress_size, tried_on_dresses_before, how_did_you_hear, budget) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
$stmt->bind_param("isssssssidssssissss", $studioId, $customerName, $customerEmail, $customerPhone, $customerLocation, $bookingDate, $weddingDate, $bookingTime, $duration, $price, $paymentMethod, $paymentStatus, $status, $notes, $numberOfGuests, $standardDressSize, $triedOnDressesBefore, $howDidYouHear, $budget);

if (!$stmt->execute()) {
    echo json_encode(['success' => false, 'message' => 'Error creating booking. Please try again.']);
    $stmt->close();
    $conn->close();
    exit;
}

$bookingId = $conn->insert_id;
$stmt->close();
$conn->close();

// Prepare response
$response = [
    'success' => true,
    'booking_id' => $bookingId,
    'payment_method' => $paymentMethod
];

// If PayFast payment, generate payment URL
if ($paymentMethod === 'payfast') {
    // Generate PayFast payment data
    $data = [
        'merchant_id' => PAYFAST_MERCHANT_ID,
        'merchant_key' => PAYFAST_MERCHANT_KEY,
        'return_url' => SITE_URL . '/pages/payment-return.php?id=' . $bookingId . '&method=payfast',
        'cancel_url' => SITE_URL . '/pages/payment-cancel.php?id=' . $bookingId . '&method=payfast',
        'notify_url' => SITE_URL . '/api/payfast-notify.php',
        'name_first' => $customerName,
        'email_address' => $customerEmail,
        'cell_number' => $customerPhone,
        'm_payment_id' => $bookingId,
        'amount' => number_format($price, 2, '.', ''),
        'item_name' => 'Bridal Appointment - ' . date('Y-m-d', strtotime($bookingDate)),
        'item_description' => 'Wedding Collective Bridal Appointment',
        'custom_str1' => $bookingId,
    ];

    // Build PayFast URL with consistent signature generation.
    $response['payment_url'] = buildPayFastPaymentUrl($data);
} elseif ($paymentMethod === 'paypal') {
    // Generate PayPal payment data (convert ZAR to USD: 18 ZAR = 1 USD)
    $priceUSD = $price / 18;
    $response['paypal_data'] = [
        'client_id' => PAYPAL_CLIENT_ID,
        'booking_id' => $bookingId,
        'amount' => number_format($priceUSD, 2, '.', ''),
        'currency' => 'USD',
        'description' => 'Bridal Appointment - ' . date('Y-m-d', strtotime($bookingDate)),
    ];
}

echo json_encode($response);
?>
