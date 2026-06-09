<nav class="admin-nav">
    <?php $newContactCount = hasAdminPermission('view_dashboard') ? getNewContactMessageCount() : 0; ?>
    <ul>
        <?php if (hasAdminPermission('view_dashboard')): ?>
            <li><a href="<?php echo SITE_URL; ?>/admin/index.php" class="<?php echo basename($_SERVER['PHP_SELF']) === 'index.php' ? 'active' : ''; ?>">📊 Dashboard</a></li>
        <?php endif; ?>
        <?php if (hasAdminPermission('manage_bookings')): ?>
            <li><a href="<?php echo SITE_URL; ?>/admin/bookings.php" class="<?php echo basename($_SERVER['PHP_SELF']) === 'bookings.php' ? 'active' : ''; ?>">📅 Bookings</a></li>
        <?php endif; ?>
        <?php if (hasAdminPermission('manage_invoices')): ?>
            <li><a href="<?php echo SITE_URL; ?>/admin/invoices.php" class="<?php echo basename($_SERVER['PHP_SELF']) === 'invoices.php' ? 'active' : ''; ?>">🧾 Invoices</a></li>
        <?php endif; ?>
        <?php if (hasAdminPermission('view_dashboard')): ?>
            <li>
                <a href="<?php echo SITE_URL; ?>/admin/contact-messages.php" class="<?php echo basename($_SERVER['PHP_SELF']) === 'contact-messages.php' ? 'active' : ''; ?>">
                    ✉️ Inbox
                    <?php if ($newContactCount > 0): ?>
                        <span class="admin-nav-badge"><?php echo $newContactCount; ?></span>
                    <?php endif; ?>
                </a>
            </li>
        <?php endif; ?>
        <?php if (hasAdminPermission('manage_brands')): ?>
            <li><a href="<?php echo SITE_URL; ?>/admin/brands.php" class="<?php echo basename($_SERVER['PHP_SELF']) === 'brands.php' ? 'active' : ''; ?>">🏷️ Brands</a></li>
        <?php endif; ?>
        <?php if (hasAdminPermission('manage_dresses')): ?>
            <li><a href="<?php echo SITE_URL; ?>/admin/dresses.php" class="<?php echo basename($_SERVER['PHP_SELF']) === 'dresses.php' ? 'active' : ''; ?>">👗 Dresses</a></li>
        <?php endif; ?>
        <?php if (hasAdminPermission('manage_testimonials')): ?>
            <li><a href="<?php echo SITE_URL; ?>/admin/testimonials.php" class="<?php echo basename($_SERVER['PHP_SELF']) === 'testimonials.php' ? 'active' : ''; ?>">💬 Testimonials</a></li>
        <?php endif; ?>
        <?php if (hasAdminPermission('manage_social_posts')): ?>
            <li><a href="<?php echo SITE_URL; ?>/admin/social-posts.php" class="<?php echo basename($_SERVER['PHP_SELF']) === 'social-posts.php' ? 'active' : ''; ?>">📱 Social Posts</a></li>
        <?php endif; ?>
        <?php if (hasAdminPermission('manage_blog')): ?>
            <li><a href="<?php echo SITE_URL; ?>/admin/blog.php" class="<?php echo basename($_SERVER['PHP_SELF']) === 'blog.php' ? 'active' : ''; ?>">📝 Blog</a></li>
        <?php endif; ?>
        <?php if (hasAdminPermission('manage_permissions')): ?>
            <li><a href="<?php echo SITE_URL; ?>/admin/users.php" class="<?php echo basename($_SERVER['PHP_SELF']) === 'users.php' ? 'active' : ''; ?>">🔐 User Permissions</a></li>
        <?php endif; ?>
        <li><a href="<?php echo SITE_URL; ?>/index.php" target="_blank">🌐 View Site</a></li>
    </ul>
</nav>
