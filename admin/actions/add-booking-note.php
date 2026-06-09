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
$note = trim($_POST['note'] ?? '');

if ($bookingId <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid booking ID']);
    exit;
}

if ($note === '') {
    echo json_encode(['success' => false, 'message' => 'Note cannot be empty']);
    exit;
}

if (strlen($note) > 2000) {
    echo json_encode(['success' => false, 'message' => 'Note is too long']);
    exit;
}

$adminName = $_SESSION['admin_username'] ?? 'admin';
$timestamp = date('Y-m-d H:i');
$formattedNote = '[' . $timestamp . '] ' . $adminName . ': ' . $note;

$conn = getDBConnection();

$stmt = $conn->prepare("SELECT notes FROM bookings WHERE id = ?");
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

$currentNotes = trim((string)($booking['notes'] ?? ''));
$newNotes = $currentNotes === '' ? $formattedNote : $currentNotes . "\n" . $formattedNote;

$stmt = $conn->prepare("UPDATE bookings SET notes = ? WHERE id = ?");
$stmt->bind_param("si", $newNotes, $bookingId);

if ($stmt->execute()) {
    echo json_encode(['success' => true, 'message' => 'Note added']);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to save note']);
}

$stmt->close();
$conn->close();
?>
