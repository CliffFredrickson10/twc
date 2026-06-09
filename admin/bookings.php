<?php
require_once '../config/database.php';
require_once 'auth.php';
requireAdminLogin();
requireAdminPermission('manage_bookings');

$filterStatus = $_GET['status'] ?? 'all';
$filterDate = $_GET['date'] ?? '';

// Build query
$whereConditions = [];
$params = [];
$types = '';

if ($filterStatus !== 'all') {
    $whereConditions[] = "b.status = ?";
    $params[] = $filterStatus;
    $types .= 's';
}

if ($filterDate) {
    $whereConditions[] = "b.booking_date = ?";
    $params[] = $filterDate;
    $types .= 's';
}

$whereClause = !empty($whereConditions) ? 'WHERE ' . implode(' AND ', $whereConditions) : '';

// Fetch bookings
$conn = getDBConnection();
$query = "SELECT b.*, s.name as studio_name, l.name as location_name, l.city as location_city 
          FROM bookings b 
          JOIN studios s ON b.studio_id = s.id 
          JOIN locations l ON s.location_id = l.id 
          $whereClause 
          ORDER BY b.booking_date DESC, b.booking_time DESC";

$stmt = $conn->prepare($query);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();

$bookings = [];
while ($row = $result->fetch_assoc()) {
    $bookings[] = $row;
}

$stmt->close();

// Fetch locations and studios for add-booking modal
$locationsResult = $conn->query("SELECT id, name, city FROM locations ORDER BY city");
$locationsList = [];
while ($row = $locationsResult->fetch_assoc()) {
    $locationsList[] = $row;
}

$studiosResult = $conn->query("SELECT s.id, s.name, s.location_id, l.city FROM studios s JOIN locations l ON s.location_id = l.id ORDER BY l.city, s.name");
$studiosList = [];
while ($row = $studiosResult->fetch_assoc()) {
    $studiosList[] = $row;
}

$conn->query("CREATE TABLE IF NOT EXISTS booking_day_time_blocks (
    id INT PRIMARY KEY AUTO_INCREMENT,
    block_date DATE NOT NULL,
    studio_id INT NOT NULL,
    block_start_time TIME NOT NULL,
    duration_minutes INT NOT NULL,
    blocked_for_booking_id INT DEFAULT NULL,
    blocked_for_name VARCHAR(255) NOT NULL,
    block_type VARCHAR(32) DEFAULT 'note',
    created_by VARCHAR(100) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (studio_id) REFERENCES studios(id) ON DELETE CASCADE,
    FOREIGN KEY (blocked_for_booking_id) REFERENCES bookings(id) ON DELETE SET NULL,
    INDEX idx_block_date_studio (block_date, studio_id),
    INDEX idx_block_booking (blocked_for_booking_id)
)");

$colCheck = $conn->query("SHOW COLUMNS FROM booking_day_time_blocks LIKE 'block_type'");
if ($colCheck && $colCheck->num_rows === 0) {
    $conn->query("ALTER TABLE booking_day_time_blocks ADD COLUMN block_type VARCHAR(32) DEFAULT 'note' AFTER blocked_for_name");
}

$dayNotesResult = $conn->query("SELECT note_date, note_text, updated_at FROM booking_day_notes ORDER BY note_date ASC");
$dayNotes = [];
while ($dayNotesResult && $row = $dayNotesResult->fetch_assoc()) {
    $dayNotes[] = $row;
}

