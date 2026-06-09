<?php
require_once '../config/database.php';
require_once 'auth.php';
requireAdminLogin();
requireAdminPermission('view_dashboard');

// Get statistics and analytics
$conn = getDBConnection();

// Core booking and revenue totals
$totals = $conn->query("SELECT 
    COUNT(*) AS total_bookings,
    SUM(CASE WHEN status = 'confirmed' THEN 1 ELSE 0 END) AS confirmed_bookings,
    SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) AS pending_bookings,
    SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) AS cancelled_bookings,
    SUM(CASE WHEN payment_status = 'paid' THEN 1 ELSE 0 END) AS paid_bookings,
    SUM(CASE WHEN payment_status = 'pending' THEN 1 ELSE 0 END) AS pending_payments,
    SUM(CASE WHEN payment_status = 'failed' THEN 1 ELSE 0 END) AS failed_payments,
    COALESCE(SUM(CASE WHEN payment_status = 'paid' THEN price ELSE 0 END), 0) AS total_revenue,
    COALESCE(AVG(price), 0) AS avg_booking_value,
    COALESCE(AVG(number_of_guests), 0) AS avg_guests,
    COALESCE(SUM(number_of_guests), 0) AS total_guests
FROM bookings")->fetch_assoc();

// Time-window analytics
$timeWindows = $conn->query("SELECT
    SUM(CASE WHEN booking_date = CURDATE() THEN 1 ELSE 0 END) AS today_bookings,
    SUM(CASE WHEN booking_date = CURDATE() + INTERVAL 1 DAY THEN 1 ELSE 0 END) AS tomorrow_bookings,
    SUM(CASE WHEN booking_date BETWEEN CURDATE() AND CURDATE() + INTERVAL 7 DAY THEN 1 ELSE 0 END) AS next_7_days,
    SUM(CASE WHEN booking_date BETWEEN CURDATE() AND CURDATE() + INTERVAL 30 DAY THEN 1 ELSE 0 END) AS next_30_days,
    COALESCE(SUM(CASE WHEN payment_status = 'paid' AND DATE_FORMAT(booking_date, '%Y-%m') = DATE_FORMAT(CURDATE(), '%Y-%m') THEN price ELSE 0 END), 0) AS revenue_this_month,
    COALESCE(SUM(CASE WHEN payment_status = 'paid' AND DATE_FORMAT(booking_date, '%Y-%m') = DATE_FORMAT(CURDATE() - INTERVAL 1 MONTH, '%Y-%m') THEN price ELSE 0 END), 0) AS revenue_last_month
FROM bookings")->fetch_assoc();

// Inventory and communication overview
$totalBrands = (int)$conn->query("SELECT COUNT(*) as count FROM brands WHERE is_active = 1")->fetch_assoc()['count'];
$totalDresses = (int)$conn->query("SELECT COUNT(*) as count FROM dresses WHERE is_available = 1")->fetch_assoc()['count'];
$totalContacts = (int)$conn->query("SELECT COUNT(*) as count FROM contact_messages WHERE status = 'new'")->fetch_assoc()['count'];

// Payment method breakdown
$paymentMethodResult = $conn->query("SELECT payment_method, COUNT(*) as count, COALESCE(SUM(CASE WHEN payment_status='paid' THEN price ELSE 0 END),0) as revenue
    FROM bookings
    GROUP BY payment_method
    ORDER BY count DESC");
$paymentMethods = [];
while ($row = $paymentMethodResult->fetch_assoc()) {
    $paymentMethods[] = $row;
}

// Top locations by booking count and revenue
$locationResult = $conn->query("SELECT l.city, l.name as location_name,
    COUNT(*) as booking_count,
    COALESCE(SUM(CASE WHEN b.payment_status='paid' THEN b.price ELSE 0 END),0) as revenue
    FROM bookings b
    JOIN studios s ON b.studio_id = s.id
    JOIN locations l ON s.location_id = l.id
    GROUP BY l.id
    ORDER BY booking_count DESC, revenue DESC");
$locationsAnalytics = [];
while ($row = $locationResult->fetch_assoc()) {
    $locationsAnalytics[] = $row;
}

// Top studios by booking count and revenue
$studioResult = $conn->query("SELECT s.name as studio_name, l.city,
    COUNT(*) as booking_count,
    COALESCE(SUM(CASE WHEN b.payment_status='paid' THEN b.price ELSE 0 END),0) as revenue
    FROM bookings b
    JOIN studios s ON b.studio_id = s.id
    JOIN locations l ON s.location_id = l.id
    GROUP BY s.id
    ORDER BY booking_count DESC, revenue DESC");
$studiosAnalytics = [];
while ($row = $studioResult->fetch_assoc()) {
    $studiosAnalytics[] = $row;
}

// Booking source breakdown
$sourceResult = $conn->query("SELECT 
    CASE 
        WHEN how_did_you_hear IS NULL OR how_did_you_hear = '' THEN 'Unknown / Not Provided'
        ELSE how_did_you_hear
    END as source,
    COUNT(*) as count
    FROM bookings
    GROUP BY source
    ORDER BY count DESC");
$sourcesAnalytics = [];
while ($row = $sourceResult->fetch_assoc()) {
    $sourcesAnalytics[] = $row;
}

// Weekday distribution
$weekdayResult = $conn->query("SELECT DAYNAME(booking_date) as weekday, COUNT(*) as count
    FROM bookings
    GROUP BY weekday
    ORDER BY FIELD(weekday, 'Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday')");
$weekdayAnalytics = [];
while ($row = $weekdayResult->fetch_assoc()) {
    $weekdayAnalytics[] = $row;
}

// Monthly revenue trend (last 6 months)
$monthlyRevenueResult = $conn->query("SELECT 
    DATE_FORMAT(booking_date, '%Y-%m') as month_key,
    DATE_FORMAT(booking_date, '%b %Y') as month_label,
    COALESCE(SUM(CASE WHEN payment_status = 'paid' THEN price ELSE 0 END), 0) as revenue
    FROM bookings
    WHERE booking_date >= DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 5 MONTH), '%Y-%m-01')
    GROUP BY month_key, month_label
    ORDER BY month_key ASC");
$monthlyRevenue = [];
while ($row = $monthlyRevenueResult->fetch_assoc()) {
    $monthlyRevenue[] = $row;
}

// Recent and upcoming bookings
$recentResult = $conn->query("SELECT b.id, b.customer_name, b.booking_date, b.booking_time, b.status, b.payment_status, s.name as studio_name, l.city
    FROM bookings b
    JOIN studios s ON b.studio_id = s.id
    JOIN locations l ON s.location_id = l.id
    ORDER BY b.created_at DESC
    LIMIT 8");
$recentBookings = [];
while ($row = $recentResult->fetch_assoc()) {
    $recentBookings[] = $row;
}

$upcomingResult = $conn->query("SELECT b.id, b.customer_name, b.booking_date, b.booking_time, b.status, s.name as studio_name, l.city
    FROM bookings b
    JOIN studios s ON b.studio_id = s.id
    JOIN locations l ON s.location_id = l.id
    WHERE b.booking_date >= CURDATE() AND b.status != 'cancelled'
    ORDER BY b.booking_date ASC, b.booking_time ASC
    LIMIT 8");
$upcomingBookings = [];
while ($row = $upcomingResult->fetch_assoc()) {
    $upcomingBookings[] = $row;
}

$totalBookings = (int)($totals['total_bookings'] ?? 0);
$confirmedBookings = (int)($totals['confirmed_bookings'] ?? 0);
$pendingBookings = (int)($totals['pending_bookings'] ?? 0);
$cancelledBookings = (int)($totals['cancelled_bookings'] ?? 0);
$paidBookings = (int)($totals['paid_bookings'] ?? 0);
$pendingPayments = (int)($totals['pending_payments'] ?? 0);
$failedPayments = (int)($totals['failed_payments'] ?? 0);
$totalRevenue = (float)($totals['total_revenue'] ?? 0);
$avgBookingValue = (float)($totals['avg_booking_value'] ?? 0);
$avgGuests = (float)($totals['avg_guests'] ?? 0);
$totalGuests = (int)($totals['total_guests'] ?? 0);

$todayBookings = (int)($timeWindows['today_bookings'] ?? 0);
$tomorrowBookings = (int)($timeWindows['tomorrow_bookings'] ?? 0);
$next7Days = (int)($timeWindows['next_7_days'] ?? 0);
$next30Days = (int)($timeWindows['next_30_days'] ?? 0);
$revenueThisMonth = (float)($timeWindows['revenue_this_month'] ?? 0);
$revenueLastMonth = (float)($timeWindows['revenue_last_month'] ?? 0);

$confirmationRate = $totalBookings > 0 ? ($confirmedBookings / $totalBookings) * 100 : 0;
$cancellationRate = $totalBookings > 0 ? ($cancelledBookings / $totalBookings) * 100 : 0;
$paymentSuccessRate = $totalBookings > 0 ? ($paidBookings / $totalBookings) * 100 : 0;
$monthlyGrowth = $revenueLastMonth > 0 ? (($revenueThisMonth - $revenueLastMonth) / $revenueLastMonth) * 100 : 0;

$maxMonthlyRevenue = 0.0;
foreach ($monthlyRevenue as $item) {
    $maxMonthlyRevenue = max($maxMonthlyRevenue, (float)$item['revenue']);
}

$maxWeekdayCount = 0;
foreach ($weekdayAnalytics as $item) {
    $maxWeekdayCount = max($maxWeekdayCount, (int)$item['count']);
}

$maxPaymentCount = 0;
foreach ($paymentMethods as $item) {
    $maxPaymentCount = max($maxPaymentCount, (int)$item['count']);
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - The Wedding Collective</title>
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
                <h1>Dashboard</h1>
                <p>Welcome back, <?php echo htmlspecialchars($_SESSION['admin_username']); ?>!</p>
            </div>
            
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon">📅</div>
                    <div class="stat-content">
                        <div class="stat-value"><?php echo $totalBookings; ?></div>
                        <div class="stat-label">Total Bookings</div>
                    </div>
                </div>

                <div class="stat-card highlight">
                    <div class="stat-icon">💰</div>
                    <div class="stat-content">
                        <div class="stat-value">R<?php echo number_format($totalRevenue, 0); ?></div>
                        <div class="stat-label">Total Revenue (Paid)</div>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon">✅</div>
                    <div class="stat-content">
                        <div class="stat-value"><?php echo $confirmedBookings; ?></div>
                        <div class="stat-label">Confirmed Bookings</div>
                    </div>
                </div>
                
                <div class="stat-card highlight">
                    <div class="stat-icon">⏳</div>
                    <div class="stat-content">
                        <div class="stat-value"><?php echo $pendingBookings; ?></div>
                        <div class="stat-label">Pending Bookings</div>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon">❌</div>
                    <div class="stat-content">
                        <div class="stat-value"><?php echo $cancelledBookings; ?></div>
                        <div class="stat-label">Cancelled Bookings</div>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">📆</div>
                    <div class="stat-content">
                        <div class="stat-value"><?php echo $todayBookings; ?></div>
                        <div class="stat-label">Today's Appointments</div>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon">💳</div>
                    <div class="stat-content">
                        <div class="stat-value"><?php echo $paidBookings; ?></div>
                        <div class="stat-label">Paid Bookings</div>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon">📈</div>
                    <div class="stat-content">
                        <div class="stat-value"><?php echo number_format($confirmationRate, 1); ?>%</div>
                        <div class="stat-label">Confirmation Rate</div>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon">📉</div>
                    <div class="stat-content">
                        <div class="stat-value"><?php echo number_format($cancellationRate, 1); ?>%</div>
                        <div class="stat-label">Cancellation Rate</div>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon">🧾</div>
                    <div class="stat-content">
                        <div class="stat-value">R<?php echo number_format($avgBookingValue, 0); ?></div>
                        <div class="stat-label">Avg Booking Value</div>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon">👥</div>
                    <div class="stat-content">
                        <div class="stat-value"><?php echo $totalGuests; ?></div>
                        <div class="stat-label">Total Guests Added</div>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon">🗓️</div>
                    <div class="stat-content">
                        <div class="stat-value"><?php echo $next7Days; ?></div>
                        <div class="stat-label">Bookings Next 7 Days</div>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">👗</div>
                    <div class="stat-content">
                        <div class="stat-value"><?php echo $totalDresses; ?></div>
                        <div class="stat-label">Available Dresses</div>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">🏷️</div>
                    <div class="stat-content">
                        <div class="stat-value"><?php echo $totalBrands; ?></div>
                        <div class="stat-label">Active Brands</div>
                    </div>
                </div>
                
                <div class="stat-card highlight">
                    <div class="stat-icon">✉️</div>
                    <div class="stat-content">
                        <div class="stat-value"><?php echo $totalContacts; ?></div>
                        <div class="stat-label">New Messages</div>
                    </div>
                </div>
            </div>

            <div class="analytics-grid">
                <section class="analytics-card">
                    <h2>Revenue Overview</h2>
                    <div class="analytics-metrics">
                        <div>
                            <span class="metric-label">This Month</span>
                            <strong>R<?php echo number_format($revenueThisMonth, 2); ?></strong>
                        </div>
                        <div>
                            <span class="metric-label">Last Month</span>
                            <strong>R<?php echo number_format($revenueLastMonth, 2); ?></strong>
                        </div>
                        <div>
                            <span class="metric-label">Growth</span>
                            <strong class="<?php echo $monthlyGrowth >= 0 ? 'trend-up' : 'trend-down'; ?>">
                                <?php echo ($monthlyGrowth >= 0 ? '+' : '') . number_format($monthlyGrowth, 1); ?>%
                            </strong>
                        </div>
                    </div>
                </section>

                <section class="analytics-card">
                    <h2>Operational Snapshot</h2>
                    <div class="analytics-metrics">
                        <div>
                            <span class="metric-label">Tomorrow</span>
                            <strong><?php echo $tomorrowBookings; ?></strong>
                        </div>
                        <div>
                            <span class="metric-label">Next 30 Days</span>
                            <strong><?php echo $next30Days; ?></strong>
                        </div>
                        <div>
                            <span class="metric-label">Payment Success</span>
                            <strong><?php echo number_format($paymentSuccessRate, 1); ?>%</strong>
                        </div>
                        <div>
                            <span class="metric-label">Avg Guests / Booking</span>
                            <strong><?php echo number_format($avgGuests, 2); ?></strong>
                        </div>
                    </div>
                </section>
            </div>

            <div class="analytics-grid">
                <section class="analytics-card">
                    <h2>Revenue by Month (Last 6 Months)</h2>
                    <div class="chart-bars">
                        <?php foreach ($monthlyRevenue as $item): ?>
                            <?php $width = $maxMonthlyRevenue > 0 ? ((float)$item['revenue'] / $maxMonthlyRevenue) * 100 : 0; ?>
                            <div class="chart-row">
                                <span class="chart-label"><?php echo htmlspecialchars($item['month_label']); ?></span>
                                <div class="chart-track">
                                    <div class="chart-fill chart-fill-revenue" style="width: <?php echo number_format($width, 2); ?>%;"></div>
                                </div>
                                <span class="chart-value">R<?php echo number_format((float)$item['revenue'], 2); ?></span>
                            </div>
                        <?php endforeach; ?>
                        <?php if (empty($monthlyRevenue)): ?>
                            <p class="chart-empty">No monthly revenue data available.</p>
                        <?php endif; ?>
                    </div>
                </section>

                <section class="analytics-card">
                    <h2>Bookings by Weekday</h2>
                    <div class="chart-bars">
                        <?php foreach ($weekdayAnalytics as $item): ?>
                            <?php $width = $maxWeekdayCount > 0 ? ((int)$item['count'] / $maxWeekdayCount) * 100 : 0; ?>
                            <div class="chart-row">
                                <span class="chart-label"><?php echo htmlspecialchars($item['weekday']); ?></span>
                                <div class="chart-track">
                                    <div class="chart-fill chart-fill-weekday" style="width: <?php echo number_format($width, 2); ?>%;"></div>
                                </div>
                                <span class="chart-value"><?php echo (int)$item['count']; ?></span>
                            </div>
                        <?php endforeach; ?>
                        <?php if (empty($weekdayAnalytics)): ?>
                            <p class="chart-empty">No weekday booking data available.</p>
                        <?php endif; ?>
                    </div>
                </section>
            </div>

            <div class="analytics-grid">
                <section class="analytics-card">
                    <h2>Payment Method Share</h2>
                    <div class="chart-bars">
                        <?php foreach ($paymentMethods as $method): ?>
                            <?php $width = $maxPaymentCount > 0 ? ((int)$method['count'] / $maxPaymentCount) * 100 : 0; ?>
                            <div class="chart-row">
                                <span class="chart-label"><?php echo htmlspecialchars(ucfirst($method['payment_method'])); ?></span>
                                <div class="chart-track">
                                    <div class="chart-fill chart-fill-payment" style="width: <?php echo number_format($width, 2); ?>%;"></div>
                                </div>
                                <span class="chart-value"><?php echo (int)$method['count']; ?></span>
                            </div>
                        <?php endforeach; ?>
                        <?php if (empty($paymentMethods)): ?>
                            <p class="chart-empty">No payment method data available.</p>
                        <?php endif; ?>
                    </div>
                </section>
            </div>

            <div class="analytics-grid">
                <section class="analytics-card">
                    <h2>Payment Method Performance</h2>
                    <div class="analytics-table-wrap">
                        <table class="analytics-table">
                            <thead>
                                <tr>
                                    <th>Method</th>
                                    <th>Bookings</th>
                                    <th>Revenue</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($paymentMethods as $method): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars(ucfirst($method['payment_method'])); ?></td>
                                        <td><?php echo (int)$method['count']; ?></td>
                                        <td>R<?php echo number_format((float)$method['revenue'], 2); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                                <?php if (empty($paymentMethods)): ?>
                                    <tr><td colspan="3">No payment data available.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="inline-metrics">
                        <span class="status-badge status-paid">Paid: <?php echo $paidBookings; ?></span>
                        <span class="status-badge status-pending">Pending: <?php echo $pendingPayments; ?></span>
                        <span class="status-badge status-failed">Failed: <?php echo $failedPayments; ?></span>
                    </div>
                </section>

                <section class="analytics-card">
                    <h2>Booking Source Insights</h2>
                    <div class="analytics-table-wrap">
                        <table class="analytics-table">
                            <thead>
                                <tr>
                                    <th>Source</th>
                                    <th>Bookings</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($sourcesAnalytics as $source): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($source['source']); ?></td>
                                        <td><?php echo (int)$source['count']; ?></td>
                                    </tr>
                                <?php endforeach; ?>
                                <?php if (empty($sourcesAnalytics)): ?>
                                    <tr><td colspan="2">No source data available.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>

            <div class="analytics-grid">
                <section class="analytics-card">
                    <h2>Top Locations</h2>
                    <div class="analytics-table-wrap">
                        <table class="analytics-table">
                            <thead>
                                <tr>
                                    <th>Location</th>
                                    <th>Bookings</th>
                                    <th>Revenue</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($locationsAnalytics as $location): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($location['city']); ?> <small>(<?php echo htmlspecialchars($location['location_name']); ?>)</small></td>
                                        <td><?php echo (int)$location['booking_count']; ?></td>
                                        <td>R<?php echo number_format((float)$location['revenue'], 2); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                                <?php if (empty($locationsAnalytics)): ?>
                                    <tr><td colspan="3">No location analytics available.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </section>

                <section class="analytics-card">
                    <h2>Top Studios</h2>
                    <div class="analytics-table-wrap">
                        <table class="analytics-table">
                            <thead>
                                <tr>
                                    <th>Studio</th>
                                    <th>Bookings</th>
                                    <th>Revenue</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($studiosAnalytics as $studio): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($studio['studio_name']); ?> <small>(<?php echo htmlspecialchars($studio['city']); ?>)</small></td>
                                        <td><?php echo (int)$studio['booking_count']; ?></td>
                                        <td>R<?php echo number_format((float)$studio['revenue'], 2); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                                <?php if (empty($studiosAnalytics)): ?>
                                    <tr><td colspan="3">No studio analytics available.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>

            <div class="analytics-grid">
                <section class="analytics-card">
                    <h2>Bookings by Weekday</h2>
                    <div class="analytics-table-wrap">
                        <table class="analytics-table">
                            <thead>
                                <tr>
                                    <th>Weekday</th>
                                    <th>Bookings</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($weekdayAnalytics as $weekday): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($weekday['weekday']); ?></td>
                                        <td><?php echo (int)$weekday['count']; ?></td>
                                    </tr>
                                <?php endforeach; ?>
                                <?php if (empty($weekdayAnalytics)): ?>
                                    <tr><td colspan="2">No weekday analytics available.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </section>

                <section class="analytics-card">
                    <h2>Upcoming Bookings</h2>
                    <div class="analytics-table-wrap">
                        <table class="analytics-table">
                            <thead>
                                <tr>
                                    <th>Reference</th>
                                    <th>Customer</th>
                                    <th>Date/Time</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($upcomingBookings as $booking): ?>
                                    <tr>
                                        <td>#<?php echo str_pad($booking['id'], 6, '0', STR_PAD_LEFT); ?></td>
                                        <td><?php echo htmlspecialchars($booking['customer_name']); ?> <small>(<?php echo htmlspecialchars($booking['city']); ?>)</small></td>
                                        <td><?php echo date('M j, Y', strtotime($booking['booking_date'])); ?> <small><?php echo date('g:i A', strtotime($booking['booking_time'])); ?></small></td>
                                        <td><span class="status-badge status-<?php echo htmlspecialchars($booking['status']); ?>"><?php echo htmlspecialchars(ucfirst($booking['status'])); ?></span></td>
                                    </tr>
                                <?php endforeach; ?>
                                <?php if (empty($upcomingBookings)): ?>
                                    <tr><td colspan="4">No upcoming bookings.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>

            <section class="analytics-card recent-bookings-card">
                <h2>Recently Created Bookings</h2>
                <div class="analytics-table-wrap">
                    <table class="analytics-table">
                        <thead>
                            <tr>
                                <th>Reference</th>
                                <th>Customer</th>
                                <th>Studio</th>
                                <th>Date/Time</th>
                                <th>Booking Status</th>
                                <th>Payment Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentBookings as $booking): ?>
                                <tr>
                                    <td>#<?php echo str_pad($booking['id'], 6, '0', STR_PAD_LEFT); ?></td>
                                    <td><?php echo htmlspecialchars($booking['customer_name']); ?></td>
                                    <td><?php echo htmlspecialchars($booking['studio_name']); ?> <small>(<?php echo htmlspecialchars($booking['city']); ?>)</small></td>
                                    <td><?php echo date('M j, Y', strtotime($booking['booking_date'])); ?> <small><?php echo date('g:i A', strtotime($booking['booking_time'])); ?></small></td>
                                    <td><span class="status-badge status-<?php echo htmlspecialchars($booking['status']); ?>"><?php echo htmlspecialchars(ucfirst($booking['status'])); ?></span></td>
                                    <td><span class="status-badge status-<?php echo htmlspecialchars($booking['payment_status']); ?>"><?php echo htmlspecialchars(ucfirst($booking['payment_status'])); ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if (empty($recentBookings)): ?>
                                <tr><td colspan="6">No recent bookings.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>
            
            <div class="quick-actions">
                <h2>Quick Actions</h2>
                <div class="action-buttons">
                    <?php if (hasAdminPermission('manage_bookings')): ?>
                        <a href="bookings.php" class="btn btn-primary">Manage Bookings</a>
                    <?php endif; ?>
                    <?php if (hasAdminPermission('view_dashboard')): ?>
                        <a href="contact-messages.php" class="btn btn-primary">Open Inbox</a>
                    <?php endif; ?>
                    <?php if (hasAdminPermission('manage_brands')): ?>
                        <a href="brands.php" class="btn btn-primary">Manage Brands</a>
                    <?php endif; ?>
                    <?php if (hasAdminPermission('manage_dresses')): ?>
                        <a href="dresses.php" class="btn btn-primary">Manage Dresses</a>
                    <?php endif; ?>
                    <?php if (hasAdminPermission('manage_permissions')): ?>
                        <a href="users.php" class="btn btn-primary">Manage User Permissions</a>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>
    <?php include 'includes/admin-footer.php'; ?>
</body>
</html>
