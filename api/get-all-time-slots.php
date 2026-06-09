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

// All possible time slots
$allTimeSlots = [
    ['time' => '08:00:00', 'display' => '8:00 AM'],
    ['time' => '09:30:00', 'display' => '9:30 AM'],
    ['time' => '11:00:00', 'display' => '11:00 AM'],
    ['time' => '13:00:00', 'display' => '1:00 PM'],
    ['time' => '14:30:00', 'display' => '2:30 PM']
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

// Mark slots as available or taken
$slots = [];
foreach ($allTimeSlots as $slot) {
    $slots[] = [
        'time' => $slot['time'],
        'display' => $slot['display'],
        'available' => !in_array($slot['time'], $bookedTimes)
    ];
}

echo json_encode(['slots' => $slots]);
?>
