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

$bookingId = intval($_POST['booking_id'] ?? 0);
$bookingDate = trim($_POST['booking_date'] ?? '');
$bookingTime = trim($_POST['booking_time'] ?? '');
$status = trim($_POST['status'] ?? '');
$paymentStatus = trim($_POST['payment_status'] ?? '');
$notes = trim($_POST['notes'] ?? '');

if ($bookingId <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid booking ID']);
    exit;
}

if ($bookingDate === '' || $bookingTime === '') {
    echo json_encode(['success' => false, 'message' => 'Date and time are required']);
    exit;
}

if (!in_array($status, ['pending', 'confirmed', 'cancelled'], true)) {
    echo json_encode(['success' => false, 'message' => 'Invalid booking status']);
    exit;
}

if (!in_array($paymentStatus, ['pending', 'paid', 'failed'], true)) {
    echo json_encode(['success' => false, 'message' => 'Invalid payment status']);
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

// Keep studio unchanged but prevent accidental timeslot overlap when editing date/time.
$stmt = $conn->prepare("SELECT studio_id, duration FROM bookings WHERE id = ?");
$stmt->bind_param("i", $bookingId);
$stmt->execute();
$result = $stmt->get_result();
$booking = $result->fetch_assoc();
$stmt->close();

if (!$booking) {
    $conn->close();
    echo json_encode(['success' => false, 'message' => 'Booking not found']);
    exit;
}

$studioId = (int)$booking['studio_id'];
$duration = (int)($booking['duration'] ?? BOOKING_DURATION);

$stmt = $conn->prepare("SELECT COUNT(*) as count FROM bookings WHERE studio_id = ? AND booking_date = ? AND booking_time = ? AND id != ? AND status != 'cancelled'");
$stmt->bind_param("issi", $studioId, $bookingDate, $bookingTime, $bookingId);
$stmt->execute();
$result = $stmt->get_result();
$row = $result->fetch_assoc();
$stmt->close();

if ((int)$row['count'] > 0) {
    $conn->close();
    echo json_encode(['success' => false, 'message' => 'Another booking already exists for that studio, date and time']);
    exit;
}

$blockStmt = $conn->prepare("SELECT blocked_for_name, block_start_time, duration_minutes
    FROM booking_day_time_blocks
    WHERE studio_id = ?
      AND block_date = ?
            AND (blocked_for_booking_id IS NULL OR blocked_for_booking_id != ?)
      AND TIME(?) < ADDTIME(block_start_time, SEC_TO_TIME(duration_minutes * 60))
      AND ADDTIME(TIME(?), SEC_TO_TIME(? * 60)) > block_start_time
    ORDER BY block_start_time ASC
    LIMIT 1");
$blockStmt->bind_param("isissi", $studioId, $bookingDate, $bookingId, $bookingTime, $bookingTime, $duration);
$blockStmt->execute();
$blockedWindow = $blockStmt->get_result()->fetch_assoc();
$blockStmt->close();

if ($blockedWindow) {
    $conn->close();
    $blockedLabel = date('g:i A', strtotime((string)$blockedWindow['block_start_time'])) . ' (' . (int)$blockedWindow['duration_minutes'] . ' min)';
    echo json_encode(['success' => false, 'message' => 'This time is booked out for ' . $blockedWindow['blocked_for_name'] . ' at ' . $blockedLabel]);
    exit;
}

$stmt = $conn->prepare("UPDATE bookings SET booking_date = ?, booking_time = ?, status = ?, payment_status = ?, notes = ? WHERE id = ?");
$stmt->bind_param("sssssi", $bookingDate, $bookingTime, $status, $paymentStatus, $notes, $bookingId);

if ($stmt->execute()) {
    echo json_encode(['success' => true, 'message' => 'Booking updated']);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to update booking']);
}

$stmt->close();
$conn->close();
?>
