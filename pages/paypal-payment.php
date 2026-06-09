<?php
require_once '../config/database.php';

$bookingId = isset($_GET['booking_id']) ? intval($_GET['booking_id']) : 0;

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
$conn->close();

if (!$booking) {
    header('Location: ' . SITE_URL . '/pages/booking.php');
    exit;
}

// Convert ZAR to USD (exchange rate: 18 ZAR = 1 USD)
define('ZAR_TO_USD_RATE', 18);
$bookingPriceUSD = $booking['price'] / ZAR_TO_USD_RATE;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Complete Payment - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="<?php echo SITE_URL; ?>/assets/css/style.css">
    <script src="https://www.paypal.com/sdk/js?client-id=<?php echo PAYPAL_CLIENT_ID; ?>&currency=USD"></script>
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <main>
        <section class="booking-hero">
            <div class="container">
                <h1>Complete Your Payment</h1>
                <p>Booking #<?php echo str_pad($bookingId, 6, '0', STR_PAD_LEFT); ?></p>
            </div>
        </section>
        
        <section class="payment-section">
            <div class="container" style="max-width: 600px;">
                <div class="payment-summary">
                    <h2>Payment Summary</h2>
                    <div class="summary-row">
                        <span>Bridal Appointment</span>
                        <span>R<?php echo number_format($booking['price'], 2); ?></span>
                    </div>
                    <div class="summary-row">
                        <span><strong><?php echo htmlspecialchars($booking['customer_name']); ?></strong></span>
                    </div>
                    <div class="summary-row">
                        <span><?php echo date('l, F j, Y', strtotime($booking['booking_date'])); ?></span>
                    </div>
                    <div class="summary-row">
                        <span><?php echo date('g:i A', strtotime($booking['booking_time'])); ?></span>
                    </div>
                    <hr>
                    <div class="summary-row total">
                        <span><strong>Total</strong></span>
                        <span><strong>R<?php echo number_format($booking['price'], 2); ?></strong></span>
                    </div>
                </div>
                
                <div id="paypal-button-container" style="margin-top: 2rem;"></div>
                
                <div id="payment-message" style="margin-top: 1rem; text-align: center;"></div>
            </div>
        </section>
    </main>
    
    <?php include '../includes/footer.php'; ?>
    
    <script>
        // Check if PayPal SDK loaded successfully
        if (typeof paypal === 'undefined') {
            document.getElementById('payment-message').innerHTML = '<p style="color: red;"><strong>PayPal SDK failed to load.</strong><br>This usually means the PayPal Client ID is not configured correctly.<br>Please contact the site administrator.</p>';
            document.getElementById('paypal-button-container').innerHTML = '<p style="text-align: center; padding: 2rem; background: #f9f9f9; border-radius: 8px;">PayPal payment is currently unavailable. Please <a href="<?php echo SITE_URL; ?>/pages/booking.php">try booking again</a> with a different payment method.</p>';
        } else {
            paypal.Buttons({
                createOrder: function(data, actions) {
                    return actions.order.create({
                        purchase_units: [{
                            amount: {
                                value: '<?php echo number_format($bookingPriceUSD, 2, '.', ''); ?>',
                                currency_code: 'USD'
                            },
                            description: 'Bridal Appointment - <?php echo date('Y-m-d', strtotime($booking['booking_date'])); ?>',
                            custom_id: '<?php echo $bookingId; ?>'
                        }]
                    });
                },
                onApprove: function(data, actions) {
                    return actions.order.capture().then(function(details) {
                        // Payment successful - update booking status
                        document.getElementById('payment-message').innerHTML = '<p style="color: green;">Processing payment...</p>';
                        
                        fetch('<?php echo SITE_URL; ?>/api/paypal-complete.php', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                            },
                            body: JSON.stringify({
                                booking_id: <?php echo $bookingId; ?>,
                                order_id: data.orderID,
                                payer_id: data.payerID,
                                details: details
                            })
                        })
                        .then(response => response.json())
                        .then(result => {
                            if (result.success) {
                                window.location.href = '<?php echo SITE_URL; ?>/pages/payment-return.php?id=<?php echo $bookingId; ?>&method=paypal&status=success';
                            } else {
                                document.getElementById('payment-message').innerHTML = '<p style="color: red;">Payment processing failed. Please contact us.</p>';
                            }
                        })
                        .catch(error => {
                            console.error('Error:', error);
                            document.getElementById('payment-message').innerHTML = '<p style="color: red;">An error occurred. Please contact us.</p>';
                        });
                    });
                },
                onError: function(err) {
                    console.error('PayPal error:', err);
                    document.getElementById('payment-message').innerHTML = '<p style="color: red;">Payment failed. Please try again or use a different payment method.</p>';
                },
                onCancel: function(data) {
                    window.location.href = '<?php echo SITE_URL; ?>/pages/payment-cancel.php?id=<?php echo $bookingId; ?>&method=paypal';
                }
            }).render('#paypal-button-container');
        }
    </script>
</body>
</html>
