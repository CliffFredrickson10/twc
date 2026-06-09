<?php
require_once '../config/database.php';

// Get booking ID from query parameter
$bookingId = isset($_GET['id']) ? intval($_GET['id']) : 0;
$paymentMethod = isset($_GET['method']) ? $_GET['method'] : '';
$status = isset($_GET['status']) ? $_GET['status'] : 'pending';

if ($bookingId <= 0) {
    header('Location: ' . SITE_URL . '/pages/booking.php');
    exit;
}

// Get booking details
$conn = getDBConnection();
$stmt = $conn->prepare("SELECT * FROM bookings WHERE id = ?");
$stmt->bind_param("i", $bookingId);
$stmt->execute();
$result = $stmt->get_result();
$booking = $result->fetch_assoc();
$stmt->close();

if (!$booking) {
    $conn->close();
    header('Location: ' . SITE_URL . '/pages/booking.php');
    exit;
}

// For PayFast, wait for ITN notification to confirm payment
// For PayPal, payment is already confirmed via API
if ($paymentMethod === 'paypal' && $status === 'success') {
    // PayPal payment already confirmed, update if needed
    if ($booking['payment_status'] !== 'paid') {
        $stmt = $conn->prepare("UPDATE bookings SET payment_status = 'paid', status = 'confirmed' WHERE id = ?");
        $stmt->bind_param("i", $bookingId);
        $stmt->execute();
        $stmt->close();
    }
}

// Fallback for local development: if PayFast ITN cannot reach localhost,
// validate the browser return signature and mark payment as paid when COMPLETE.
if ($paymentMethod === 'payfast' && $booking['payment_status'] !== 'paid') {
    $returnPaymentStatus = strtoupper($_GET['payment_status'] ?? '');
    $returnPfPaymentId = trim($_GET['pf_payment_id'] ?? '');
    $returnSignature = trim($_GET['signature'] ?? '');

    if ($returnPaymentStatus === 'COMPLETE' && $returnSignature !== '') {
        $pfData = $_GET;
        unset($pfData['signature']);

        $generatedSignature = generatePayFastSignature($pfData, PAYFAST_PASSPHRASE);

        if (hash_equals($generatedSignature, $returnSignature)) {
            $reference = $returnPfPaymentId !== '' ? $returnPfPaymentId : null;
            $stmt = $conn->prepare("UPDATE bookings SET payment_status = 'paid', status = 'confirmed', payment_reference = ? WHERE id = ?");
            $stmt->bind_param("si", $reference, $bookingId);
            $stmt->execute();
            $stmt->close();

            // Refresh booking values for display.
            $stmt = $conn->prepare("SELECT * FROM bookings WHERE id = ?");
            $stmt->bind_param("i", $bookingId);
            $stmt->execute();
            $result = $stmt->get_result();
            $booking = $result->fetch_assoc();
            $stmt->close();

            // Send confirmation email for local-dev fallback path
            sendBookingConfirmationEmail($bookingId);
        }
    }
}

$conn->close();

// Get studio details
$conn = getDBConnection();
$stmt = $conn->prepare("
    SELECT s.*, l.name as location_name, l.address as location_address, l.city, '' as location_phone 
    FROM studios s 
    JOIN locations l ON s.location_id = l.id 
    WHERE s.id = ?
");
$stmt->bind_param("i", $booking['studio_id']);
$stmt->execute();
$result = $stmt->get_result();
$studio = $result->fetch_assoc();
$stmt->close();
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Return - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="<?php echo SITE_URL; ?>/assets/css/style.css">
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <main>
        <section class="confirmation-section">
            <div class="container">
                <div class="confirmation-card">
                    <?php if ($paymentMethod === 'paypal' && $status === 'success'): ?>
                        <div class="success-icon">✓</div>
                        <h2>Payment Successful!</h2>
                        <p class="success-message">Your appointment has been confirmed and payment has been received via PayPal.</p>
                    <?php elseif ($paymentMethod === 'payfast' && $booking['payment_status'] === 'paid'): ?>
                        <div class="success-icon">✓</div>
                        <h2>Payment Successful!</h2>
                        <p class="success-message">Your appointment has been confirmed and payment has been received via PayFast.</p>
                    <?php elseif ($paymentMethod === 'payfast'): ?>
                        <div class="info-icon">ℹ</div>
                        <h2>Payment Processing</h2>
                        <p class="info-message">Thank you for your payment via PayFast. We are confirming your transaction.</p>
                        <p style="color: #666; font-size: 0.9rem; margin-top: 1rem;">Your booking status will be updated within a few minutes once PayFast confirms the payment.</p>
                    <?php else: ?>
                        <div class="warning-icon">⚠</div>
                        <h2>Payment Pending</h2>
                        <p class="warning-message">Your booking is pending payment confirmation.</p>
                    <?php endif; ?>

                    <div class="booking-details">
                        <h3>Appointment Details</h3>
                        
                        <div class="detail-grid">
                            <div class="detail-item">
                                <strong>Booking Reference:</strong>
                                <span>#<?php echo str_pad($bookingId, 6, '0', STR_PAD_LEFT); ?></span>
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
                                <strong>Location:</strong>
                                <span><?php echo htmlspecialchars($studio['location_name']); ?></span>
                            </div>
                            
                            <div class="detail-item">
                                <strong>Studio:</strong>
                                <span><?php echo htmlspecialchars($studio['name']); ?></span>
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
                        <h3>Studio Location</h3>
                        <p><strong><?php echo htmlspecialchars($studio['name']); ?></strong></p>
                        <p><?php echo htmlspecialchars($studio['location_address']); ?></p>
                        <p><?php echo htmlspecialchars($studio['city']); ?></p>
                        <?php if ($studio['location_phone']): ?>
                            <p>Phone: <?php echo htmlspecialchars($studio['location_phone']); ?></p>
                        <?php endif; ?>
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
                                <li><strong>Your payment confirmation will be sent once processed</strong></li>
                            <?php endif; ?>
                        </ul>
                    </div>

                    <div class="action-buttons">
                        <a href="<?php echo SITE_URL; ?>/index.php" class="btn btn-primary">Back to Home</a>
                        <a href="<?php echo SITE_URL; ?>/pages/brand-dresses.php" class="btn btn-secondary">Browse Dresses</a>
                    </div>
                </div>
            </div>
        </section>
    </main>
    
    <?php include '../includes/footer.php'; ?>
</body>
</html>
