<!DOCTYPE html>
<html lang="en">
<head>
    <meta http-equiv="X-UA-Compatible" content="IE=edge,chrome=1">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <?php
    // --- SEO defaults (override these variables before including header.php) ---
    $siteName        = SITE_NAME; // The Wedding Collective
    $productionUrl   = 'https://theweddingcollective.co.za';
    $defaultDesc     = "We are The Wedding Collective, South Africa's modern bridal studio for the fashion forward bride. Shop premium international designer wedding dresses in Pretoria and Cape Town. Book your private bridal consultation with us directly on our website.";
    $defaultOgImage  = $productionUrl . '/assets/images/logo.png';

    $seoTitle       = isset($pageTitle) ? $pageTitle . ' - ' . $siteName : $siteName . ' - Bridal Boutique Cape Town &amp; Pretoria';
    $seoDescription = isset($metaDescription) ? $metaDescription : $defaultDesc;
    $seoOgImage     = isset($ogImage) ? $ogImage : $defaultOgImage;

    // Build canonical URL from the production domain + current URI path
    $requestUri     = strtok($_SERVER['REQUEST_URI'] ?? '/', '?');
    $canonicalUrl   = isset($canonicalUrl) ? $canonicalUrl : $productionUrl . $requestUri;
    ?>

    <title><?php echo $seoTitle; ?></title>

    <!-- Canonical -->
    <link rel="canonical" href="<?php echo htmlspecialchars($canonicalUrl); ?>"/>

    <!-- Primary meta -->
    <meta name="description" content="<?php echo htmlspecialchars($seoDescription); ?>"/>
    <meta name="author" content="<?php echo $siteName; ?>"/>
    <meta name="robots" content="index, follow"/>

    <!-- Open Graph -->
    <meta property="og:site_name" content="<?php echo $siteName; ?>"/>
    <meta property="og:title" content="<?php echo $seoTitle; ?>"/>
    <meta property="og:url" content="<?php echo htmlspecialchars($canonicalUrl); ?>"/>
    <meta property="og:type" content="website"/>
    <meta property="og:description" content="<?php echo htmlspecialchars($seoDescription); ?>"/>
    <meta property="og:image" content="<?php echo htmlspecialchars($seoOgImage); ?>"/>
    <meta property="og:locale" content="en_ZA"/>

    <!-- Schema.org microdata -->
    <meta itemprop="name" content="<?php echo $seoTitle; ?>"/>
    <meta itemprop="url" content="<?php echo htmlspecialchars($canonicalUrl); ?>"/>
    <meta itemprop="description" content="<?php echo htmlspecialchars($seoDescription); ?>"/>
    <meta itemprop="image" content="<?php echo htmlspecialchars($seoOgImage); ?>"/>

    <!-- Twitter Card -->
    <meta name="twitter:card" content="summary"/>
    <meta name="twitter:title" content="<?php echo $seoTitle; ?>"/>
    <meta name="twitter:description" content="<?php echo htmlspecialchars($seoDescription); ?>"/>
    <meta name="twitter:url" content="<?php echo htmlspecialchars($canonicalUrl); ?>"/>
    <meta name="twitter:image" content="<?php echo htmlspecialchars($seoOgImage); ?>"/>

    <!-- JSON-LD: WebSite -->
    <script type="application/ld+json">
    {
        "@context": "http://schema.org",
        "@type": "WebSite",
        "name": "<?php echo $siteName; ?>",
        "url": "<?php echo $productionUrl; ?>"
    }
    </script>

    <!-- JSON-LD: Organization -->
    <script type="application/ld+json">
    {
        "@context": "http://schema.org",
        "@type": "Organization",
        "legalName": "<?php echo $siteName; ?>",
        "email": "hello@theweddingcollective.co.za",
        "telephone": "+27645070257",
        "address": "16 7th Street, Pretoria, GP, 0081, South Africa",
        "sameAs": [
            "http://www.instagram.com/theweddingcollectivesa",
            "https://www.facebook.com/theweddingcollectivepta/",
            "https://za.pinterest.com/theweddingcoll/",
            "mailto:hello@theweddingcollective.co.za"
        ]
    }
    </script>

    <!-- JSON-LD: LocalBusiness (Pretoria) -->
    <script type="application/ld+json">
    {
        "@context": "http://schema.org",
        "@type": "LocalBusiness",
        "name": "<?php echo $siteName; ?> - Pretoria",
        "address": {
            "@type": "PostalAddress",
            "streetAddress": "16 7th Street",
            "addressLocality": "Pretoria",
            "addressRegion": "GP",
            "postalCode": "0081",
            "addressCountry": "ZA"
        },
        "telephone": "+27645070257",
        "email": "hello@theweddingcollective.co.za",
        "url": "<?php echo $productionUrl; ?>",
        "openingHours": ["Tu 08:00-16:00", "We 08:00-16:00", "Th 08:00-16:00", "Fr 08:00-16:00", "Sa 08:00-16:00"],
        "sameAs": [
            "http://www.instagram.com/theweddingcollectivesa",
            "https://www.facebook.com/theweddingcollectivepta/"
        ]
    }
    </script>

    <!-- JSON-LD: LocalBusiness (Cape Town) -->
    <script type="application/ld+json">
    {
        "@context": "http://schema.org",
        "@type": "LocalBusiness",
        "name": "<?php echo $siteName; ?> - Cape Town",
        "address": {
            "@type": "PostalAddress",
            "addressLocality": "Cape Town",
            "addressRegion": "WC",
            "addressCountry": "ZA"
        },
        "telephone": "+27814004234",
        "email": "hello@theweddingcollective.co.za",
        "url": "<?php echo $productionUrl; ?>",
        "openingHours": ["Tu 08:00-16:00", "We 08:00-16:00", "Th 08:00-16:00", "Fr 08:00-16:00", "Sa 08:00-16:00"]
    }
    </script>

    <link rel="stylesheet" href="<?php echo SITE_URL; ?>/assets/css/style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@300;400;600;700&family=Work+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="icon" type="image/png" href="<?php echo SITE_URL; ?>/assets/images/icon.png">
