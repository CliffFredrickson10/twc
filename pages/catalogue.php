<?php
require_once '../config/database.php';
$pageTitle = 'Wedding Dress Catalogue';

// Fetch all active brands
$conn = getDBConnection();
$brandsResult = $conn->query("SELECT * FROM brands WHERE is_active = 1 ORDER BY display_order, name");
$brands = [];
while ($row = $brandsResult->fetch_assoc()) {
    $brands[] = $row;
}
$conn->close();

$imagesBaseDir = realpath(__DIR__ . '/../assets/images');
$imagesBaseUrl = SITE_URL . '/assets/images';

$selectedBrandId = isset($_GET['brand_id']) ? (int)$_GET['brand_id'] : 0;

function getSubDirectories(string $path): array {
    if (!is_dir($path)) {
        return [];
    }

    $items = scandir($path);
    if ($items === false) {
        return [];
    }

    $dirs = [];
    foreach ($items as $item) {
        if ($item === '.' || $item === '..') {
            continue;
        }
        if (strpos($item, '.') === 0) {
            continue;
        }

        $fullPath = $path . DIRECTORY_SEPARATOR . $item;
        if (is_dir($fullPath)) {
            $dirs[] = $fullPath;
        }
    }

    usort($dirs, function ($a, $b) {
        return strnatcasecmp(basename($a), basename($b));
    });

    return $dirs;
}

function getImageFiles(string $path): array {
    if (!is_dir($path)) {
        return [];
    }

    $allowedExt = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
    $items = scandir($path);
    if ($items === false) {
        return [];
    }

    $files = [];
    foreach ($items as $item) {
        if ($item === '.' || $item === '..') {
            continue;
        }
        if (strpos($item, '.') === 0) {
            continue;
        }

        $fullPath = $path . DIRECTORY_SEPARATOR . $item;
        if (!is_file($fullPath)) {
            continue;
        }

        $ext = strtolower(pathinfo($item, PATHINFO_EXTENSION));
        if (in_array($ext, $allowedExt, true)) {
            $files[] = $fullPath;
        }
    }

    usort($files, function ($a, $b) {
        return strnatcasecmp(basename($a), basename($b));
    });

    return $files;
}

function encodePathForUrl(string $relativePath): string {
    $relativePath = str_replace('\\', '/', $relativePath);
    $parts = array_filter(explode('/', trim($relativePath, '/')), function ($part) {
        return $part !== '';
    });

    return implode('/', array_map('rawurlencode', $parts));
}

function absoluteImagePathToUrl(string $absPath, string $baseDir, string $baseUrl): string {
    $normalizedBase = rtrim(str_replace('\\', '/', $baseDir), '/');
    $normalizedAbs = str_replace('\\', '/', $absPath);
    $relative = ltrim(substr($normalizedAbs, strlen($normalizedBase)), '/');
    return rtrim($baseUrl, '/') . '/' . encodePathForUrl($relative);
}

function findBrandDirectory(string $baseDir, string $brandName): ?string {
    $exact = $baseDir . DIRECTORY_SEPARATOR . $brandName;
    if (is_dir($exact)) {
        return $exact;
    }

    foreach (getSubDirectories($baseDir) as $dir) {
        if (strcasecmp(basename($dir), $brandName) === 0) {
            return $dir;
        }
    }

    return null;
}

function displayFolderName(string $name): string {
    return trim(str_replace('_', ' ', $name));
}

/**
 * Build the full collections tree for a brand from its image folder.
 */
