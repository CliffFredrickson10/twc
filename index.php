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

<section class="hero hero-reference" aria-labelledby="hero-reference-title">
    <div class="hero-reference-video-wrap" aria-hidden="true">
        <video class="hero-reference-video" autoplay muted loop playsinline preload="metadata">
            <source src="<?php echo SITE_URL; ?>/assets/videos/Header.mp4" type="video/mp4">
        </video>
    </div>
    <div class="hero-reference-right-image-wrap" aria-hidden="true">
        <img src="<?php echo SITE_URL; ?>/assets/images/Katy Corso/Glen/Glen-2 by Katy Corso.jpg" alt="" class="hero-reference-right-image" loading="eager">
    </div>
    <div class="hero-reference-panel">
        <p id="hero-reference-title">We&rsquo;ve<br>got <span id="hero-switch-word" class="hero-reference-highlight" data-word-a="the" data-word-b="your">the</span><br>dress</p>
        <h1>A curated collection of exceptional wedding dresses in Pretoria and Cape Town for modern brides who want to feel confident, unforgettable, and entirely themselves.</h1>
        <a href="<?php echo SITE_URL; ?>/pages/booking.php" class="hero-reference-btn">Book your fitting</a>
    </div>
</section>

<section class="intro-section">
    <div class="container">
        <div class="intro-content">
            <h2>This isn't bridal as you know it</h2>
            <div>
                <p>finding your wedding dress should feel easy, exciting and completely personal. Our fittings are designed to give you the space, guidance and honesty you need to make the right choice, without the overwhelm.</p>
                <ul class="twc-experience-points" aria-label="The TWC experience highlights">
                    <li>Private fitting suites</li>
                    <li>Personal stylist</li>
                    <li>A curated selection of designer wedding dresses</li>
                    <li>Exclusive designs you won&rsquo;t see everywhere</li>
                </ul>
            </div>
        </div>
    </div>
</section>

<section class="s3-brands-section">
    <div class="s3-grid">
        <div class="s3-header-cell">
            <h2>The curated collection</h2>
            <p>We bring you a selection of the world's most sought-after bridal houses, reimagining modern weddings with a fresh, playful take on form and texture. Where timeless silhouettes meet bold, unexpected details.</p>
            <a href="<?php echo SITE_URL; ?>/pages/booking.php" class="s3-btn">Book your fitting</a>
        </div>
        <?php
        $brandImages = [
            'Anna Sposa'   => 'assets/images/Anna Sposa/KITTY/KITTY-1 by Anna Sposa.jpg',
            'Elly Bridal'  => 'assets/images/Elly Bridal/Alessandra/1.jpg',
            'Katy Corso'   => 'assets/images/Katy Corso/AVEL/Avel-Katy-Corso-Spring-2026-1.jpg',
            'Moonlight'    => 'assets/images/Moonlight/Moonlight Collection/J6852/J6852_A.jpg',
            'Olya Mak'     => 'assets/images/Olya Mak/Monaliza/BRIDAL-28.jpg',
        ];
        $db3 = getDBConnection();
        $brandsResult3 = $db3->query('SELECT id, name FROM brands ORDER BY name');
        while ($brand = $brandsResult3->fetch_assoc()):
            $imgPath = $brandImages[$brand['name']] ?? null;
        ?>
        <a href="<?php echo SITE_URL; ?>/pages/brand-dresses.php?brand_id=<?php echo $brand['id']; ?>" class="s3-brand-card">
            <?php if ($imgPath): ?>
            <div class="s3-brand-img-wrap">
                <img src="<?php echo SITE_URL . '/' . htmlspecialchars($imgPath); ?>" alt="<?php echo htmlspecialchars($brand['name']); ?>" loading="lazy">
            </div>
            <?php else: ?>
            <div class="s3-brand-img-wrap s3-brand-img-placeholder"></div>
            <?php endif; ?>
            <div class="s3-brand-label">
                <span><?php echo htmlspecialchars($brand['name']); ?></span>
                <span class="s3-brand-arrow">&#8594;</span>
            </div>
        </a>
        <?php endwhile; $db3->close(); ?>
    </div>
</section>

<section class="experience-section" aria-label="Not your average bridal boutique section">
    <div class="experience-marquee" aria-hidden="true">
        <div class="experience-marquee-track">
            <div class="experience-marquee-group">
                <span>Not your average bridal boutique.&nbsp;&nbsp;&nbsp;</span>
                <span>Not your average bridal boutique.&nbsp;&nbsp;&nbsp;</span>
                <span>Not your average bridal boutique.&nbsp;&nbsp;&nbsp;</span>
                <span>Not your average bridal boutique.&nbsp;&nbsp;&nbsp;</span>
            </div>
            <div class="experience-marquee-group">
                <span>Not your average bridal boutique.&nbsp;&nbsp;&nbsp;</span>
                <span>Not your average bridal boutique.&nbsp;&nbsp;&nbsp;</span>
                <span>Not your average bridal boutique.&nbsp;&nbsp;&nbsp;</span>
                <span>Not your average bridal boutique.&nbsp;&nbsp;&nbsp;</span>
            </div>
        </div>
    </div>
    <div class="container">
        <div class="experience-layout">
            <div class="experience-image-wrap">
                <video autoplay muted loop playsinline preload="metadata" aria-label="Bride in The Wedding Collective gown">
                    <source src="<?php echo SITE_URL; ?>/assets/videos/Not average.mp4" type="video/mp4">
                </video>
            </div>
            <div class="experience-content">
                <p>At The Wedding Collective, we redefine modern bridal with a fashion-forward, thoughtfully curated selection of exceptional wedding dresses. Globally inspired, fairly priced, and crafted with care. Designed for style-savvy brides who value individuality and confidence, each piece is made to be worn, celebrated, and remembered with meaning.
