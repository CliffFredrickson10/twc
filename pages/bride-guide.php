<?php
require_once '../config/database.php';
require_once __DIR__ . '/bride-guides-data.php';

$requestedSlug = isset($_GET['slug']) ? trim((string)$_GET['slug']) : '';
$currentGuide = ($requestedSlug !== '' && isset($brideGuides[$requestedSlug])) ? $brideGuides[$requestedSlug] : null;

if ($currentGuide) {
    $pageTitle = $currentGuide['title'] . ' | Bride Guides';
    $metaDescription = $currentGuide['excerpt'];
} else {
    $pageTitle = 'Bride Guides';
    $metaDescription = 'Bridal advice, planning tips and inspiration from The Wedding Collective.';
}

include '../includes/header.php';
?>

<?php if ($currentGuide): ?>
    <article class="blog-single">
        <div class="container">
            <a class="blog-back-link" href="<?php echo SITE_URL; ?>/pages/bride-guide.php">&larr; Back to Bride Guides</a>
            <h1><?php echo htmlspecialchars($currentGuide['title']); ?></h1>
            <div class="blog-single-image">
                <img src="<?php echo SITE_URL; ?>/assets/images/bride-guides/<?php echo htmlspecialchars($currentGuide['image']); ?>" alt="<?php echo htmlspecialchars($currentGuide['title']); ?>">
            </div>
            <div class="blog-single-content legal-content">
                <?php echo $currentGuide['content']; ?>
                <p style="margin-top: 2.5rem; text-align: center;">
                    <a href="<?php echo SITE_URL; ?>/pages/booking.php" class="btn btn-primary">Book a Fitting</a>
                </p>
            </div>
        </div>
    </article>
<?php else: ?>
    <section class="page-header">
        <div class="container">
            <h1>Bride Guides</h1>
            <p class="subtitle">Bridal advice, planning tips &amp; inspiration</p>
        </div>
    </section>

    <section class="blog-list-section">
        <div class="container">
            <div class="blog-grid">
                <?php foreach ($brideGuides as $slug => $guide): ?>
                    <a class="blog-card" href="<?php echo SITE_URL; ?>/pages/bride-guide.php?slug=<?php echo urlencode($slug); ?>">
                        <div class="blog-card-image">
                            <img src="<?php echo SITE_URL; ?>/assets/images/bride-guides/<?php echo htmlspecialchars($guide['image']); ?>" alt="<?php echo htmlspecialchars($guide['title']); ?>" loading="lazy">
                        </div>
                        <div class="blog-card-body">
                            <h2 class="blog-card-title"><?php echo htmlspecialchars($guide['title']); ?></h2>
                            <p class="blog-card-excerpt"><?php echo htmlspecialchars($guide['excerpt']); ?></p>
                            <span class="blog-card-link">Read more &rarr;</span>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
<?php endif; ?>

<?php include '../includes/footer.php'; ?>
