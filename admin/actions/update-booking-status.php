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
$status = $_POST['status'] ?? '';

if ($bookingId <= 0 || !in_array($status, ['pending', 'confirmed', 'cancelled'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid parameters']);
    exit;
}

$conn = getDBConnection();
$stmt = $conn->prepare("UPDATE bookings SET status = ? WHERE id = ?");
$stmt->bind_param("si", $status, $bookingId);

if ($stmt->execute()) {
    echo json_encode(['success' => true, 'message' => 'Booking status updated']);
} else {
    echo json_encode(['success' => false, 'message' => 'Error updating booking']);
}

$stmt->close();
$conn->close();
?>
