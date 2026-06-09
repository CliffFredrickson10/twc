<?php
require_once '../config/database.php';
header('Content-Type: application/json');

$studioId = isset($_GET['studio_id']) ? intval($_GET['studio_id']) : 0;
$date = isset($_GET['date']) ? $_GET['date'] : '';

if ($studioId <= 0 || empty($date)) {
    echo json_encode(['error' => 'Invalid parameters']);
    exit;
}

// Validate date format
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
    echo json_encode(['error' => 'Invalid date format']);
    exit;
}

$conn = getDBConnection();

// Pretoria Studio B is unavailable on Saturdays
if ((int)date('w', strtotime($date)) === 6) {
    $studioCheck = $conn->prepare("SELECT COUNT(*) AS cnt FROM studios s JOIN locations l ON s.location_id = l.id WHERE s.id = ? AND LOWER(l.city) LIKE '%pretoria%' AND LOWER(s.name) LIKE '%studio b%'");
    $studioCheck->bind_param("i", $studioId);
    $studioCheck->execute();
    $checkRow = $studioCheck->get_result()->fetch_assoc();
    $studioCheck->close();

    if ((int)($checkRow['cnt'] ?? 0) > 0) {
        $conn->close();
        echo json_encode(['error' => 'Pretoria Studio B is unavailable on Saturdays. Please select another date.']);
        exit;
    }
}

// Generate available time slots (9:00 AM to 4:00 PM, 1.5 hour appointments)
$timeSlots = [
    '09:00:00',
    '10:30:00',
    '12:00:00',
    '13:30:00',
    '15:00:00',
    '16:30:00'
];

// Get existing bookings for this studio on this date
$stmt = $conn->prepare("SELECT booking_time FROM bookings WHERE studio_id = ? AND booking_date = ? AND status != 'cancelled'");
$stmt->bind_param("is", $studioId, $date);
$stmt->execute();
$result = $stmt->get_result();

$bookedTimes = [];
while ($row = $result->fetch_assoc()) {
    $bookedTimes[] = $row['booking_time'];
}

$stmt->close();
$conn->close();

// Filter out booked times
$availableSlots = [];
foreach ($timeSlots as $slot) {
    if (!in_array($slot, $bookedTimes)) {
        $availableSlots[] = [
            'time' => $slot,
            'display' => date('g:i A', strtotime($slot))
        ];
    }
}

echo json_encode($availableSlots);
?>
