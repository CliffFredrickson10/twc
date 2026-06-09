<?php
require_once 'config/database.php';
$pageTitle = 'Home';

// Get active testimonials
$db = getDBConnection();
$testimonialsResult = $db->query('SELECT * FROM testimonials WHERE is_active = 1 ORDER BY created_at DESC LIMIT 6');
$testimonials = [];
while ($row = $testimonialsResult->fetch_assoc()) {
    $testimonials[] = $row;
}
$db->close();

include 'includes/header.php';
?>

<section class="hero">
    <div class="hero-content">
        <h1>Designer Wedding Dresses in Pretoria &amp; Cape Town, curated for modern brides.</h1>
        <a href="<?php echo SITE_URL; ?>/pages/booking.php" class="btn btn-primary">Book Your Fitting</a>
        <p class="tagline">Limited appointments available each week</p>
    </div>
</section>

<section class="intro-section">
    <div class="container">
        <div class="intro-content">
            <h2>Not your average bridal boutique</h2>
            <p>The Wedding Collective is a fashion-forward bridal destination redefining luxury for modern, style-savvy brides. We curate bold, globally inspired collections and deliver an empowering experience that celebrates individuality, confidence, and fun. More than a boutique, we're a collective of creatives who believe that every bride deserves to break the rules, own her moment, and look unforgettable doing it.</p>
        </div>
    </div>
</section>

<section class="designer-section">
    <div class="container">
        <div class="designer-content">
            <h2>Our Designers</h2>
            <p>Our collections are carefully selected from leading international bridal designers, chosen for their craftsmanship, fit, and modern aesthetic.</p>
            <p>Available exclusively at The Wedding Collective in South Africa.</p>
            <div class="brands-home-grid">
                <?php
                $db2 = getDBConnection();
                $brandsResult = $db2->query('SELECT id, name FROM brands ORDER BY name');
                while ($brand = $brandsResult->fetch_assoc()):
                ?>
                <a href="<?php echo SITE_URL; ?>/pages/brand-dresses.php?brand_id=<?php echo $brand['id']; ?>" class="brand-home-card">
                    <span><?php echo htmlspecialchars($brand['name']); ?></span>
                </a>
                <?php endwhile; $db2->close(); ?>
            </div>
            <br/>
            <a href="<?php echo SITE_URL; ?>/pages/catalogue.php" class="btn btn-primary">Explore Our Dresses</a>
        </div>
    </div>
</section>

<section class="experience-section">
    <div class="container">
        <div class="experience-content">
            <h2>The TWC Experience</h2>
            <p>finding your wedding dress should feel easy, exciting and completely personal. Our fittings are designed to give you the space, guidance and honesty you need to make the right choice, without the overwhelm.
            </p>
            <ul class="experience-points" aria-label="TWC experience highlights">
                <li>Private fitting suites</li>
                <li>Personal stylist</li>
                <li>A curated selection of designer wedding dresses</li>
                <li>Exclusive designs you won’t see everywhere</li>
            </ul>
        </div>
    </div>
</section>


<!-- <section class="services-section">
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
</section> -->

<section class="locations-section">
    <div class="container">
        <h2 class="section-title">Visit us in Pretoria or Cape Town</h2>
        <div class="locations-grid">
            <a href="<?php echo SITE_URL; ?>/pages/booking.php">
            <div class="location-card">
                <h3>Pretoria</h3>
                <p>Menlopark</p>
            </div>
            </a>
             <a href="<?php echo SITE_URL; ?>/pages/booking.php">
            <div class="location-card">
                <h3>Cape Town</h3>
                <p>City Bowl</p>
            </div>
            </a>
        </div>
    </div>
    <br/>
    <br/>
    <div class="designer-content">
    <a href="<?php echo SITE_URL; ?>/pages/booking.php" class="btn btn-primary">Book Your Fitting</a>
    </div>
</section>

<section class="designer-section">
    <div class="container">
        <div class="designer-content articles-content">
            <h2>Bridal Advice & Inspiration</h2>
            <p>Expert guidance for every stage of your dress journey.</p>
            <div class="articles-grid-home">
                <a href="<?php echo SITE_URL; ?>/pages/bride-guide.php" class="article-card-home">
                    <span class="article-tag-home">Cost Guide</span>
                    <h3>How much do wedding dresses cost in South Africa?</h3>
                    <span class="article-cta-home">Read article</span>
                </a>
                <a href="<?php echo SITE_URL; ?>/pages/bride-guide.php" class="article-card-home">
                    <span class="article-tag-home">Fitting Prep</span>
                    <h3>What to expect at your bridal fitting</h3>
                    <span class="article-cta-home">Read article</span>
                </a>
                <a href="<?php echo SITE_URL; ?>/pages/bride-guide.php" class="article-card-home">
                    <span class="article-tag-home">Style Guide</span>
                    <h3>Choosing the right wedding dress silhouette</h3>
                    <span class="article-cta-home">Read article</span>
                </a>
            </div>
        </div>
    </div>
</section>

<!-- <section class="testimonials-section">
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
</section> -->

<section class="intro-section home-faq-section">
    <div class="container">
        <div class="faq-section">
            <h2 class="section-title">Frequently Asked Questions</h2>

            <div class="faq-item">
                <button class="faq-question" type="button" aria-expanded="true" aria-controls="home-faq-answer-1" id="home-faq-question-1">
                    <span>Q1. Do I have to make an appointment to try on your wedding dresses?</span>
                </button>
                <div class="faq-answer" id="home-faq-answer-1" role="region" aria-labelledby="home-faq-question-1">
                    <p>The Wedding Collective operates on a By Appointment basis only. By booking a consultation, we can focus on providing a personal and exceptional bridal experience. At this time, walk-ins are not permitted but feel free to give us a call if you are interested in a same-day consultation.</p>
                </div>
            </div>

            <div class="faq-item">
                <button class="faq-question" type="button" aria-expanded="false" aria-controls="home-faq-answer-2" id="home-faq-question-2">
                    <span>Q2. How far in advance should I order my wedding dress?</span>
                </button>
                <div class="faq-answer" id="home-faq-answer-2" role="region" aria-labelledby="home-faq-question-2" hidden>
                    <p>We recommend ordering your wedding dress 8 - 12 months before your wedding date to allow time for production and alterations.</p>
                </div>
            </div>

            <div class="faq-item">
                <button class="faq-question" type="button" aria-expanded="false" aria-controls="home-faq-answer-3" id="home-faq-question-3">
                    <span>Q3. What is the price range for your wedding dresses?</span>
                </button>
                <div class="faq-answer" id="home-faq-answer-3" role="region" aria-labelledby="home-faq-question-3" hidden>
                    <p>Our wedding dress prices start from R28,000 - R65,000 for new orders with most in the R35,000 - R45,000 price range.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="cta-section">
    <div class="container">
        <h2>Ready to find your dress?</h2>
        <p>Appointments fill up quickly, especially over weekends.</p>
        <a href="<?php echo SITE_URL; ?>/pages/booking.php" class="btn btn-primary btn-large">Book Your Bridal Fitting</a>
    </div>
</section>

<?php include 'includes/footer.php'; ?>
