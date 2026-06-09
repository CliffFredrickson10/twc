<?php
require_once '../config/database.php';

$brandId = isset($_GET['brand_id']) ? intval($_GET['brand_id']) : 0;

if ($brandId <= 0) {
    header('Location: ' . SITE_URL . '/pages/catalogue.php');
    exit;
}

$conn = getDBConnection();

// Fetch brand details
$stmt = $conn->prepare("SELECT * FROM brands WHERE id = ? AND is_active = 1");
$stmt->bind_param("i", $brandId);
$stmt->execute();
$result = $stmt->get_result();
$brand = $result->fetch_assoc();
$stmt->close();

if (!$brand) {
    header('Location: ' . SITE_URL . '/pages/catalogue.php');
    exit;
}

// Fetch dresses for this brand
$stmt = $conn->prepare("SELECT * FROM dresses WHERE brand_id = ? AND is_available = 1 ORDER BY featured DESC, name");
$stmt->bind_param("i", $brandId);
$stmt->execute();
$result = $stmt->get_result();
$dresses = [];
while ($row = $result->fetch_assoc()) {
    $dresses[] = $row;
}
$stmt->close();
$conn->close();

$pageTitle = $brand['name'] . ' Collection';
include '../includes/header.php';
?>

<section class="page-header">
    <div class="container">
        <div class="brand-header-detail">
            <a href="<?php echo SITE_URL; ?>/pages/catalogue.php" class="back-link">← Back to All Designers</a>
            <h1><?php echo htmlspecialchars($brand['name']); ?></h1>
            <div class="brand-meta">
                <?php if ($brand['country']): ?>
                    <span class="brand-origin">📍 <?php echo htmlspecialchars($brand['country']); ?></span>
                <?php endif; ?>
                <span class="dress-count"><?php echo count($dresses); ?> Dress<?php echo count($dresses) !== 1 ? 'es' : ''; ?> Available</span>
            </div>
            <p class="brand-description-full"><?php echo htmlspecialchars($brand['description']); ?></p>
        </div>
    </div>
</section>

<section class="dresses-collection">
    <div class="container">
        <?php if (empty($dresses)): ?>
            <div class="no-dresses">
                <h2>No Dresses Currently Available</h2>
                <p>We're updating our collection. Please check back soon or explore other designers.</p>
                <a href="<?php echo SITE_URL; ?>/pages/catalogue.php" class="btn btn-primary">Browse All Designers</a>
            </div>
        <?php else: ?>
            <div class="dresses-grid">
                <?php foreach ($dresses as $dress): ?>
                    <div class="dress-card <?php echo $dress['featured'] ? 'featured' : ''; ?>">
                        <?php if ($dress['featured']): ?>
                            <span class="featured-badge">Featured</span>
                        <?php endif; ?>
                        
                        <div class="dress-image-placeholder">
                            <?php if ($dress['image_url']): ?>
                                <img src="<?php echo SITE_URL . htmlspecialchars($dress['image_url']); ?>" alt="<?php echo htmlspecialchars($dress['name']); ?>" class="dress-image">
                            <?php else: ?>
                                <div class="dress-silhouette-icon">
                                    <?php 
                                    // Icon based on silhouette
                                    $icon = '👗';
                                    if (stripos($dress['silhouette'], 'ball') !== false) $icon = '👑';
                                    elseif (stripos($dress['silhouette'], 'mermaid') !== false) $icon = '🧜‍♀️';
                                    elseif (stripos($dress['silhouette'], 'sheath') !== false) $icon = '✨';
                                    echo $icon;
                                    ?>
                                </div>
                            <?php endif; ?>
                            <div class="dress-quick-info">
                                <span class="dress-silhouette"><?php echo htmlspecialchars($dress['silhouette']); ?></span>
                            </div>
                        </div>
                        
                        <div class="dress-details">
                            <h3 class="dress-name"><?php echo htmlspecialchars($dress['name']); ?></h3>
                            
                            <div class="dress-specs">
                                <?php if ($dress['style']): ?>
                                    <span class="dress-spec">Style: <?php echo htmlspecialchars($dress['style']); ?></span>
                                <?php endif; ?>
                                <?php if ($dress['neckline']): ?>
                                    <span class="dress-spec">Neckline: <?php echo htmlspecialchars($dress['neckline']); ?></span>
                                <?php endif; ?>
                                <?php if ($dress['fabric']): ?>
                                    <span class="dress-spec">Fabric: <?php echo htmlspecialchars($dress['fabric']); ?></span>
                                <?php endif; ?>
                            </div>
                            
                            <p class="dress-description"><?php echo nl2br(htmlspecialchars($dress['description'])); ?></p>
                            
                            <div class="dress-footer">
                                <?php if ($dress['price_min'] && $dress['price_min'] > 0): ?>
                                    <span class="dress-price">
                                        <?php if ($dress['price_min'] == $dress['price_max']): ?>
                                            R<?php echo number_format($dress['price_min'], 0); ?>
                                        <?php else: ?>
                                            R<?php echo number_format($dress['price_min'], 0); ?> - R<?php echo number_format($dress['price_max'], 0); ?>
                                        <?php endif; ?>
                                    </span>
                                <?php endif; ?>
                                <?php if ($dress['size_range']): ?>
                                    <span class="dress-sizes">Sizes: <?php echo htmlspecialchars($dress['size_range']); ?></span>
                                <?php endif; ?>
                            </div>
                            
                            <a href="<?php echo SITE_URL; ?>/pages/booking.php" class="btn btn-secondary btn-small">Book Appointment to Try On</a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<section class="cta-section">
    <div class="container">
        <h2>Found Your Dream Dress?</h2>
        <p>Book a personalized appointment to try on this beautiful <?php echo htmlspecialchars($brand['name']); ?> collection</p>
        <div class="cta-details">
            <span class="cta-price">R550.00</span>
            <span class="cta-duration">1 Hour 20 Minutes</span>
        </div>
        <a href="<?php echo SITE_URL; ?>/pages/booking.php" class="btn btn-primary btn-large">Book Your Appointment</a>
    </div>
</section>

<?php include '../includes/footer.php'; ?>
