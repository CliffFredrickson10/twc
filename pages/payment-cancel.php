<?php
require_once '../config/database.php';

// Get booking ID and payment method from query parameter
$bookingId = isset($_GET['id']) ? intval($_GET['id']) : 0;
$paymentMethod = isset($_GET['method']) ? $_GET['method'] : '';

// Get booking details if ID provided
$booking = null;
if ($bookingId > 0) {
    $conn = getDBConnection();
    $stmt = $conn->prepare("SELECT * FROM bookings WHERE id = ?");
    $stmt->bind_param("i", $bookingId);
    $stmt->execute();
    $result = $stmt->get_result();
    $booking = $result->fetch_assoc();
    $stmt->close();
    $conn->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Cancelled - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="<?php echo SITE_URL; ?>/assets/css/style.css">
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <main>
        <section class="confirmation-section">
            <div class="container">
                <div class="confirmation-card">
                    <div class="warning-icon">⚠</div>
                    <h2>Payment Cancelled</h2>
                    <p class="warning-message">You have cancelled the payment process.</p>
                    
                    <?php if ($booking): ?>
                        <div class="info-box" style="background: #fff3cd; border-left: 4px solid #ffc107; padding: 1.5rem; margin: 2rem 0; border-radius: 4px;">
                            <h3 style="margin-top: 0; color: #856404;">Your Booking is Still Reserved</h3>
                            <p style="color: #856404; margin-bottom: 1rem;">
                                Booking Reference: <strong>#<?php echo str_pad($bookingId, 6, '0', STR_PAD_LEFT); ?></strong>
                            </p>
                            <p style="color: #856404; margin-bottom: 0;">
                                Your appointment slot for <strong><?php echo date('F j, Y', strtotime($booking['booking_date'])); ?> 
                                at <?php echo date('g:i A', strtotime($booking['booking_time'])); ?></strong> is temporarily reserved, 
                                but payment is required to confirm your booking.
                            </p>
                        </div>

                        <div class="next-steps">
                            <h3>What Would You Like to Do?</h3>
                            <div class="action-options" style="display: grid; gap: 1rem; margin-top: 1.5rem;">
                                <div class="option-card" style="border: 2px solid var(--primary-color); padding: 1.5rem; border-radius: 8px;">
                                    <h4 style="color: var(--secondary-color); margin-top: 0;">Complete Your Payment</h4>
                                    <p>Return to complete your payment and confirm your booking.</p>
                                    <?php if ($paymentMethod === 'payfast'): ?>
                                        <a href="<?php echo SITE_URL; ?>/api/retry-payment.php?id=<?php echo $bookingId; ?>&method=payfast" class="btn btn-primary">Retry PayFast Payment</a>
                                    <?php elseif ($paymentMethod === 'paypal'): ?>
                                        <a href="<?php echo SITE_URL; ?>/pages/paypal-payment.php?booking_id=<?php echo $bookingId; ?>" class="btn btn-primary">Retry PayPal Payment</a>
                                    <?php else: ?>
                                        <a href="<?php echo SITE_URL; ?>/pages/booking.php?retry=<?php echo $bookingId; ?>" class="btn btn-primary">Complete Payment</a>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="option-card" style="border: 1px solid var(--border-color); padding: 1.5rem; border-radius: 8px;">
                                    <h4 style="color: var(--text-dark); margin-top: 0;">Try a Different Payment Method</h4>
                                    <p>Choose an alternative payment option for your booking.</p>
                                    <a href="<?php echo SITE_URL; ?>/pages/booking.php?retry=<?php echo $bookingId; ?>" class="btn btn-secondary">Change Payment Method</a>
                                </div>
                                
                                <div class="option-card" style="border: 1px solid var(--border-color); padding: 1.5rem; border-radius: 8px;">
                                    <h4 style="color: var(--text-dark); margin-top: 0;">Start a New Booking</h4>
                                    <p>If you'd like to choose a different date or time.</p>
                                    <a href="<?php echo SITE_URL; ?>/pages/booking.php" class="btn btn-secondary">New Booking</a>
                                </div>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="next-steps">
                            <h3>What Would You Like to Do?</h3>
                            <div class="action-buttons" style="margin-top: 1.5rem;">
                                <a href="<?php echo SITE_URL; ?>/pages/booking.php" class="btn btn-primary">Make a New Booking</a>
                                <a href="<?php echo SITE_URL; ?>/index.php" class="btn btn-secondary">Back to Home</a>
                            </div>
                        </div>
                    <?php endif; ?>

                    <div style="margin-top: 3rem; padding-top: 2rem; border-top: 1px solid var(--border-color);">
                        <h3>Need Help?</h3>
                        <p>If you're experiencing payment issues or have questions, please contact us:</p>
                        <ul style="list-style: none; padding: 0;">
                            <li><strong>Email:</strong> info@theweddingcollective.co.za</li>
                            <li><strong>Phone:</strong> +27 (0)12 345 6789</li>
                        </ul>
                    </div>
                </div>
            </div>
        </section>
    </main>
    
    <?php include '../includes/footer.php'; ?>
</body>
</html>
