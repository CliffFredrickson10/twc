<?php
require_once '../../config/database.php';
require_once '../auth.php';
requireAdminLogin();
requireAdminPermission('manage_bookings', true);

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit;
}

$customerName        = trim($_POST['customer_name'] ?? '');
$customerEmail       = trim($_POST['customer_email'] ?? '');
$customerPhone       = trim($_POST['customer_phone'] ?? '');
$customerLocation    = trim($_POST['customer_location'] ?? '');
$locationId          = intval($_POST['location_id'] ?? 0);
$studioId            = intval($_POST['studio_id'] ?? 0);
$bookingDate         = trim($_POST['booking_date'] ?? '');
$bookingTime         = trim($_POST['booking_time'] ?? '');
$weddingDate         = trim($_POST['wedding_date'] ?? '');
$standardDressSize   = trim($_POST['standard_dress_size'] ?? '');
$triedOnDresses      = trim($_POST['tried_on_dresses_before'] ?? '');
$numberOfGuests      = intval($_POST['number_of_guests'] ?? 0);
$paymentMethod       = trim($_POST['payment_method'] ?? '');
$paymentStatus       = trim($_POST['payment_status'] ?? 'pending');
$status              = trim($_POST['status'] ?? 'confirmed');
$notes               = trim($_POST['notes'] ?? '');
$howDidYouHear       = trim($_POST['how_did_you_hear'] ?? '');
$budget              = trim($_POST['budget'] ?? '');

// Validation
$errors = [];
if (empty($customerName))   $errors[] = 'Customer name is required';
if (empty($customerEmail) || !filter_var($customerEmail, FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email is required';
if (empty($customerPhone))  $errors[] = 'Phone number is required';
if (empty($customerLocation)) $errors[] = 'Customer location is required';
if ($studioId <= 0)         $errors[] = 'Please select a studio';
if (empty($bookingDate))    $errors[] = 'Appointment date is required';
if (empty($bookingTime))    $errors[] = 'Appointment time is required';
if (empty($weddingDate))    $errors[] = 'Wedding date is required';
if (!in_array($standardDressSize, ['6', '8', '10', '12', '14', '16', '18'], true)) $errors[] = 'Please select a valid dress size';
if (!in_array($triedOnDresses, ['yes', 'no'], true)) $errors[] = 'Please select tried-on status';
if ($numberOfGuests < 0 || $numberOfGuests > 3) $errors[] = 'Guests must be 0–3';
if (!in_array($paymentMethod, ['payfast', 'paypal', 'eft'], true)) $errors[] = 'Please select a payment method';
if (!in_array($paymentStatus, ['pending', 'paid'], true)) $errors[] = 'Invalid payment status';
if (!in_array($status, ['pending', 'confirmed'], true)) $errors[] = 'Invalid booking status';

if (!empty($errors)) {
    echo json_encode(['success' => false, 'message' => implode(', ', $errors)]);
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

// Confirm studio belongs to the selected location
$studioCheck = $conn->prepare("SELECT id FROM studios WHERE id = ? AND location_id = ?");
$studioCheck->bind_param("ii", $studioId, $locationId);
$studioCheck->execute();
if ($studioCheck->get_result()->num_rows === 0) {
    $studioCheck->close();
    $conn->close();
    echo json_encode(['success' => false, 'message' => 'Studio does not belong to the selected location']);
    exit;
}
$studioCheck->close();

// Check for time-slot conflict
$conflict = $conn->prepare("SELECT COUNT(*) as cnt FROM bookings WHERE studio_id = ? AND booking_date = ? AND booking_time = ? AND status != 'cancelled'");
$conflict->bind_param("iss", $studioId, $bookingDate, $bookingTime);
$conflict->execute();
$row = $conflict->get_result()->fetch_assoc();
$conflict->close();

if ((int)$row['cnt'] > 0) {
    $conn->close();
    echo json_encode(['success' => false, 'message' => 'That time slot is already booked for this studio']);
    exit;
}

$duration = BOOKING_DURATION;
$blockConflict = $conn->prepare("SELECT blocked_for_name, block_start_time, duration_minutes
    FROM booking_day_time_blocks
    WHERE studio_id = ?
      AND block_date = ?
      AND TIME(?) < ADDTIME(block_start_time, SEC_TO_TIME(duration_minutes * 60))
      AND ADDTIME(TIME(?), SEC_TO_TIME(? * 60)) > block_start_time
    ORDER BY block_start_time ASC
    LIMIT 1");
$blockConflict->bind_param("isssi", $studioId, $bookingDate, $bookingTime, $bookingTime, $duration);
$blockConflict->execute();
$blockedWindow = $blockConflict->get_result()->fetch_assoc();
$blockConflict->close();

if ($blockedWindow) {
    $conn->close();
    $blockedLabel = date('g:i A', strtotime((string)$blockedWindow['block_start_time'])) . ' (' . (int)$blockedWindow['duration_minutes'] . ' min)';
    echo json_encode(['success' => false, 'message' => 'This time is booked out for ' . $blockedWindow['blocked_for_name'] . ' at ' . $blockedLabel]);
    exit;
}

// Calculate price based on guest count
$basePrice = BOOKING_PRICE;
if ($numberOfGuests === 3) {
    $price = 650.00;
} elseif ($numberOfGuests === 4) {
    $price = 750.00;
} else {
    $price = $basePrice;
}
$stmt = $conn->prepare("INSERT INTO bookings
    (studio_id, customer_name, customer_email, customer_phone, customer_location,
     booking_date, wedding_date, booking_time, duration, price,
     payment_method, payment_status, status, notes,
     number_of_guests, standard_dress_size, tried_on_dresses_before, how_did_you_hear, budget)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

$stmt->bind_param(
    "isssssssidssssissss",
    $studioId, $customerName, $customerEmail, $customerPhone, $customerLocation,
    $bookingDate, $weddingDate, $bookingTime, $duration, $price,
    $paymentMethod, $paymentStatus, $status, $notes,
    $numberOfGuests, $standardDressSize, $triedOnDresses, $howDidYouHear, $budget
);

if ($stmt->execute()) {
    echo json_encode(['success' => true, 'booking_id' => $conn->insert_id]);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to create booking']);
}

$stmt->close();
$conn->close();