</head>
<body<?php echo isset($bodyClass) && $bodyClass ? ' class="' . htmlspecialchars($bodyClass) . '"' : ''; ?>>
    <header class="main-header">
        <div class="container">
            <nav class="navbar">
                <div class="logo">
                    <a href="<?php echo SITE_URL; ?>/index.php">
                        <img src="<?php echo SITE_URL; ?>/assets/images/logo.png" alt="<?php echo SITE_NAME; ?>" class="logo-image logo-image-default">
                        <img src="<?php echo SITE_URL; ?>/assets/images/transparent.png" alt="<?php echo SITE_NAME; ?>" class="logo-image logo-image-transparent">
                    </a>
                </div>
                <ul class="nav-menu">
                    <li><a href="<?php echo SITE_URL; ?>/pages/catalogue.php" class="<?php echo basename($_SERVER['PHP_SELF']) === 'catalogue.php' ? 'active' : ''; ?>">Catalogue</a></li>
                    <li><a href="<?php echo SITE_URL; ?>/pages/bride-guide.php" class="<?php echo basename($_SERVER['PHP_SELF']) === 'bride-guide.php' ? 'active' : ''; ?>">Bride Guide</a></li>
                    <li><a href="<?php echo SITE_URL; ?>/pages/blog.php" class="<?php echo basename($_SERVER['PHP_SELF']) === 'blog.php' ? 'active' : ''; ?>">Blog</a></li>
                    <li><a href="<?php echo SITE_URL; ?>/pages/about.php" class="<?php echo basename($_SERVER['PHP_SELF']) === 'about.php' ? 'active' : ''; ?>">About Us</a></li>
                </ul>
                <div class="header-cta-group">
                    <a href="<?php echo SITE_URL; ?>/pages/contact.php" class="s3-btn">CONTACT US</a>
                    <a href="<?php echo SITE_URL; ?>/pages/booking.php" class="header-book-btn">BOOK YOUR BRIDAL FITTING</a>
                </div>
                <div class="mobile-toggle">
                    <span></span>
                    <span></span>
                    <span></span>
                </div>
            </nav>
        </div>
    </header>
