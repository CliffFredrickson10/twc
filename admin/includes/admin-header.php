<header class="admin-header-bar">
    <?php $newContactCount = hasAdminPermission('view_dashboard') ? getNewContactMessageCount() : 0; ?>
    <div class="admin-header-content">
        <div class="admin-logo">
            <a href="<?php echo SITE_URL; ?>/admin/index.php">
                <img src="<?php echo SITE_URL; ?>/assets/images/logo.png" alt="Admin" class="admin-logo-image">
            </a>
        </div>
        <div class="admin-user">
            <?php if (hasAdminPermission('view_dashboard')): ?>
                <a href="<?php echo SITE_URL; ?>/admin/contact-messages.php" class="admin-notification-link <?php echo $newContactCount > 0 ? 'has-unread' : ''; ?>" aria-label="Open contact inbox">
                    <span aria-hidden="true">📥</span>
                    <span>Inbox</span>
                    <?php if ($newContactCount > 0): ?>
                        <span class="admin-notification-badge"><?php echo $newContactCount; ?></span>
                    <?php endif; ?>
                </a>
            <?php endif; ?>
            <span>👤 <?php echo htmlspecialchars($_SESSION['admin_username']); ?></span>
            <a href="<?php echo SITE_URL; ?>/admin/logout.php" class="btn btn-secondary btn-sm">Logout</a>
        </div>
    </div>
</header>
