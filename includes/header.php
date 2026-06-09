<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($pageTitle) ? $pageTitle . ' - ' : ''; ?><?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="<?php echo SITE_URL; ?>/assets/css/style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@300;400;600;700&family=Montserrat:wght@300;400;500;600&display=swap" rel="stylesheet">
</head>
<body>
    <header class="main-header">
        <div class="container">
            <nav class="navbar">
                <div class="logo">
                    <a href="<?php echo SITE_URL; ?>/index.php">
                        <img src="<?php echo SITE_URL; ?>/assets/images/logo.png" alt="<?php echo SITE_NAME; ?>" class="logo-image">
                    </a>
                </div>
                <ul class="nav-menu">
                    <li><a href="<?php echo SITE_URL; ?>/index.php" class="<?php echo basename($_SERVER['PHP_SELF']) === 'index.php' ? 'active' : ''; ?>">Home</a></li>
                    <li><a href="<?php echo SITE_URL; ?>/pages/about.php" class="<?php echo basename($_SERVER['PHP_SELF']) === 'about.php' ? 'active' : ''; ?>">About Us</a></li>
                    <li><a href="<?php echo SITE_URL; ?>/pages/catalogue.php" class="<?php echo basename($_SERVER['PHP_SELF']) === 'catalogue.php' ? 'active' : ''; ?>">Catalogue</a></li>
                    <li><a href="<?php echo SITE_URL; ?>/pages/social-posts.php" class="<?php echo basename($_SERVER['PHP_SELF']) === 'social-posts.php' ? 'active' : ''; ?>">Social Posts</a></li>
                    <li><a href="<?php echo SITE_URL; ?>/pages/bride-guide.php" class="<?php echo basename($_SERVER['PHP_SELF']) === 'bride-guide.php' ? 'active' : ''; ?>">Bride Guide</a></li>
                    <li><a href="<?php echo SITE_URL; ?>/pages/booking.php" class="<?php echo basename($_SERVER['PHP_SELF']) === 'booking.php' ? 'active' : ''; ?>">Book Appointment</a></li>
                    <li><a href="<?php echo SITE_URL; ?>/pages/contact.php" class="<?php echo basename($_SERVER['PHP_SELF']) === 'contact.php' ? 'active' : ''; ?>">Contact</a></li>
                </ul>
                <div class="mobile-toggle">
                    <span></span>
                    <span></span>
                    <span></span>
                </div>
            </nav>
        </div>
    </header>