function buildBrandCollections(?string $brandDir, string $imagesBaseDir, string $imagesBaseUrl): array {
    if (!$brandDir) {
        return [];
    }

    $collections = [];
    $mainCollectionDresses = [];

    foreach (getSubDirectories($brandDir) as $levelOneDir) {
        $levelOneName = basename($levelOneDir);
        $levelOneImages = getImageFiles($levelOneDir);
        $levelTwoDirs = getSubDirectories($levelOneDir);

        if (!empty($levelOneImages)) {
            $mainCollectionDresses[] = [
                'name' => displayFolderName($levelOneName),
                'images' => array_map(function ($imgPath) use ($imagesBaseDir, $imagesBaseUrl) {
                    return absoluteImagePathToUrl($imgPath, $imagesBaseDir, $imagesBaseUrl);
                }, $levelOneImages),
            ];
            continue;
        }

        if (!empty($levelTwoDirs)) {
            $dresses = [];
            foreach ($levelTwoDirs as $dressDir) {
                $dressImages = getImageFiles($dressDir);
                if (empty($dressImages)) {
                    continue;
                }
                $dresses[] = [
                    'name' => displayFolderName(basename($dressDir)),
                    'images' => array_map(function ($imgPath) use ($imagesBaseDir, $imagesBaseUrl) {
                        return absoluteImagePathToUrl($imgPath, $imagesBaseDir, $imagesBaseUrl);
                    }, $dressImages),
                ];
            }
            if (!empty($dresses)) {
                $collections[] = [
                    'name' => displayFolderName($levelOneName),
                    'dresses' => $dresses,
                ];
            }
        }
    }

    if (!empty($mainCollectionDresses)) {
        array_unshift($collections, [
            'name' => 'Main Collection',
            'dresses' => $mainCollectionDresses,
        ]);
    }

    return $collections;
}

/**
 * Recursively find the first image in a directory tree (returns absolute path or null).
 */
function findFirstImage(string $path): ?string {
    $images = getImageFiles($path);
    if (!empty($images)) {
        return $images[0];
    }
    foreach (getSubDirectories($path) as $sub) {
        $found = findFirstImage($sub);
        if ($found !== null) {
            return $found;
        }
    }
    return null;
}

// Determine view mode
$selectedBrand = null;
if ($selectedBrandId > 0) {
    foreach ($brands as $b) {
        if ((int)$b['id'] === $selectedBrandId) {
            $selectedBrand = $b;
            break;
        }
    }
}

if ($selectedBrand) {
    // Brand detail view — full collections for one brand
    $brandDir = $imagesBaseDir ? findBrandDirectory($imagesBaseDir, $selectedBrand['name']) : null;
    $brandCollections = buildBrandCollections($brandDir, $imagesBaseDir, $imagesBaseUrl);
    $pageTitle = $selectedBrand['name'] . ' Collection';
} else {
    // Index view — one cover image per brand
    $brandCards = [];
    foreach ($brands as $brand) {
        $brandDir = $imagesBaseDir ? findBrandDirectory($imagesBaseDir, $brand['name']) : null;
        $coverImage = null;
        if ($brandDir) {
            $firstImg = findFirstImage($brandDir);
            if ($firstImg) {
                $coverImage = absoluteImagePathToUrl($firstImg, $imagesBaseDir, $imagesBaseUrl);
            }
        }
        $brandCards[] = [
            'brand' => $brand,
            'cover' => $coverImage,
        ];
    }
}

include '../includes/header.php';
?>

<section class="page-header">
    <div class="container">
        <?php if ($selectedBrand): ?>
            <h1><?php echo htmlspecialchars($selectedBrand['name']); ?></h1>
            <?php if (!empty($selectedBrand['country'])): ?>
                <p class="subtitle"><?php echo htmlspecialchars($selectedBrand['country']); ?></p>
            <?php endif; ?>
        <?php else: ?>
            <h1>Our Exquisite Collection</h1>
            <p class="subtitle">Timeless Elegance From World-Renowned Designers</p>
        <?php endif; ?>
    </div>
</section>