$dayTimeBlocksResult = $conn->query("SELECT tb.id, tb.block_date, tb.studio_id, tb.block_start_time, tb.duration_minutes,
    tb.blocked_for_booking_id, tb.blocked_for_name, tb.block_type, s.name AS studio_name, l.city AS location_city
    FROM booking_day_time_blocks tb
    JOIN studios s ON tb.studio_id = s.id
    JOIN locations l ON s.location_id = l.id
    ORDER BY tb.block_date ASC, tb.block_start_time ASC");
$dayTimeBlocks = [];
while ($dayTimeBlocksResult && $row = $dayTimeBlocksResult->fetch_assoc()) {
    $dayTimeBlocks[] = $row;
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Bookings - Admin</title>
    <link rel="stylesheet" href="<?php echo SITE_URL; ?>/assets/css/style.css">
    <link rel="stylesheet" href="<?php echo SITE_URL; ?>/assets/css/admin.css">
</head>
<body>
    <?php include 'includes/admin-header.php'; ?>
    
    <div class="admin-container">
        <aside class="admin-sidebar">
            <?php include 'includes/admin-nav.php'; ?>
        </aside>
        
        <main class="admin-main">
            <div class="admin-header">
                <h1>Manage Bookings</h1>
                <button type="button" class="btn btn-primary" id="openAddBookingBtn">+ Add Booking</button>
            </div>
            
            <div class="filters-bar">
                <form method="GET" action="" class="filters-form">
                    <div class="filter-group">
                        <label for="status">Status:</label>
                        <select name="status" id="status" onchange="this.form.submit()">
                            <option value="all" <?php echo $filterStatus === 'all' ? 'selected' : ''; ?>>All</option>
                            <option value="pending" <?php echo $filterStatus === 'pending' ? 'selected' : ''; ?>>Pending</option>
                            <option value="confirmed" <?php echo $filterStatus === 'confirmed' ? 'selected' : ''; ?>>Confirmed</option>
                            <option value="cancelled" <?php echo $filterStatus === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                        </select>
                    </div>
                    
                    <div class="filter-group">
                        <label for="date">Date:</label>
                        <input type="date" name="date" id="date" value="<?php echo htmlspecialchars($filterDate); ?>" onchange="this.form.submit()">
                    </div>
                    
                    <button type="submit" class="btn btn-secondary btn-sm">Filter</button>
                    <a href="bookings.php" class="btn btn-secondary btn-sm">Clear</a>
                </form>
            </div>
            
            <div class="admin-calendar-container">
                <div class="admin-calendar-header">
                    <button type="button" class="btn btn-secondary btn-sm" id="calendarPrevMonth">&lsaquo; Previous</button>
                    <h2 id="calendarMonthYear">Month Year</h2>
                    <div class="calendar-header-actions">
                        <label for="calendarLocationFilter" class="calendar-location-filter-label">Location:</label>
                        <select id="calendarLocationFilter" class="calendar-location-filter">
                            <option value="all">All</option>
                            <option value="pretoria">Pretoria</option>
                            <option value="cape_town">Cape Town</option>
                        </select>
                        <button type="button" class="btn btn-secondary btn-sm" id="calendarToday">Today</button>
                        <button type="button" class="btn btn-secondary btn-sm" id="calendarNextMonth">Next &rsaquo;</button>
                    </div>
                </div>

                <div class="admin-calendar-weekdays">
                    <div>Sun</div>
                    <div>Mon</div>
                    <div>Tue</div>
                    <div>Wed</div>
                    <div>Thu</div>
                    <div>Fri</div>
                    <div>Sat</div>
                </div>

                <div id="adminCalendarGrid" class="admin-calendar-grid"></div>

                <div class="admin-calendar-legend" aria-label="Calendar legend">
                    <span class="legend-item"><span class="legend-dot legend-dot-confirmed"></span> Confirmed booking</span>
                    <span class="legend-item"><span class="legend-dot legend-dot-pending"></span> Pending booking</span>
                    <span class="legend-item"><span class="legend-dot legend-dot-cancelled"></span> Cancelled booking</span>
                    <span class="legend-item"><span class="legend-note-dot"></span> Day note</span>
                    <span class="legend-item"><span class="legend-dot legend-dot-blocked"></span> Booked-out time</span>
                </div>

                <?php if (empty($bookings)): ?>
                    <p class="calendar-empty">No bookings found for the selected filters.</p>
                <?php endif; ?>
            </div>
        </main>
    </div>
    
    <!-- Add Booking Modal -->
    <div id="addBookingModal" class="modal">
        <div class="modal-content modal-large">
            <span class="close" onclick="closeAddBookingModal()">&times;</span>
            <h2>Add New Booking</h2>
            <form id="addBookingForm">
                <div class="form-row">
                    <div class="form-group">
                        <label for="ab_customer_name">Full Name *</label>
                        <input type="text" id="ab_customer_name" name="customer_name" required>
                    </div>
                    <div class="form-group">
                        <label for="ab_customer_email">Email *</label>
                        <input type="email" id="ab_customer_email" name="customer_email" required>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="ab_customer_phone">Phone *</label>
                        <input type="tel" id="ab_customer_phone" name="customer_phone" required>
                    </div>
                    <div class="form-group">
                        <label for="ab_customer_location">Customer Location *</label>
                        <input type="text" id="ab_customer_location" name="customer_location" placeholder="City / suburb" required>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="ab_location">Location *</label>
                        <select id="ab_location" name="location_id" required>
                            <option value="">Select location</option>
                            <?php foreach ($locationsList as $loc): ?>
                                <option value="<?php echo $loc['id']; ?>"><?php echo htmlspecialchars($loc['city']); ?> — <?php echo htmlspecialchars($loc['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="ab_studio">Studio *</label>
                        <select id="ab_studio" name="studio_id" required>
                            <option value="">Select location first</option>
                        </select>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="ab_booking_date">Appointment Date *</label>
                        <input type="date" id="ab_booking_date" name="booking_date" required>
                    </div>
                    <div class="form-group">
                        <label for="ab_booking_time">Appointment Time *</label>
                        <input type="time" id="ab_booking_time" name="booking_time" step="1800" required>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="ab_wedding_date">Wedding Date *</label>
                        <input type="date" id="ab_wedding_date" name="wedding_date" required>
                    </div>
                    <div class="form-group">
                        <label for="ab_standard_dress_size">Dress Size (SA) *</label>
                        <select id="ab_standard_dress_size" name="standard_dress_size" required>
                            <option value="">Select size</option>
                            <option value="6">6</option>
                            <option value="8">8</option>
                            <option value="10">10</option>
                            <option value="12">12</option>
                            <option value="14">14</option>
                            <option value="16">16</option>
                            <option value="18">18</option>
                        </select>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="ab_tried_on">Tried on dresses before? *</label>
                        <select id="ab_tried_on" name="tried_on_dresses_before" required>
                            <option value="">Select</option>
                            <option value="yes">Yes</option>
                            <option value="no">No</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="ab_guests">Number of Guests</label>
                        <select id="ab_guests" name="number_of_guests">
                            <option value="0">Just Me</option>
                            <option value="1">1 Guest</option>
                            <option value="2">2 Guests</option>
                            <option value="3">3 Guests</option>
                        </select>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="ab_payment_method">Payment Method *</label>
                        <select id="ab_payment_method" name="payment_method" required>
                            <option value="">Select</option>
                            <option value="eft">EFT</option>
                            <option value="payfast">PayFast</option>
                            <option value="paypal">PayPal</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="ab_payment_status">Payment Status *</label>
                        <select id="ab_payment_status" name="payment_status" required>
                            <option value="pending">Pending</option>
                            <option value="paid">Paid</option>
                        </select>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="ab_status">Booking Status *</label>
                        <select id="ab_status" name="status" required>
                            <option value="confirmed">Confirmed</option>
                            <option value="pending">Pending</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="ab_how_hear">How did they hear about us?</label>
                        <select id="ab_how_hear" name="how_did_you_hear">
                            <option value="">Select</option>
                            <option value="Google Search">Google Search</option>
                            <option value="Social Media (Instagram)">Social Media (Instagram)</option>
                            <option value="Social Media (Facebook)">Social Media (Facebook)</option>
                            <option value="Social Media (TikTok)">Social Media (TikTok)</option>
                            <option value="Friend or Family Referral">Friend or Family Referral</option>
                            <option value="Wedding Planner">Wedding Planner</option>
                            <option value="Wedding Expo/Fair">Wedding Expo/Fair</option>
                            <option value="Magazine/Blog">Magazine/Blog</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="ab_budget">Budget</label>
                        <select id="ab_budget" name="budget">
                            <option value="">Select budget</option>
                            <option value="R28 000 - R35 000 New Orders &amp; Rental">R28 000 - R35 000 New Orders &amp; Rental</option>
                            <option value="R35 000 - R45 000 New Orders">R35 000 - R45 000 New Orders</option>
                            <option value="R45 000 - R55 000 New Orders">R45 000 - R55 000 New Orders</option>
                            <option value="R55 000 - R65 000 New Orders">R55 000 - R65 000 New Orders</option>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label for="ab_notes">Notes</label>
                    <textarea id="ab_notes" name="notes" rows="3"></textarea>
                </div>
                <div class="modal-actions">
                    <button type="button" class="btn btn-secondary" onclick="closeAddBookingModal()">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Booking</button>
                </div>
            </form>
        </div>
    </div>

    <!-- View Booking Modal -->
    <div id="bookingModal" class="modal">
        <div class="modal-content modal-large">
            <span class="close" onclick="closeBookingModal()">&times;</span>
            <h2>Booking Details</h2>
            <div id="bookingDetails"></div>
            <div class="modal-actions" id="bookingModalActions"></div>
        </div>
    </div>

    <div id="dayNoteModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeDayNoteModal()">&times;</span>
            <h2>Day Planning</h2>
            <p id="dayNoteDateLabel" class="day-note-date-label"></p>
            <div class="form-group">
                <label for="dayNoteText">Note for this day</label>
                <textarea id="dayNoteText" class="day-note-textarea" rows="6" placeholder="Add notes for the team about this day..."></textarea>
            </div>
            <div class="day-time-block-section">
                <h3>Book Out Time</h3>
                <div class="form-row">
                    <div class="form-group">
                        <label for="dayBlockType">Type *</label>
                        <select id="dayBlockType">
                            <option value="second_fitting">Second Fitting</option>
                            <option value="alterations">Alterations Fitting</option>
                            <option value="note" selected>Note</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="dayBlockForBooking">Use existing client (optional)</label>
                        <select id="dayBlockForBooking">
                            <option value="">No &mdash; enter new client details below</option>
                        </select>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="dayBlockLocation">Location *</label>
                        <select id="dayBlockLocation">
                            <option value="">Select location</option>
                            <?php foreach ($locationsList as $loc): ?>
                                <option value="<?php echo $loc['id']; ?>"><?php echo htmlspecialchars($loc['city']); ?> &mdash; <?php echo htmlspecialchars($loc['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="dayBlockStudio">Studio *</label>
                        <select id="dayBlockStudio">
                            <option value="">Select location first</option>
                        </select>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="dayBlockStartTime">Start time *</label>
                        <select id="dayBlockStartTime">
                            <option value="">Select studio first</option>
                        </select>
                        <small class="day-block-help" id="dayBlockStartTimeHelp"></small>
                    </div>
                    <div class="form-group">
                        <label for="dayBlockDuration">Duration</label>
                        <select id="dayBlockDuration">
                            <option value="30">30 minutes</option>
                            <option value="60">60 minutes</option>
                            <option value="90" selected>90 minutes</option>
                            <option value="120">120 minutes</option>
                            <option value="150">150 minutes</option>
                            <option value="180">180 minutes</option>
                        </select>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="dayBlockClientName">Client Name *</label>
                        <input type="text" id="dayBlockClientName" placeholder="Full name">
                    </div>
                    <div class="form-group">
                        <label for="dayBlockClientEmail">Client Email</label>
                        <input type="email" id="dayBlockClientEmail" placeholder="email@example.com">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="dayBlockClientPhone">Client Phone</label>
                        <input type="tel" id="dayBlockClientPhone" placeholder="Phone number">
                    </div>
                </div>
                <div class="day-time-block-list-wrap">
                    <p class="day-time-block-list-title">Booked out times</p>
                    <div id="dayTimeBlockList" class="day-time-block-list"></div>
                </div>
            </div>
            <div class="modal-actions">
                <button type="button" class="btn btn-secondary" onclick="closeDayNoteModal()">Cancel</button>
                <button type="button" class="btn btn-primary" id="saveDayNoteBtn">Save</button>
            </div>
        </div>
    </div>
    
    <script>
        window.bookingsData = <?php echo json_encode($bookings, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
        window.studiosData  = <?php echo json_encode($studiosList, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
        window.dayNotesData = <?php echo json_encode($dayNotes, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
        window.dayTimeBlocksData = <?php echo json_encode($dayTimeBlocks, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
        window.locationsData = <?php echo json_encode($locationsList, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
    </script>
    <script src="<?php echo SITE_URL; ?>/assets/js/admin-bookings.js"></script>
    <?php include 'includes/admin-footer.php'; ?>
</body>
</html>
