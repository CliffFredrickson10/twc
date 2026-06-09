<?php
require_once '../config/database.php';
$pageTitle = 'About Us';
$metaDescription = 'About The Wedding Collective — private bridal consultations, expert alterations and cleaning services at our Pretoria and Cape Town bridal studios.';
include '../includes/header.php';
?>

<section class="about-banner">
    <img src="<?php echo SITE_URL; ?>/assets/images/about/banner.jpg" alt="A bride in a white wedding dress sitting on stone steps outside a columned building">
    <div class="about-banner-overlay">
        <h1>Our Services</h1>
    </div>
</section>

<section class="our-vibe">
    <div class="container">
        <div class="our-vibe-header">
            <h2>Our Vibe</h2>
            <p class="our-vibe-subtitle">What sets The Wedding Collective apart</p>
        </div>
        <div class="our-vibe-grid">
            <div class="vibe-card">
                <h3>Luxury Bridal Experience</h3>
                <p>We offer an incredible personalized wedding dress fitting experience for all our brides at our upscale Pretoria &amp; Cape Town bridal boutiques. Our focus is on providing a stress free wedding dress shopping experience with expert advice from our Bridal Consultants. We strive to provide our brides with the luxury bridal experience they deserve.</p>
            </div>
            <div class="vibe-card">
                <h3>Exclusive International Designers</h3>
                <p>We are sticklers for quality and only stock bridal brands that align with our high expectations of what constitutes a quality wedding dress. Our wedding dresses are made from the highest quality fabrics and have incredible fits which makes them the go-to wedding dresses for brides that want to be comfortable yet glam on their big day.</p>
            </div>
            <div class="vibe-card">
                <h3>Unique Designs</h3>
                <p>Bringing something unique and different to South African brides is what we are all about. Our fashion forward wedding dresses are the perfect mix of modern yet timeless styles for the stylish &amp; romantic bride who isn&rsquo;t afraid to stand out. Each wedding dress that we bring to our boutique is selected with the TWC Bride in mind. Our brides always comment on how different our selection of wedding dresses are to all the other boutiques they visit. Think edgy, stylish, unique, and modern.</p>
            </div>
        </div>
    </div>
</section>

<section class="about-content">
    <div class="container">

        <div class="about-service">
            <div class="about-service-image">
                <img src="<?php echo SITE_URL; ?>/assets/images/about/pandora.jpg" alt="A bride in a white lace wedding dress standing in an elegant historic hall">
            </div>
            <div class="about-service-body">
                <h2>Private Bridal Consultations</h2>
                <p><strong>The first step to find your dress!</strong></p>
                <p>Bring a bridal squad (up to 3* adult guests), or come alone.</p>
                <p>During this 90 minute consultation, one of our dedicated bridal stylists will curate a personalized selection of gowns for you.</p>
                <p>Our wedding dress prices start from <strong>R28,000 &ndash; R65,000</strong> for new orders, with most in the <strong>R35,000 &ndash; R45,000</strong> price range.</p>
                <p>With studios in Cape Town and Pretoria, brides can experience personalized fittings that cater to their unique styles and needs at their closest branch.</p>
                <p><a href="<?php echo SITE_URL; ?>/pages/booking.php" class="btn btn-primary">Book a Fitting</a></p>
            </div>
        </div>

        <div class="about-service about-service-reverse">
            <div class="about-service-body">
                <h2>Wedding Dress Cleaning Services</h2>
                <p>We offer a professional wedding dress cleaning service to all our TWC Real Brides.</p>
                <p>Please <a href="<?php echo SITE_URL; ?>/pages/contact.php">contact us</a> for more information and pricing if you would like us to get your wedding dress back to its pre-wedding day glow.</p>
            </div>
        </div>

        <div class="about-service">
            <div class="about-service-body">
                <h2>Expert Alteration Services</h2>
                <p>We offer professional alteration services to all our TWC Real Brides at an additional cost.</p>
            </div>
        </div>

        <div class="about-locations">
            <h2>TWC Locations &mdash; Pretoria &amp; Cape Town</h2>
            <div class="studios-grid">
                <div class="studio-card">
                    <h3>Pretoria Bridal Studio</h3>
                    <p>Our chic Pretoria wedding dress boutique is situated in <strong>Menlo Park, Pretoria East</strong>. It is 3km from Menlyn Park Shopping Centre and the Atterbury Offramp on the N1, and 2km from Brooklyn Mall.</p>
                    <p>We are easily accessible for brides coming from Johannesburg, Limpopo, North West and Mpumalanga.</p>
                    <p class="studio-contact">Pretoria Branch &middot; +27 64 507 0257</p>
                </div>
                <div class="studio-card">
                    <h3>Cape Town Bridal Studio</h3>
                    <p>Our gorgeous Cape Town bridal studio is situated in the heart of the <strong>City Bowl</strong>, just 1.7km from the V&amp;A Waterfront.</p>
                    <p>We look forward to meeting all our new brides there!</p>
                    <p class="studio-contact">Cape Town Branch &middot; +27 81 400 4234</p>
                </div>
            </div>
        </div>

        <div class="about-closing">
            <h2>Book a Wedding Dress Fitting</h2>
            <p>At The Wedding Collective, we know that finding the perfect wedding dress is a Once in a Lifetime experience for every bride.</p>
            <p>Brides across South Africa have discovered that it is worth the trip to The Wedding Collective. From gorgeous bridal suites to our exceptional level of service, we know how to Wow!</p>
            <p>From the moment you arrive, we&rsquo;ll be by your side at every step, offering friendly, down-to-earth advice and professional guidance to ensure your appointment is both enjoyable and unforgettable. Our goal is to help you feel relaxed, confident, and completely supported as we work together to find the gown that perfectly reflects your style and personality.</p>
            <p>We invite you to book your wedding dress fitting at one of our chic bridal studios in Pretoria East and Cape Town.</p>
        </div>

    </div>
</section>

<section class="cta-section">
    <div class="container">
        <h2>Begin Your Bridal Journey</h2>
        <p>Schedule your personalized appointment today</p>
        <a href="<?php echo SITE_URL; ?>/pages/booking.php" class="btn btn-primary btn-large">Book a Fitting</a>
    </div>
</section>

<?php include '../includes/footer.php'; ?>
