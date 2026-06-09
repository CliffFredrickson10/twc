<?php
require_once '../config/database.php';
header('Content-Type: application/json');

$studioId = isset($_GET['studio_id']) ? intval($_GET['studio_id']) : 0;
$date = isset($_GET['date']) ? $_GET['date'] : '';

if ($studioId <= 0 || empty($date)) {
    echo json_encode(['error' => 'Invalid parameters']);
    exit;
}

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
    echo json_encode(['error' => 'Invalid date format']);
    exit;
}

function slotIsBlocked(string $date, string $slotTime, int $slotDurationMinutes, array $blocks): bool {
    $slotStart = strtotime($date . ' ' . $slotTime);
    $slotEnd = $slotStart + ($slotDurationMinutes * 60);

    foreach ($blocks as $block) {
        $blockStart = strtotime($date . ' ' . $block['block_start_time']);
        $blockEnd = $blockStart + (((int)$block['duration_minutes']) * 60);
        if ($slotStart < $blockEnd && $slotEnd > $blockStart) {
            return true;
        }
    }

    return false;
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

if ((int)date('w', strtotime($date)) === 6) {
    $studioCheck = $conn->prepare("SELECT COUNT(*) AS cnt FROM studios s JOIN locations l ON s.location_id = l.id WHERE s.id = ? AND LOWER(l.city) LIKE '%pretoria%' AND LOWER(s.name) LIKE '%studio b%'");
    $studioCheck->bind_param('i', $studioId);
    $studioCheck->execute();
    $checkRow = $studioCheck->get_result()->fetch_assoc();
    $studioCheck->close();

    if ((int)($checkRow['cnt'] ?? 0) > 0) {
        $conn->close();
        echo json_encode(['error' => 'Pretoria Studio B is unavailable on Saturdays. Please select another date.']);
        exit;
    }
}

$allTimeSlots = [
    ['time' => '08:00:00', 'display' => '8:00 AM'],
    ['time' => '09:30:00', 'display' => '9:30 AM'],
    ['time' => '11:00:00', 'display' => '11:00 AM'],
    ['time' => '13:00:00', 'display' => '1:00 PM'],
    ['time' => '14:30:00', 'display' => '2:30 PM']
];

$stmt = $conn->prepare("SELECT booking_time FROM bookings WHERE studio_id = ? AND booking_date = ? AND status != 'cancelled'");
$stmt->bind_param('is', $studioId, $date);
$stmt->execute();
$result = $stmt->get_result();

$bookedTimes = [];
while ($row = $result->fetch_assoc()) {
    $bookedTimes[] = $row['booking_time'];
}
$stmt->close();

$blockStmt = $conn->prepare("SELECT block_start_time, duration_minutes
    FROM booking_day_time_blocks
    WHERE studio_id = ? AND block_date = ?");
$blockStmt->bind_param('is', $studioId, $date);
$blockStmt->execute();
$blockResult = $blockStmt->get_result();

$blocks = [];
while ($blockRow = $blockResult->fetch_assoc()) {
    $blocks[] = $blockRow;
}
$blockStmt->close();
$conn->close();

$slots = [];
foreach ($allTimeSlots as $slot) {
    $isBooked = in_array($slot['time'], $bookedTimes, true);
    $isBlocked = slotIsBlocked($date, $slot['time'], BOOKING_DURATION, $blocks);

    $slots[] = [
        'time' => $slot['time'],
        'display' => $slot['display'],
        'available' => !($isBooked || $isBlocked)
    ];
}

echo json_encode(['slots' => $slots]);
?>