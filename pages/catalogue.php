<?php
require_once '../config/database.php';
$pageTitle = 'Wedding Dress Catalogue';

// Fetch all active brands
$conn = getDBConnection();
$brandsResult = $conn->query("SELECT * FROM brands WHERE is_active = 1 ORDER BY display_order, name");
$brands = [];
while ($row = $brandsResult->fetch_assoc()) {
    $brands[] = $row;
}
$conn->close();

include '../includes/header.php';
?>

<section class="page-header">
    <div class="container">
        <h1>Our Exquisite Collection</h1>
        <p class="subtitle">Timeless Elegance From World-Renowned Designers</p>
    </div>
</section>

<section class="catalogue-content">
    <div class="container">
        <div class="catalogue-intro">
            <p>Discover our carefully curated collection of wedding dresses from world-renowned designers. Browse by brand to find your perfect dress, featuring exclusive designs and exceptional craftsmanship from the finest bridal houses around the globe.</p>
        </div>

        <div class="brands-showcase">
            <h2 class="section-title">Browse by Designer</h2>
            <div class="brands-grid">
                <?php foreach ($brands as $brand): ?>
                    <a href="<?php echo SITE_URL; ?>/pages/brand-dresses.php?brand_id=<?php echo $brand['id']; ?>" class="brand-card">
                        <div class="brand-header">
                            <h3><?php echo htmlspecialchars($brand['name']); ?></h3>
                            <?php if ($brand['country']): ?>
                                <span class="brand-country"><?php echo htmlspecialchars($brand['country']); ?></span>
                            <?php endif; ?>
                        </div>
                        <p class="brand-description"><?php echo htmlspecialchars($brand['description']); ?></p>
                        <span class="view-collection">View Collection →</span>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="silhouettes-section">
            <h2 class="section-title">Popular Silhouettes</h2>
            <div class="silhouettes-grid">
                <div class="silhouette-item">
                    <h4>Ball Gown</h4>
                    <p>The quintessential princess silhouette with a fitted bodice and full, dramatic skirt.</p>
                </div>
                <div class="silhouette-item">
                    <h4>A-Line</h4>
                    <p>Universally flattering, fitted at the hips and gradually flaring to the hem.</p>
                </div>
                <div class="silhouette-item">
                    <h4>Mermaid</h4>
                    <p>Form-fitting through the bodice and hips, flaring out at or below the knee.</p>
                </div>
                <div class="silhouette-item">
                    <h4>Sheath</h4>
                    <p>Sleek and straight, following the natural lines of the body from top to bottom.</p>
                </div>
                <div class="silhouette-item">
                    <h4>Fit-and-Flare</h4>
                    <p>Fitted through the bodice and hips, flaring gently from mid-thigh.</p>
                </div>
                <div class="silhouette-item">
                    <h4>Column</h4>
                    <p>Sleek, modern silhouette that flows straight down from neckline to hem.</p>
                </div>
            </div>
        </div>

        <div class="designers-section">
            <h2 class="section-title">Featured Designers</h2>
            <p class="designers-intro">We proudly carry collections from both international and South African designers, ensuring a diverse range of styles to suit every bride's vision.</p>
            <div class="designers-list">
                <div class="designer-badge">Internationally Renowned Designers</div>
                <div class="designer-badge">Award-Winning Local Talent</div>
                <div class="designer-badge">Exclusive Custom Designs</div>
                <div class="designer-badge">Sustainable Collections</div>
            </div>
        </div>

        <div class="appointment-cta">
            <div class="cta-box">
                <h3>Ready to Try On Your Favorites?</h3>
                <p>Book a personalized 1.5-hour appointment to experience our collection firsthand. Our expert consultants will help you find the perfect dress for your special day.</p>
                <div class="cta-details">
                    <span class="detail-item"><strong>R550.00</strong> per appointment</span>
                    <span class="detail-item"><strong>1 hour 20 minutes</strong> of dedicated time</span>
                    <span class="detail-item">Available in <strong>Pretoria & Cape Town</strong></span>
                </div>
                <a href="<?php echo SITE_URL; ?>/pages/booking.php" class="btn btn-primary btn-large">Book Your Appointment</a>
            </div>
        </div>
    </div>
</section>

<?php include '../includes/footer.php'; ?>
