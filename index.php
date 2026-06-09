<?php
require_once 'config/database.php';
$pageTitle = 'Home';

// Get active testimonials
$db = getDBConnection();
$testimonialsResult = $db->query("SELECT * FROM testimonials WHERE is_active = 1 ORDER BY created_at DESC LIMIT 6");
$testimonials = [];
while ($row = $testimonialsResult->fetch_assoc()) {
    $testimonials[] = $row;
}
$db->close();

include 'includes/header.php';
?>

<section class="hero">
    <div class="hero-content">
        <h1>The Wedding Collective</h1>
        <p class="tagline">Where Dreams Become Forever</p>
        <a href="<?php echo SITE_URL; ?>/pages/booking.php" class="btn btn-primary">Book Your Appointment</a>
    </div>
</section>

<section class="intro-section">
    <div class="container">
        <div class="intro-content">
            <h2>Welcome to Your Perfect Day</h2>
            <p>At The Wedding Collective, we believe every bride deserves to feel extraordinary. Our curated collection of exquisite wedding dresses and personalized service ensure that your journey to finding "the one" is as magical as your wedding day itself.</p>
        </div>
    </div>
</section>

<section class="services-section">
    <div class="container">
        <h2 class="section-title">Our Services</h2>
        <div class="services-grid">
            <div class="service-card">
                <div class="service-icon"><img src="<?php echo SITE_URL; ?>/assets/images/banner.png" alt="Bridal Boutique" width="300px" height="200px" /></div>
                <h3>Bridal Boutique</h3>
                <p>Explore our carefully curated collection of wedding dresses from renowned designers.</p>
                <a href="<?php echo SITE_URL; ?>/pages/catalogue.php" class="btn btn-secondary">View Catalogue</a>
            </div>
            <div class="service-card">
                   <div class="service-icon"><img src="<?php echo SITE_URL; ?>/assets/images/diamond.png" alt="Personal Styling" width="300px" height="200px" /></div>
                <h3>Personal Styling</h3>
                <p>1.5-hour personalized appointments with our expert bridal consultants.</p>
                <a href="<?php echo SITE_URL; ?>/pages/booking.php" class="btn btn-secondary">Book Now</a>
            </div>
            <div class="service-card">
                <div class="service-icon"><img src="<?php echo SITE_URL; ?>/assets/images/envelope.png" alt="Bride Guide" width="300px" height="200px" /></div>
                <h3>Bride Guide</h3>
                <p>Expert advice and tips to help you navigate your wedding dress journey.</p>
                <a href="<?php echo SITE_URL; ?>/pages/bride-guide.php" class="btn btn-secondary">Read Guide</a>
            </div>
        </div>
    </div>
</section>

<section class="locations-section">
    <div class="container">
        <h2 class="section-title">Our Locations</h2>
        <div class="locations-grid">
            <div class="location-card">
                <h3>Pretoria</h3>
                <p>16 7th Street, Menlopark<br>Pretoria, 0081</p>
                <p class="location-studios">2 Stunning Studios Available</p>
            </div>
            <div class="location-card">
                <h3>Cape Town</h3>
                <p>456 Bride Street<br>Cape Town, 8001</p>
                <p class="location-studios">Luxurious Oceanside Studio</p>
            </div>
        </div>
    </div>
</section>

<section class="testimonials-section">
    <div class="container">
        <h2 class="section-title">What Our Brides Say</h2>
        <div class="testimonials-grid">
            <?php foreach ($testimonials as $testimonial): ?>
                <div class="testimonial-card">
                    <div class="testimonial-image">
                        <?php if ($testimonial['image_path']): ?>
                            <img src="<?php echo SITE_URL . '/' . htmlspecialchars($testimonial['image_path']); ?>" alt="<?php echo htmlspecialchars($testimonial['customer_name']); ?>">
                        <?php else: ?>
                            <div class="testimonial-avatar">
                                <?php 
                                // Get initials from customer name
                                $nameParts = explode(' ', $testimonial['customer_name']);
                                $initials = '';
                                foreach ($nameParts as $part) {
                                    $initials .= strtoupper(substr($part, 0, 1));
                                }
                                echo htmlspecialchars($initials);
                                ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="testimonial-stars"><?php echo str_repeat('★', $testimonial['rating']); ?></div>
                    <p class="testimonial-text"><?php echo htmlspecialchars($testimonial['testimonial_text']); ?></p>
                    <div class="testimonial-author">
                        <strong><?php echo htmlspecialchars($testimonial['customer_name']); ?></strong>
                        <span>Married <?php echo date('F Y', strtotime($testimonial['wedding_date'])); ?></span>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="cta-section">
    <div class="container">
        <h2>Ready to Find Your Dream Dress?</h2>
        <p>Book your personalized styling appointment today</p>
        <div class="cta-details">
            <span class="cta-price">R550.00</span>
            <span class="cta-duration">1 Hour 20 Minutes</span>
        </div>
        <a href="<?php echo SITE_URL; ?>/pages/booking.php" class="btn btn-primary btn-large">Book Now</a>
    </div>
</section>

<?php include 'includes/footer.php'; ?>
