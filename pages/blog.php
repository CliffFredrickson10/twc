<?php
require_once '../config/database.php';

$db = getDBConnection();

// Self-bootstrap so public page works even before migration is run
$db->query("CREATE TABLE IF NOT EXISTS blog_posts (
    id INT PRIMARY KEY AUTO_INCREMENT,
    title VARCHAR(255) NOT NULL,
    slug VARCHAR(255) NOT NULL UNIQUE,
    excerpt TEXT,
    content MEDIUMTEXT NOT NULL,
    featured_image VARCHAR(500) DEFAULT NULL,
    author VARCHAR(150) DEFAULT NULL,
    is_published TINYINT(1) NOT NULL DEFAULT 1,
    published_at DATETIME DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_published (is_published, published_at)
)");

$slug = isset($_GET['slug']) ? trim($_GET['slug']) : '';
$singlePost = null;

if ($slug !== '') {
    $stmt = $db->prepare("SELECT * FROM blog_posts WHERE slug = ? AND is_published = 1 LIMIT 1");
    $stmt->bind_param('s', $slug);
    $stmt->execute();
    $singlePost = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

$posts = [];
if (!$singlePost) {
    $result = $db->query("SELECT id, title, slug, excerpt, featured_image, author, published_at, created_at
        FROM blog_posts
        WHERE is_published = 1
        ORDER BY COALESCE(published_at, created_at) DESC");
    while ($row = $result->fetch_assoc()) {
        $posts[] = $row;
    }
}
$db->close();

if ($singlePost) {
    $pageTitle = $singlePost['title'];
    $metaDescription = !empty($singlePost['excerpt'])
        ? mb_substr(strip_tags($singlePost['excerpt']), 0, 160)
        : mb_substr(strip_tags($singlePost['content']), 0, 160);
} else {
    $pageTitle = 'Blog';
    $metaDescription = 'Bridal stories, advice and inspiration from The Wedding Collective.';
}
include '../includes/header.php';
?>

<section class="page-header">
    <div class="container">
        <?php if ($singlePost): ?>
            <h1><?php echo htmlspecialchars($singlePost['title']); ?></h1>
            <p class="subtitle">
                <?php if (!empty($singlePost['author'])): ?>
                    By <?php echo htmlspecialchars($singlePost['author']); ?> &middot;
                <?php endif; ?>
                <?php echo date('F j, Y', strtotime($singlePost['published_at'] ?? $singlePost['created_at'])); ?>
            </p>
        <?php else: ?>
            <h1>The Journal</h1>
            <p class="subtitle">Bridal stories, advice and inspiration</p>
        <?php endif; ?>
    </div>
</section>

<?php if ($singlePost): ?>
    <section class="blog-single">
        <div class="container legal-container">
            <p><a href="<?php echo SITE_URL; ?>/pages/blog.php" class="blog-back-link">&larr; Back to all posts</a></p>

            <?php if (!empty($singlePost['featured_image'])): ?>
                <div class="blog-single-image">
                    <img src="<?php echo SITE_URL . '/' . htmlspecialchars($singlePost['featured_image']); ?>" alt="<?php echo htmlspecialchars($singlePost['title']); ?>">
                </div>
            <?php endif; ?>

            <article class="blog-single-content">
                <?php echo $singlePost['content']; ?>
            </article>
        </div>
    </section>
<?php else: ?>
    <section class="blog-list-section">
        <div class="container">
            <?php if (empty($posts)): ?>
                <p class="blog-empty">No posts yet. Check back soon for bridal stories and inspiration.</p>
            <?php else: ?>
                <div class="blog-grid">
                    <?php foreach ($posts as $post): ?>
                        <a class="blog-card" href="<?php echo SITE_URL; ?>/pages/blog.php?slug=<?php echo urlencode($post['slug']); ?>">
                            <?php if (!empty($post['featured_image'])): ?>
                                <div class="blog-card-image">
                                    <img src="<?php echo SITE_URL . '/' . htmlspecialchars($post['featured_image']); ?>" alt="<?php echo htmlspecialchars($post['title']); ?>" loading="lazy">
                                </div>
                            <?php else: ?>
                                <div class="blog-card-image blog-card-image-placeholder" aria-hidden="true"></div>
                            <?php endif; ?>
                            <div class="blog-card-body">
                                <p class="blog-card-date">
                                    <?php echo date('F j, Y', strtotime($post['published_at'] ?? $post['created_at'])); ?>
                                    <?php if (!empty($post['author'])): ?>
                                        &middot; <?php echo htmlspecialchars($post['author']); ?>
                                    <?php endif; ?>
                                </p>
                                <h2 class="blog-card-title"><?php echo htmlspecialchars($post['title']); ?></h2>
                                <?php if (!empty($post['excerpt'])): ?>
                                    <p class="blog-card-excerpt"><?php echo htmlspecialchars($post['excerpt']); ?></p>
                                <?php endif; ?>
                                <span class="blog-card-link">Read more &rarr;</span>
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>
<?php endif; ?>

<?php include '../includes/footer.php'; ?>
