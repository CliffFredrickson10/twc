<header class="admin-header-bar">
    <div class="admin-header-content">
        <div class="admin-logo">
            <a href="<?php echo SITE_URL; ?>/admin/index.php">
                <img src="<?php echo SITE_URL; ?>/assets/images/logo.png" alt="Admin" class="admin-logo-image">
            </a>
        </div>
        <div class="admin-user">
            <span>👤 <?php echo htmlspecialchars($_SESSION['admin_username']); ?></span>
            <a href="<?php echo SITE_URL; ?>/admin/logout.php" class="btn btn-secondary btn-sm">Logout</a>
        </div>
    </div>
</header>
