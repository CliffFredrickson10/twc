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

function ensureDayTimeBlocksTable(mysqli $conn): void {
    $conn->query("CREATE TABLE IF NOT EXISTS booking_day_time_blocks (
        id INT PRIMARY KEY AUTO_INCREMENT,
        block_date DATE NOT NULL,
        studio_id INT NOT NULL,
        block_start_time TIME NOT NULL,
        duration_minutes INT NOT NULL,
        blocked_for_booking_id INT DEFAULT NULL,
        blocked_for_name VARCHAR(255) NOT NULL,
        block_type VARCHAR(32) DEFAULT 'note',
        client_email VARCHAR(255) DEFAULT NULL,
        client_phone VARCHAR(50) DEFAULT NULL,
        created_by VARCHAR(100) DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (studio_id) REFERENCES studios(id) ON DELETE CASCADE,
        FOREIGN KEY (blocked_for_booking_id) REFERENCES bookings(id) ON DELETE SET NULL,
        INDEX idx_block_date_studio (block_date, studio_id),
        INDEX idx_block_booking (blocked_for_booking_id)
    )");

    // Add columns if they were missing on an older schema.
    $colCheck = $conn->query("SHOW COLUMNS FROM booking_day_time_blocks LIKE 'client_email'");
    if ($colCheck && $colCheck->num_rows === 0) {
        $conn->query("ALTER TABLE booking_day_time_blocks ADD COLUMN client_email VARCHAR(255) DEFAULT NULL AFTER blocked_for_name");
    }
    $colCheck = $conn->query("SHOW COLUMNS FROM booking_day_time_blocks LIKE 'client_phone'");
    if ($colCheck && $colCheck->num_rows === 0) {
        $conn->query("ALTER TABLE booking_day_time_blocks ADD COLUMN client_phone VARCHAR(50) DEFAULT NULL AFTER client_email");
    }
    $colCheck = $conn->query("SHOW COLUMNS FROM booking_day_time_blocks LIKE 'block_type'");
    if ($colCheck && $colCheck->num_rows === 0) {
        $conn->query("ALTER TABLE booking_day_time_blocks ADD COLUMN block_type VARCHAR(32) DEFAULT 'note' AFTER blocked_for_name");
    }
}

$action = trim($_POST['action'] ?? 'save_note');
$conn = getDBConnection();
ensureDayTimeBlocksTable($conn);

if ($action === 'delete_block') {
    $blockId = intval($_POST['block_id'] ?? 0);
    if ($blockId <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid time block']);
        $conn->close();
        exit;
    }

    $deleteStmt = $conn->prepare('DELETE FROM booking_day_time_blocks WHERE id = ?');
    $deleteStmt->bind_param('i', $blockId);

    if ($deleteStmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'Booked-out time removed']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to remove booked-out time']);
    }

    $deleteStmt->close();
    $conn->close();
    exit;
}

