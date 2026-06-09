<?php
require_once '../../config/database.php';
require_once '../auth.php';
requireAdminLogin();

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

// Keep studio unchanged but prevent accidental timeslot overlap when editing date/time.
$stmt = $conn->prepare("SELECT studio_id FROM bookings WHERE id = ?");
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
