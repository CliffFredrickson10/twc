<?php
require_once '../config/database.php';
$pageTitle = 'About Us';
include '../includes/header.php';
?>

<section class="page-header">
    <div class="container">
        <h1>About The Wedding Collective</h1>
        <p class="subtitle">Creating Bridal Magic Since 2010</p>
    </div>
</section>

<section class="about-content">
    <div class="container">
        <div class="about-intro">
            <h2>Our Story</h2>
            <p>The Wedding Collective was born from a passion for making every bride feel absolutely extraordinary on her special day. What started as a small boutique in Pretoria has blossomed into South Africa's premier bridal destination, with studios in both Pretoria and Cape Town.</p>
        </div>

        <div class="about-grid">
            <div class="about-section">
                <h3>Our Mission</h3>
                <p>We believe that finding your wedding dress should be an unforgettable experience filled with joy, excitement, and personal attention. Our mission is to provide every bride with:</p>
                <ul>
                    <li>Exceptional quality and craftsmanship</li>
                    <li>Personalized, one-on-one service</li>
                    <li>A curated collection of timeless and contemporary designs</li>
                    <li>Expert guidance from experienced bridal consultants</li>
                    <li>A memorable and stress-free experience</li>
                </ul>
            </div>

            <div class="about-section">
                <h3>Why Choose Us</h3>
                <p>The Wedding Collective stands apart through our commitment to excellence:</p>
                <ul>
                    <li><strong>Curated Collection:</strong> Handpicked designs from world-renowned and local designers</li>
                    <li><strong>Expert Consultants:</strong> Our team brings decades of combined bridal styling experience</li>
                    <li><strong>Private Appointments:</strong> Enjoy 1.5 hours of undivided attention in our elegant studios</li>
                    <li><strong>Two Locations:</strong> Conveniently located in Pretoria and Cape Town</li>
                    <li><strong>Flexible Payment:</strong> PayFast or PayPal secure online payment options</li>
                </ul>
            </div>
        </div>

        <div class="philosophy-section">
            <h2>Our Philosophy</h2>
            <p>Every bride is unique, and your dress should reflect your individual style and personality. We don't believe in one-size-fits-all approaches. Instead, we take the time to understand your vision, your style, and your story, ensuring that when you find "the one," it's truly meant for you.</p>
        </div>

        <div class="team-section">
            <h2>Our Studios</h2>
            <div class="studios-grid">
                <div class="studio-card">
                    <h3>Pretoria Studios</h3>
                    <p>Our Pretoria location features two beautifully appointed studios, each designed to provide an intimate and luxurious experience. Studio A offers elegant vintage charm with natural lighting, while Studio B showcases contemporary sophistication.</p>
                    <p class="studio-address">123 Wedding Avenue, Pretoria, 0001</p>
                </div>
                <div class="studio-card">
                    <h3>Cape Town Studio</h3>
                    <p>Our Cape Town studio is a breathtaking space featuring panoramic ocean views. This luxurious setting provides the perfect backdrop for your bridal journey, combining coastal elegance with world-class service.</p>
                    <p class="studio-address">456 Bride Street, Cape Town, 8001</p>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="cta-section">
    <div class="container">
        <h2>Begin Your Bridal Journey</h2>
        <p>Schedule your personalized appointment today</p>
        <a href="<?php echo SITE_URL; ?>/pages/booking.php" class="btn btn-primary btn-large">Book Appointment</a>
    </div>
</section>

<?php include '../includes/footer.php'; ?>