Book your bridal fitting</p>
                <a href="<?php echo SITE_URL; ?>/pages/booking.php" class="experience-btn">Book your fitting</a>
            </div>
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
        <div class="locations-layout">
            <div class="locations-copy">
                <h2>Your moment<br>starts here</h2>
                <p class="locations-description">Private, one-on-one consultations. No pressure. Just time to explore and find the wedding dress that feels right. By appointment only - weekends fill up fast.</p>

                <div class="location-item">
                    <div class="location-item-meta">
                        <h3>Pretoria</h3>
                        <p>Menlopark</p>
                    </div>
                    <a href="<?php echo SITE_URL; ?>/pages/booking.php" class="locations-btn">Book your fitting <span aria-hidden="true">&#8599;</span></a>
                </div>

                <div class="location-item">
                    <div class="location-item-meta">
                        <h3>Cape Town</h3>
                        <p>City Bowl</p>
                    </div>
                    <a href="<?php echo SITE_URL; ?>/pages/booking.php" class="locations-btn">Book your fitting <span aria-hidden="true">&#8599;</span></a>
                </div>
            </div>
            <div class="locations-visual" aria-hidden="true"></div>
        </div>
    </div>
</section>


<?php
$testimonialsWithImage = array_values(array_filter($testimonials, static function ($t) {
    return !empty($t['image_path']);
}));
$featuredTestimonials = count($testimonialsWithImage) >= 2
    ? array_slice($testimonialsWithImage, 0, 2)
    : array_slice($testimonials, 0, 2);
?>
<section class="collective-voices-section" aria-label="The collective voices testimonials">
    <div class="container">
        <h2>The collective voices</h2>
        <div class="collective-voices-carousel">
            <button type="button" class="voices-arrow voices-arrow-left" data-voices-dir="prev" aria-label="View previous testimonial">
                <span aria-hidden="true">&#8592;</span>
            </button>
            <button type="button" class="voices-arrow voices-arrow-right" data-voices-dir="next" aria-label="View next testimonial">
                <span aria-hidden="true">&#8594;</span>
            </button>

            <div class="collective-voices-grid">
            <?php foreach ($featuredTestimonials as $index => $testimonial): ?>
                <?php
                $brideLabel = !empty($testimonial['customer_location'] ?? '')
                    ? strtoupper($testimonial['customer_location']) . ' BRIDE'
                    : ($index === 0 ? 'PRETORIA BRIDE' : 'CAPE TOWN BRIDE');
                ?>
                <article class="voice-card">
                    <div class="voice-image-wrap">
                        <?php if (!empty($testimonial['image_path'])): ?>
                            <img src="<?php echo SITE_URL . '/' . htmlspecialchars($testimonial['image_path']); ?>" alt="<?php echo htmlspecialchars($testimonial['customer_name']); ?>" class="voice-image" loading="lazy">
                        <?php else: ?>
                            <img src="<?php echo SITE_URL; ?>/assets/images/testimonials/123.png" alt="<?php echo htmlspecialchars($testimonial['customer_name']); ?>" class="voice-image" loading="lazy">
                        <?php endif; ?>
                    </div>
                    <div class="voice-copy">
                        <p class="voice-quote-mark" aria-hidden="true">&#8221;</p>
                        <p class="voice-text"><?php echo nl2br(htmlspecialchars($testimonial['testimonial_text'])); ?></p>
                        <p class="voice-name"><?php echo htmlspecialchars($testimonial['customer_name']); ?></p>
                        <p class="voice-location"><?php echo htmlspecialchars($brideLabel); ?></p>
                    </div>
                </article>
            <?php endforeach; ?>
            </div>
        </div>
    </div>
</section>

<section class="designer-section">
    <div class="container">
        <div class="designer-content articles-content">
            <div class="articles-header-home">
                <h2>Bridal advice and inspiration</h2>
                <a href="<?php echo SITE_URL; ?>/pages/bride-guide.php" class="articles-guide-btn">View our bride guide</a>
            </div>
            <div class="articles-grid-home">
                <a href="<?php echo SITE_URL; ?>/pages/bride-guide.php" class="article-card-home">
                    <div class="article-meta-home">
                        <span class="article-tag-home">Cost guide</span>
                        <span class="article-arrow-home" aria-hidden="true">&#8599;</span>
                    </div>
                    <h3>How much do wedding dresses cost in South Africa?</h3>
                    <p>Transitioning from ceremony grace to dancefloor avant-garde with ease.</p>
                </a>
                <a href="<?php echo SITE_URL; ?>/pages/bride-guide.php" class="article-card-home">
                    <div class="article-meta-home">
                        <span class="article-tag-home">Fitting prep</span>
                        <span class="article-arrow-home" aria-hidden="true">&#8599;</span>
                    </div>
                    <h3>What to expect at your bridal fitting</h3>
                    <p>Transitioning from ceremony grace to dancefloor avant-garde with ease.</p>
                </a>
                <a href="<?php echo SITE_URL; ?>/pages/bride-guide.php" class="article-card-home">
                    <div class="article-meta-home">
                        <span class="article-tag-home">Style guide</span>
                        <span class="article-arrow-home" aria-hidden="true">&#8599;</span>
                    </div>
                    <h3>Choosing the right wedding dress silhouette</h3>
                    <p>Transitioning from ceremony grace to dancefloor avant-garde with ease.</p>
                </a>
            </div>
        </div>
    </div>
</section>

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

<?php include 'includes/footer.php'; ?>
