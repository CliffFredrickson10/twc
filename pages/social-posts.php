<?php
require_once __DIR__ . '/../config/database.php';
$pageTitle = 'Social Posts | The Wedding Collective';

// Get active social posts
$db = getDBConnection();
$result = $db->query("SELECT * FROM social_posts WHERE is_active = 1 ORDER BY post_date DESC, created_at DESC");
$posts = [];
while ($row = $result->fetch_assoc()) {
    $posts[] = $row;
}
$db->close();

include __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <div class="container">
        <h1>Follow Our Journey</h1>
        <p class="subtitle">See the latest from our Instagram, celebrations, and happy brides</p>
    </div>
</div>

<section class="social-posts-section">
    <div class="container">
        <?php if (!empty($posts)): ?>
            <div class="social-posts-masonry">
                <?php foreach ($posts as $post): ?>
                    <div class="social-post-item">
                        <div class="social-post-image-wrapper">
                            <img src="<?php echo SITE_URL . '/' . htmlspecialchars($post['image_path']); ?>" 
                                 alt="<?php echo htmlspecialchars($post['title']); ?>"
                                 loading="lazy">
                            <div class="social-post-overlay">
                                <div class="social-overlay-content">
                                    <span class="social-platform-icon platform-<?php echo strtolower($post['platform']); ?>">
                                        <?php
                                        $icons = [
                                            'instagram' => '📷',
                                            'facebook' => '👥',
                                            'pinterest' => '📌',
                                            'tiktok' => '🎵',
                                            'other' => '📱'
                                        ];
                                        echo $icons[strtolower($post['platform'])] ?? '📱';
                                        ?>
                                    </span>
                                    <h3><?php echo htmlspecialchars($post['title']); ?></h3>
                                    <?php if ($post['description']): ?>
                                        <p><?php echo htmlspecialchars($post['description']); ?></p>
                                    <?php endif; ?>
                                    <?php if ($post['post_url']): ?>
                                        <a href="<?php echo htmlspecialchars($post['post_url']); ?>" 
                                           target="_blank" 
                                           rel="noopener noreferrer"
                                           class="btn btn-primary btn-small">
                                            View on <?php echo htmlspecialchars(ucfirst($post['platform'])); ?>
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        <?php if ($post['post_date']): ?>
                            <div class="social-post-date">
                                <?php echo date('F j, Y', strtotime($post['post_date'])); ?>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="no-posts-message">
                <h2>Coming Soon!</h2>
                <p>We're working on bringing you the latest updates from our social media. Check back soon!</p>
                <a href="<?php echo SITE_URL; ?>/pages/catalogue.php" class="btn btn-primary">Browse Our Collection</a>
            </div>
        <?php endif; ?>
    </div>
</section>

<section class="social-follow-cta">
    <div class="container">
        <h2>Follow Us on Social Media</h2>
        <p>Stay updated with the latest bridal trends, dress arrivals, and real bride stories</p>
        <div class="social-links">
            <a href="#" class="social-link instagram" target="_blank" rel="noopener">
                <span class="social-icon">📷</span>
                <span>Instagram</span>
            </a>
            <a href="#" class="social-link facebook" target="_blank" rel="noopener">
                <span class="social-icon">👥</span>
                <span>Facebook</span>
            </a>
            <a href="#" class="social-link pinterest" target="_blank" rel="noopener">
                <span class="social-icon">📌</span>
                <span>Pinterest</span>
            </a>
        </div>
    </div>
</section>

<?php include __DIR__ . '/../includes/footer.php'; ?>