<section class="catalogue-content">
    <div class="container">

        <?php if ($selectedBrand): ?>
            <div class="catalogue-back">
                <a href="<?php echo SITE_URL; ?>/pages/catalogue.php" class="btn btn-secondary btn-sm">&larr; Back to All Brands</a>
            </div>

            <?php if (!empty($selectedBrand['description'])): ?>
                <p class="catalogue-brand-description"><?php echo htmlspecialchars($selectedBrand['description']); ?></p>
            <?php endif; ?>

            <?php if (empty($brandCollections)): ?>
                <p class="catalogue-empty-note">No collections found yet for this brand.</p>
            <?php else: ?>
                <?php foreach ($brandCollections as $collectionIndex => $collection): ?>
                    <?php
                        $isOpen = $collectionIndex === 0;
                        $contentId = 'collection-' . (int)$selectedBrand['id'] . '-' . (int)$collectionIndex;
                    ?>
                    <div class="catalogue-collection-block<?php echo $isOpen ? ' is-open' : ''; ?>">
                        <button type="button" class="catalogue-collection-toggle" aria-expanded="<?php echo $isOpen ? 'true' : 'false'; ?>" aria-controls="<?php echo $contentId; ?>">
                            <div class="catalogue-collection-header">
                                <h3><?php echo htmlspecialchars($collection['name']); ?></h3>
                                <span><?php echo count($collection['dresses']); ?> dresses</span>
                            </div>
                        </button>

                        <div id="<?php echo $contentId; ?>" class="catalogue-collection-content<?php echo $isOpen ? ' is-open' : ''; ?>">
                            <div class="dresses-grid catalogue-dresses-grid">
                            <?php foreach ($collection['dresses'] as $dress): ?>
                                <?php
                                    $dressGalleryUrl = SITE_URL . '/pages/dress-gallery.php?brand_id=' . (int)$selectedBrand['id']
                                        . '&collection=' . rawurlencode($collection['name'])
                                        . '&dress=' . rawurlencode($dress['name']);
                                ?>
                                <article class="dress-card catalogue-dress-card">
                                    <a href="<?php echo htmlspecialchars($dressGalleryUrl); ?>" class="dress-image-link">
                                        <div class="dress-image-placeholder">
                                            <img src="<?php echo htmlspecialchars($dress['images'][0]); ?>" alt="<?php echo htmlspecialchars($dress['name']); ?>" class="dress-image">
                                            <div class="dress-quick-info">
                                                <span class="dress-silhouette"><?php echo count($dress['images']); ?> images</span>
                                            </div>
                                        </div>
                                    </a>
                                    <div class="dress-details">
                                        <h4 class="dress-name"><?php echo htmlspecialchars($dress['name']); ?></h4>
                                        <a href="<?php echo htmlspecialchars($dressGalleryUrl); ?>" class="btn btn-primary btn-small">View All Images</a>
                                    </div>
                                </article>
                            <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>

        <?php else: ?>
            <div class="catalogue-intro">
                <p>Explore our curated collection of international bridal designers. Click on a brand to discover their full collection.</p>
            </div>

            <div class="brands-grid">
                <?php foreach ($brandCards as $card): ?>
                    <?php $brand = $card['brand']; ?>
                    <a class="brand-tile" href="<?php echo SITE_URL; ?>/pages/catalogue.php?brand_id=<?php echo (int)$brand['id']; ?>">
                        <div class="brand-tile-image">
                            <?php if ($card['cover']): ?>
                                <img src="<?php echo htmlspecialchars($card['cover']); ?>" alt="<?php echo htmlspecialchars($brand['name']); ?>" loading="lazy">
                            <?php else: ?>
                                <div class="brand-tile-placeholder">No image yet</div>
                            <?php endif; ?>
                            <div class="brand-tile-overlay">
                                <span class="brand-tile-cta">View Collection &rarr;</span>
                            </div>
                        </div>
                        <div class="brand-tile-body">
                            <h2 class="brand-tile-name"><?php echo htmlspecialchars($brand['name']); ?></h2>
                            <?php if (!empty($brand['country'])): ?>
                                <p class="brand-tile-country"><?php echo htmlspecialchars($brand['country']); ?></p>
                            <?php endif; ?>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <div class="appointment-cta">
            <div class="cta-box">
                <h3>Ready to Try On Your Favorites?</h3>
                <p>Book a personalized 1.5-hour appointment to experience our collection firsthand. Our expert consultants will help you find the perfect dress for your special day.</p>
                <div class="cta-details">
                    <span class="detail-item"><strong>R550.00</strong> per appointment</span>
                    <span class="detail-item"><strong>1 hour 20 minutes</strong> of dedicated time</span>
                    <span class="detail-item">Available in <strong>Pretoria &amp; Cape Town</strong></span>
                </div>
                <a href="<?php echo SITE_URL; ?>/pages/booking.php" class="btn btn-primary btn-large">Book Your Appointment</a>
            </div>
        </div>
    </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.catalogue-collection-toggle').forEach(function (toggleBtn) {
        toggleBtn.addEventListener('click', function () {
            const parent = toggleBtn.closest('.catalogue-collection-block');
            if (!parent) {
                return;
            }
            const content = parent.querySelector('.catalogue-collection-content');
            if (!content) {
                return;
            }
            const isOpen = parent.classList.contains('is-open');
            parent.classList.toggle('is-open', !isOpen);
            content.classList.toggle('is-open', !isOpen);
            toggleBtn.setAttribute('aria-expanded', isOpen ? 'false' : 'true');
        });
    });
});
</script>

<?php include '../includes/footer.php'; ?>
