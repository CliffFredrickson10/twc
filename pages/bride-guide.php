<?php
require_once '../config/database.php';
$pageTitle = 'Bride Guide';
include '../includes/header.php';
?>

<section class="page-header">
    <div class="container">
        <h1>Your Complete Bride Guide</h1>
        <p class="subtitle">Expert Tips for Finding Your Perfect Dress</p>
    </div>
</section>

<section class="guide-content">
    <div class="container">
        <div class="guide-intro">
            <p>Planning your wedding dress shopping can feel overwhelming, but it doesn't have to be. We've compiled our expert advice to help you navigate the journey with confidence and joy.</p>
        </div>

        <div class="guide-section">
            <h2>When to Start Shopping</h2>
            <div class="guide-card">
                <h3>Timeline Recommendations</h3>
                <ul>
                    <li><strong>9-12 months before:</strong> Ideal time to start shopping and allow for ordering and alterations</li>
                    <li><strong>6-9 months before:</strong> Good window for finding ready-to-wear options</li>
                    <li><strong>3-6 months before:</strong> Tighter timeline, focus on in-stock dresses</li>
                    <li><strong>Under 3 months:</strong> Consider off-the-rack or rush orders (additional fees may apply)</li>
                </ul>
            </div>
        </div>

        <div class="guide-section">
            <h2>Before Your Appointment</h2>
            <div class="guide-grid">
                <div class="tip-card">
                    <h3>Do Your Research</h3>
                    <p>Browse wedding magazines, Pinterest, and Instagram to identify styles you love. Save images to share with your consultant.</p>
                </div>
                <div class="tip-card">
                    <h3>Set a Realistic Budget</h3>
                    <p>Determine your dress budget including alterations, accessories, and undergarments. Be upfront about your budget with consultants.</p>
                </div>
                <div class="tip-card">
                    <h3>Consider Your Venue</h3>
                    <p>Your venue style should influence your dress choice. A beach wedding calls for different attire than a formal ballroom celebration.</p>
                </div>
                <div class="tip-card">
                    <h3>Bring Limited Guests</h3>
                    <p>We recommend bringing 1-3 trusted opinions. Too many voices can be overwhelming and confusing.</p>
                </div>
            </div>
        </div>

        <div class="guide-section">
            <h2>During Your Appointment</h2>
            <div class="guide-card">
                <h3>What to Expect</h3>
                <ul>
                    <li><strong>Duration:</strong> Your appointment is 1.5 hours of dedicated, personalized attention</li>
                    <li><strong>Try-Ons:</strong> Most brides try on 5-8 dresses during an appointment</li>
                    <li><strong>Expert Guidance:</strong> Your consultant will help you understand what works for your body type and preferences</li>
                    <li><strong>Open Mind:</strong> Be willing to try styles outside your comfort zone - you might be surprised!</li>
                    <li><strong>The Feeling:</strong> You'll know when it's "the one" - trust your instincts</li>
                </ul>
            </div>
        </div>

        <div class="guide-section">
            <h2>Understanding Body Types</h2>
            <div class="body-types-grid">
                <div class="body-type-card">
                    <h4>Pear Shape</h4>
                    <p><strong>Best Styles:</strong> A-line, ball gown, dresses with embellished bodices</p>
                    <p><strong>Tip:</strong> Draw attention upward with detailed necklines and sleeves</p>
                </div>
                <div class="body-type-card">
                    <h4>Apple Shape</h4>
                    <p><strong>Best Styles:</strong> Empire waist, A-line, V-necks</p>
                    <p><strong>Tip:</strong> Empire waists create definition and flow beautifully</p>
                </div>
                <div class="body-type-card">
                    <h4>Hourglass</h4>
                    <p><strong>Best Styles:</strong> Mermaid, fit-and-flare, sheath</p>
                    <p><strong>Tip:</strong> Showcase your curves with fitted silhouettes</p>
                </div>
                <div class="body-type-card">
                    <h4>Rectangle/Athletic</h4>
                    <p><strong>Best Styles:</strong> Ball gown, A-line with embellishments</p>
                    <p><strong>Tip:</strong> Add curves with ruching, belts, and volume</p>
                </div>
                <div class="body-type-card">
                    <h4>Petite</h4>
                    <p><strong>Best Styles:</strong> Sheath, empire, tea-length</p>
                    <p><strong>Tip:</strong> Avoid overwhelming details and heavy fabrics</p>
                </div>
                <div class="body-type-card">
                    <h4>Tall</h4>
                    <p><strong>Best Styles:</strong> Any! You can carry most silhouettes</p>
                    <p><strong>Tip:</strong> Consider horizontal details and layers for balance</p>
                </div>
            </div>
        </div>

        <div class="guide-section">
            <h2>Common Questions</h2>
            <div class="faq-section">
                <div class="faq-item">
                    <h4>How many appointments will I need?</h4>
                    <p>Many brides find their dress in 1-3 appointments. We recommend starting with one appointment to explore styles and narrow down your preferences.</p>
                </div>
                <div class="faq-item">
                    <h4>What should I wear to my appointment?</h4>
                    <p>Wear nude undergarments and bring shoes similar in height to what you'll wear on your wedding day. Keep makeup and hair natural so you can envision your full look.</p>
                </div>
                <div class="faq-item">
                    <h4>Can I take photos?</h4>
                    <p>Absolutely! We encourage photos to help you remember each dress. Just ask before photographing designer labels.</p>
                </div>
                <div class="faq-item">
                    <h4>What if I can't decide?</h4>
                    <p>That's completely normal! You can book additional appointments. We'll save your favorites and give you time to think.</p>
                </div>
                <div class="faq-item">
                    <h4>Do you offer alterations?</h4>
                    <p>While alterations are not included in the appointment fee, we can recommend trusted seamstresses who specialize in bridal wear.</p>
                </div>
            </div>
        </div>

        <div class="guide-section">
            <h2>Payment & Booking Information</h2>
            <div class="info-grid">
                <div class="info-card">
                    <h3>Appointment Fee</h3>
                    <p>R550 for 1 hour and 30 minutes of personalized service</p>
                </div>
                <div class="info-card">
                    <h3>Payment Methods</h3>
                    <p>PayFast or PayPal secure online payment</p>
                </div>
                <div class="info-card">
                    <h3>Locations Available</h3>
                    <p>Pretoria (2 studios) and Cape Town (1 studio)</p>
                </div>
            </div>
        </div>

        <div class="cta-box">
            <h3>Ready to Begin Your Journey?</h3>
            <p>Book your personalized appointment and let us help you find the dress of your dreams.</p>
            <a href="<?php echo SITE_URL; ?>/pages/booking.php" class="btn btn-primary btn-large">Book Your Appointment</a>
        </div>
    </div>
</section>

<?php include '../includes/footer.php'; ?>