if ($action === 'add_block') {
    $blockDate = trim($_POST['block_date'] ?? '');
    $blockStartTime = trim($_POST['block_start_time'] ?? '');
    $durationMinutes = intval($_POST['duration_minutes'] ?? 0);
    $blockedForBookingId = intval($_POST['blocked_for_booking_id'] ?? 0);
    $studioId = intval($_POST['studio_id'] ?? 0);
    $locationId = intval($_POST['location_id'] ?? 0);
    $clientName = trim((string)($_POST['client_name'] ?? ''));
    $clientEmail = trim((string)($_POST['client_email'] ?? ''));
    $clientPhone = trim((string)($_POST['client_phone'] ?? ''));
    $blockType = trim((string)($_POST['block_type'] ?? 'note'));

    $allowedTypes = ['second_fitting', 'alterations', 'note'];
    if (!in_array($blockType, $allowedTypes, true)) {
        $blockType = 'note';
    }

    // Second Fitting is always exactly 60 minutes.
    if ($blockType === 'second_fitting') {
        $durationMinutes = 60;
    }

    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $blockDate)) {
        echo json_encode(['success' => false, 'message' => 'Invalid date format']);
        $conn->close();
        exit;
    }

    if (!preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $blockStartTime)) {
        echo json_encode(['success' => false, 'message' => 'Invalid start time']);
        $conn->close();
        exit;
    }
    // Normalise to HH:MM for downstream string compare with the API slots.
    $blockStartTimeShort = substr($blockStartTime, 0, 5);

    if ($durationMinutes < 15 || $durationMinutes > 360) {
        echo json_encode(['success' => false, 'message' => 'Duration must be between 15 and 360 minutes']);
        $conn->close();
        exit;
    }

    // If an existing booking was selected, pull client + studio details from it.
    $bookingRow = null;
    if ($blockedForBookingId > 0) {
        $bookingStmt = $conn->prepare('SELECT b.id, b.customer_name, b.customer_email, b.customer_phone, b.booking_date,
                b.studio_id, s.name AS studio_name, s.location_id, l.city AS location_city
            FROM bookings b
            JOIN studios s ON b.studio_id = s.id
            JOIN locations l ON s.location_id = l.id
            WHERE b.id = ?');
        $bookingStmt->bind_param('i', $blockedForBookingId);
        $bookingStmt->execute();
        $bookingResult = $bookingStmt->get_result();
        $bookingRow = $bookingResult ? $bookingResult->fetch_assoc() : null;
        $bookingStmt->close();

        if (!$bookingRow) {
            echo json_encode(['success' => false, 'message' => 'Selected client booking was not found']);
            $conn->close();
            exit;
        }

        // Only autofill studio/location when admin hasn't already chosen one.
        if ($studioId <= 0) {
            $studioId = (int)$bookingRow['studio_id'];
        }
        if ($locationId <= 0) {
            $locationId = (int)$bookingRow['location_id'];
        }
        $clientName = $clientName !== '' ? $clientName : (string)$bookingRow['customer_name'];
        $clientEmail = $clientEmail !== '' ? $clientEmail : (string)$bookingRow['customer_email'];
        $clientPhone = $clientPhone !== '' ? $clientPhone : (string)$bookingRow['customer_phone'];
    }

    if ($locationId <= 0) {
        echo json_encode(['success' => false, 'message' => 'Please select the location for this booking']);
        $conn->close();
        exit;
    }

    if ($studioId <= 0) {
        echo json_encode(['success' => false, 'message' => 'Please select the studio for this booking']);
        $conn->close();
        exit;
    }

    // Validate studio belongs to chosen location.
    $studioCheck = $conn->prepare('SELECT s.id, s.name AS studio_name, l.city AS location_city
        FROM studios s JOIN locations l ON s.location_id = l.id
        WHERE s.id = ? AND s.location_id = ?');
    $studioCheck->bind_param('ii', $studioId, $locationId);
    $studioCheck->execute();
    $studioInfo = $studioCheck->get_result()->fetch_assoc();
    $studioCheck->close();

    if (!$studioInfo) {
        echo json_encode(['success' => false, 'message' => 'Selected studio does not belong to the selected location']);
        $conn->close();
        exit;
    }

    if ($clientName === '') {
        echo json_encode(['success' => false, 'message' => 'Client name is required']);
        $conn->close();
        exit;
    }

    // Validate that the chosen time matches one of the available start times for the studio + date.
    $allowedSlots = ['09:00', '10:30', '12:00', '13:30', '15:00', '16:30'];
    if (!in_array($blockStartTimeShort, $allowedSlots, true)) {
        echo json_encode(['success' => false, 'message' => 'Start time must be one of the available appointment slots']);
        $conn->close();
        exit;
    }

    // Ensure the slot is not already booked (active booking) or blocked.
    $slotBookingCheck = $conn->prepare("SELECT COUNT(*) AS cnt FROM bookings
        WHERE studio_id = ? AND booking_date = ? AND TIME_FORMAT(booking_time, '%H:%i') = ? AND status != 'cancelled'");
    $slotBookingCheck->bind_param('iss', $studioId, $blockDate, $blockStartTimeShort);
    $slotBookingCheck->execute();
    $slotBookingRow = $slotBookingCheck->get_result()->fetch_assoc();
    $slotBookingCheck->close();

    // Block this slot if there's a confirmed booking on the same studio + date + time,
    // unless the selected existing client booking IS that booking (same day).
    $bookingIsForThisSlot = $bookingRow
        && $bookingRow['booking_date'] === $blockDate
        && (int)$bookingRow['studio_id'] === $studioId;
    if ((int)($slotBookingRow['cnt'] ?? 0) > 0 && !$bookingIsForThisSlot) {
        echo json_encode(['success' => false, 'message' => 'This time slot already has a confirmed booking on this studio/day.']);
        $conn->close();
        exit;
    }

    $normalizedStartTime = $blockStartTimeShort . ':00';
    $createdBy = $_SESSION['admin_username'] ?? 'admin';

    $conflictStmt = $conn->prepare("SELECT COUNT(*) AS cnt
        FROM booking_day_time_blocks
        WHERE studio_id = ?
          AND block_date = ?
          AND TIME(?) < ADDTIME(block_start_time, SEC_TO_TIME(duration_minutes * 60))
          AND ADDTIME(TIME(?), SEC_TO_TIME(? * 60)) > block_start_time");
    $conflictStmt->bind_param('isssi', $studioId, $blockDate, $normalizedStartTime, $normalizedStartTime, $durationMinutes);
    $conflictStmt->execute();
    $conflictRow = $conflictStmt->get_result()->fetch_assoc();
    $conflictStmt->close();

    if ((int)($conflictRow['cnt'] ?? 0) > 0) {
        echo json_encode(['success' => false, 'message' => 'This booked-out time overlaps an existing block for the same studio']);
        $conn->close();
        exit;
    }

    $bookingIdForInsert = $blockedForBookingId > 0 ? $blockedForBookingId : null;

    $insertStmt = $conn->prepare('INSERT INTO booking_day_time_blocks
        (block_date, studio_id, block_start_time, duration_minutes, blocked_for_booking_id, blocked_for_name, block_type, client_email, client_phone, created_by)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
    $insertStmt->bind_param(
        'sisiisssss',
        $blockDate,
        $studioId,
        $normalizedStartTime,
        $durationMinutes,
        $bookingIdForInsert,
        $clientName,
        $blockType,
        $clientEmail,
        $clientPhone,
        $createdBy
    );

    if ($insertStmt->execute()) {
        echo json_encode([
            'success' => true,
            'message' => 'Booked-out time added',
            'block' => [
                'id' => $conn->insert_id,
                'block_date' => $blockDate,
                'studio_id' => $studioId,
                'block_start_time' => $normalizedStartTime,
                'duration_minutes' => $durationMinutes,
                'blocked_for_booking_id' => $bookingIdForInsert,
                'blocked_for_name' => $clientName,
                'block_type' => $blockType,
                'client_email' => $clientEmail,
                'client_phone' => $clientPhone,
                'studio_name' => $studioInfo['studio_name'] ?? '',
                'location_city' => $studioInfo['location_city'] ?? ''
            ]
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to add booked-out time']);
    }

    $insertStmt->close();
    $conn->close();
    exit;
}

$noteDate = trim($_POST['note_date'] ?? '');
$noteText = trim($_POST['note_text'] ?? '');

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $noteDate)) {
    echo json_encode(['success' => false, 'message' => 'Invalid date format']);
    $conn->close();
    exit;
}

if (strlen($noteText) > 4000) {
    echo json_encode(['success' => false, 'message' => 'Note is too long']);
    $conn->close();
    exit;
}

if ($noteText === '') {
    $deleteStmt = $conn->prepare('DELETE FROM booking_day_notes WHERE note_date = ?');
    $deleteStmt->bind_param('s', $noteDate);

    if ($deleteStmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'Day note removed']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to remove day note']);
    }

    $deleteStmt->close();
    $conn->close();
    exit;
}

$upsertStmt = $conn->prepare('INSERT INTO booking_day_notes (note_date, note_text, updated_by)
    VALUES (?, ?, ?)
    ON DUPLICATE KEY UPDATE note_text = VALUES(note_text), updated_by = VALUES(updated_by), updated_at = CURRENT_TIMESTAMP');

$updatedBy = $_SESSION['admin_username'] ?? 'admin';
$upsertStmt->bind_param('sss', $noteDate, $noteText, $updatedBy);

if ($upsertStmt->execute()) {
    echo json_encode(['success' => true, 'message' => 'Day note saved']);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to save day note']);
}

$upsertStmt->close();
$conn->close();
