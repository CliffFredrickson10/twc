<nav class="admin-nav">
    <ul>
        <li><a href="<?php echo SITE_URL; ?>/admin/index.php" class="<?php echo basename($_SERVER['PHP_SELF']) === 'index.php' ? 'active' : ''; ?>">📊 Dashboard</a></li>
        <li><a href="<?php echo SITE_URL; ?>/admin/bookings.php" class="<?php echo basename($_SERVER['PHP_SELF']) === 'bookings.php' ? 'active' : ''; ?>">📅 Bookings</a></li>
        <li><a href="<?php echo SITE_URL; ?>/admin/brands.php" class="<?php echo basename($_SERVER['PHP_SELF']) === 'brands.php' ? 'active' : ''; ?>">🏷️ Brands</a></li>
        <li><a href="<?php echo SITE_URL; ?>/admin/dresses.php" class="<?php echo basename($_SERVER['PHP_SELF']) === 'dresses.php' ? 'active' : ''; ?>">👗 Dresses</a></li>
        <li><a href="<?php echo SITE_URL; ?>/admin/testimonials.php" class="<?php echo basename($_SERVER['PHP_SELF']) === 'testimonials.php' ? 'active' : ''; ?>">💬 Testimonials</a></li>
        <li><a href="<?php echo SITE_URL; ?>/admin/social-posts.php" class="<?php echo basename($_SERVER['PHP_SELF']) === 'social-posts.php' ? 'active' : ''; ?>">📱 Social Posts</a></li>
        <li><a href="<?php echo SITE_URL; ?>/index.php" target="_blank">🌐 View Site</a></li>
    </ul>
</nav>
