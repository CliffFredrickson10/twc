<?php
require_once '../config/database.php';
$pageTitle = 'Booking Confirmation';

$bookingId = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($bookingId <= 0) {
    header('Location: ' . SITE_URL . '/pages/booking.php');
    exit;
}

// Fetch booking details
$conn = getDBConnection();
$stmt = $conn->prepare("
    SELECT 
        b.*, 
        s.name as studio_name,
        l.name as location_name,
        l.address as location_address,
        l.city as location_city
    FROM bookings b
    JOIN studios s ON b.studio_id = s.id
    JOIN locations l ON s.location_id = l.id
    WHERE b.id = ?
");
$stmt->bind_param("i", $bookingId);
$stmt->execute();
$result = $stmt->get_result();
$booking = $result->fetch_assoc();
$stmt->close();
$conn->close();

if (!$booking) {
    header('Location: ' . SITE_URL . '/pages/booking.php');
    exit;
}

include '../includes/header.php';
?>

<section class="page-header">
    <div class="container">
        <h1>Booking Confirmation</h1>
        <p class="subtitle">Your Appointment Has Been Scheduled</p>
    </div>
</section>

<section class="confirmation-content">
    <div class="container">
        <div class="confirmation-card">
            <?php if ($booking['payment_status'] === 'paid'): ?>
                <div class="success-icon">✓</div>
                <h2>Payment Successful!</h2>
                <p class="success-message">Your appointment has been confirmed and payment has been received.</p>
            <?php else: ?>
                <div class="warning-icon">⚠</div>
                <h2>Booking Pending Payment</h2>
                <p class="warning-message">Your booking is pending payment confirmation. If you completed payment, it may take a few minutes to process.</p>
            <?php endif; ?>

            <div class="booking-details">
                <h3>Appointment Details</h3>
                
                <div class="detail-grid">
                    <div class="detail-item">
                        <strong>Booking Reference:</strong>
                        <span>#<?php echo str_pad($booking['id'], 6, '0', STR_PAD_LEFT); ?></span>
                    </div>
                    
                    <div class="detail-item">
                        <strong>Name:</strong>
                        <span><?php echo htmlspecialchars($booking['customer_name']); ?></span>
                    </div>
                    
                    <div class="detail-item">
                        <strong>Email:</strong>
                        <span><?php echo htmlspecialchars($booking['customer_email']); ?></span>
                    </div>
                    
                    <div class="detail-item">
                        <strong>Phone:</strong>
                        <span><?php echo htmlspecialchars($booking['customer_phone']); ?></span>
                    </div>

                    <div class="detail-item">
                        <strong>Where You're Located:</strong>
                        <span><?php echo htmlspecialchars($booking['customer_location'] ?? ''); ?></span>
                    </div>

                    <div class="detail-item">
                        <strong>Your Wedding Date:</strong>
                        <span><?php echo !empty($booking['wedding_date']) ? date('l, F j, Y', strtotime($booking['wedding_date'])) : 'Not provided'; ?></span>
                    </div>

                    <div class="detail-item">
                        <strong>Standard Dress Size (SA):</strong>
                        <span><?php echo htmlspecialchars($booking['standard_dress_size'] ?? ''); ?></span>
                    </div>

                    <div class="detail-item">
                        <strong>Tried Dresses Before:</strong>
                        <span><?php echo !empty($booking['tried_on_dresses_before']) ? ucfirst($booking['tried_on_dresses_before']) : 'Not provided'; ?></span>
                    </div>
                    
                    <div class="detail-item">
                        <strong>Location:</strong>
                        <span><?php echo htmlspecialchars($booking['location_name']); ?> - <?php echo htmlspecialchars($booking['location_city']); ?></span>
                    </div>
                    
                    <div class="detail-item">
                        <strong>Studio:</strong>
                        <span><?php echo htmlspecialchars($booking['studio_name']); ?></span>
                    </div>
                    
                    <div class="detail-item">
                        <strong>Date:</strong>
                        <span><?php echo date('l, F j, Y', strtotime($booking['booking_date'])); ?></span>
                    </div>
                    
                    <div class="detail-item">
                        <strong>Time:</strong>
                        <span><?php echo date('g:i A', strtotime($booking['booking_time'])); ?></span>
                    </div>
                    
                    <div class="detail-item">
                        <strong>Duration:</strong>
                        <span><?php echo $booking['duration']; ?> minutes</span>
                    </div>
                    
                    <div class="detail-item">
                        <strong>Total Paid:</strong>
                        <span>R<?php echo number_format($booking['price'], 2); ?></span>
                    </div>
                    
                    <div class="detail-item">
                        <strong>Payment Method:</strong>
                        <span>
                            <?php 
                            if ($booking['payment_method'] === 'payfast') {
                                echo 'PayFast (Online)';
                            } elseif ($booking['payment_method'] === 'paypal') {
                                echo 'PayPal';
                            } else {
                                echo ucfirst($booking['payment_method']);
                            }
                            ?>
                        </span>
                    </div>
                    
                    <div class="detail-item">
                        <strong>Payment Status:</strong>
                        <span class="status-badge status-<?php echo $booking['payment_status']; ?>">
                            <?php echo ucfirst($booking['payment_status']); ?>
                        </span>
                    </div>
                </div>

                <?php if (!empty($booking['notes'])): ?>
                    <div class="notes-section">
                        <strong>Your Notes:</strong>
                        <p><?php echo nl2br(htmlspecialchars($booking['notes'])); ?></p>
                    </div>
                <?php endif; ?>
            </div>

            <div class="location-info">
                <h3>Studio Address</h3>
                <p><?php echo htmlspecialchars($booking['location_address']); ?></p>
            </div>

            <div class="next-steps">
                <h3>What to Expect</h3>
                <ul>
                    <li>A confirmation email has been sent to <?php echo htmlspecialchars($booking['customer_email']); ?></li>
                    <li>Please arrive 10 minutes before your scheduled time</li>
                    <li>Bring any inspiration photos or ideas you'd like to discuss</li>
                    <li>Wear appropriate undergarments (nude color recommended)</li>
                    <li>Bring shoes similar in height to your wedding shoes</li>
                    <?php if ($booking['payment_status'] !== 'paid'): ?>
                        <li><strong>Remember to complete your payment before your appointment</strong></li>
                    <?php endif; ?>
                </ul>
            </div>

            <div class="contact-help">
                <p>If you need to reschedule or have any questions, please contact us:</p>
                <p><strong>Email:</strong> info@theweddingcollective.co.za</p>
                <p><strong>Phone:</strong> +27 12 345 6789</p>
            </div>

            <div class="action-buttons">
                <a href="<?php echo SITE_URL; ?>/index.php" class="btn btn-primary">Back to Home</a>
                <a href="javascript:window.print()" class="btn btn-secondary">Print Confirmation</a>
            </div>
        </div>
    </div>
</section>

<?php include '../includes/footer.php'; ?>
