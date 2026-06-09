<?php
require_once '../config/database.php';

function getImageFilesFromDirectory(string $dir): array
{
    if (!is_dir($dir)) {
        return [];
    }

    $allowedExt = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
    $items = scandir($dir);
    if ($items === false) {
        return [];
    }

    $images = [];
    foreach ($items as $item) {
        if ($item === '.' || $item === '..' || strpos($item, '.') === 0) {
            continue;
        }

        $path = $dir . DIRECTORY_SEPARATOR . $item;
        if (!is_file($path)) {
            continue;
        }

        $ext = strtolower(pathinfo($item, PATHINFO_EXTENSION));
        if (in_array($ext, $allowedExt, true)) {
            $images[] = $path;
        }
    }

    usort($images, function ($a, $b) {
        return strnatcasecmp(basename($a), basename($b));
    });

    return $images;
}

function absPathToSiteUrl(string $path): string
{
    $projectRoot = realpath(__DIR__ . '/..');
    if ($projectRoot === false) {
        return '';
    }

    $normalizedRoot = rtrim(str_replace('\\', '/', $projectRoot), '/');
    $normalizedPath = str_replace('\\', '/', $path);

    if (strpos($normalizedPath, $normalizedRoot) !== 0) {
        return '';
    }

    $relative = ltrim(substr($normalizedPath, strlen($normalizedRoot)), '/');
    $parts = array_filter(explode('/', $relative), function ($part) {
        return $part !== '';
    });

    return SITE_URL . '/' . implode('/', array_map('rawurlencode', $parts));
}

function findChildDirByName(string $parent, string $name): ?string
{
    if (!is_dir($parent)) {
        return null;
    }

    $items = scandir($parent);
    if ($items === false) {
        return null;
    }

    foreach ($items as $item) {
        if ($item === '.' || $item === '..' || strpos($item, '.') === 0) {
            continue;
        }

        $path = $parent . DIRECTORY_SEPARATOR . $item;
        if (is_dir($path) && strcasecmp($item, $name) === 0) {
            return $path;
        }
    }

    return null;
}

$dressId = isset($_GET['dress_id']) ? (int)$_GET['dress_id'] : 0;
$brandId = isset($_GET['brand_id']) ? (int)$_GET['brand_id'] : 0;
$collectionName = trim($_GET['collection'] ?? '');
$dressName = trim($_GET['dress'] ?? '');

$pageTitle = 'Dress Gallery';
$backUrl = SITE_URL . '/pages/catalogue.php';
$brandName = '';
$images = [];
$subtitle = '';

if ($dressId > 0) {
    $db = getDBConnection();
    $stmt = $db->prepare("SELECT d.id, d.name, d.image_url, d.brand_id, b.name AS brand_name FROM dresses d JOIN brands b ON d.brand_id = b.id WHERE d.id = ? LIMIT 1");
    $stmt->bind_param('i', $dressId);
    $stmt->execute();
    $dress = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    $db->close();

    if ($dress) {
        $dressName = $dress['name'];
        $brandName = $dress['brand_name'];
        $backUrl = SITE_URL . '/pages/brand-dresses.php?brand_id=' . (int)$dress['brand_id'];

        if (!empty($dress['image_url'])) {
            $imgAbs = realpath(__DIR__ . '/..' . $dress['image_url']);
            $imgDir = $imgAbs ? dirname($imgAbs) : '';
            $imgFiles = $imgDir ? getImageFilesFromDirectory($imgDir) : [];

            foreach ($imgFiles as $imgFile) {
                $url = absPathToSiteUrl($imgFile);
                if ($url !== '') {
                    $images[] = $url;
                }
            }

            if (empty($images)) {
                $images[] = SITE_URL . $dress['image_url'];
            }
        }
    }
} elseif ($brandId > 0 && $collectionName !== '' && $dressName !== '') {
    $db = getDBConnection();
    $stmt = $db->prepare("SELECT id, name FROM brands WHERE id = ? LIMIT 1");
    $stmt->bind_param('i', $brandId);
    $stmt->execute();
    $brand = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    $db->close();

    if ($brand) {
        $brandName = $brand['name'];
        $backUrl = SITE_URL . '/pages/catalogue.php';

        $imagesRoot = realpath(__DIR__ . '/../assets/images');
        if ($imagesRoot !== false) {
            $brandDir = findChildDirByName($imagesRoot, $brandName);
            $collectionDir = $brandDir ? findChildDirByName($brandDir, $collectionName) : null;
            $dressDir = $collectionDir ? findChildDirByName($collectionDir, $dressName) : null;

            // "Main Collection" in catalogue means dresses directly under the brand folder.
            if (!$dressDir && $brandDir && strcasecmp($collectionName, 'Main Collection') === 0) {
                $dressDir = findChildDirByName($brandDir, $dressName);
            }

            // Generic fallback: if collection lookup fails, try dress directly under brand.
            if (!$dressDir && $brandDir) {
                $dressDir = findChildDirByName($brandDir, $dressName);
            }

            if ($dressDir) {
                $imgFiles = getImageFilesFromDirectory($dressDir);
                foreach ($imgFiles as $imgFile) {
                    $url = absPathToSiteUrl($imgFile);
                    if ($url !== '') {
                        $images[] = $url;
                    }
                }
            }
        }
    }
}

if ($dressName !== '') {
    $pageTitle = $dressName . ' Gallery';
}

if ($brandName !== '' && $collectionName !== '') {
    $subtitle = strcasecmp($collectionName, 'Main Collection') === 0
        ? $brandName
        : $brandName . ' / ' . $collectionName;
} elseif ($brandName !== '') {
    $subtitle = $brandName;
}

include '../includes/header.php';
?>

<section class="page-header">
    <div class="container">
        <div class="brand-header-detail">
            <a href="<?php echo htmlspecialchars($backUrl); ?>" class="back-link">← Back</a>
            <h1><?php echo htmlspecialchars($dressName !== '' ? $dressName : 'Dress Gallery'); ?></h1>
            <?php if ($subtitle !== ''): ?>
                <p class="brand-description-full"><?php echo htmlspecialchars($subtitle); ?></p>
            <?php endif; ?>
        </div>
    </div>
</section>

<section class="dresses-collection">
    <div class="container">
        <?php if (empty($images)): ?>
            <div class="no-dresses">
                <h2>No Images Found</h2>
                <p>We could not find images for this dress yet.</p>
                <a href="<?php echo htmlspecialchars($backUrl); ?>" class="btn btn-primary">Go Back</a>
            </div>
        <?php else: ?>
            <div class="dress-gallery-grid-page">
                <?php foreach ($images as $index => $imageUrl): ?>
                    <figure class="dress-gallery-item-page">
                        <img src="<?php echo htmlspecialchars($imageUrl); ?>" alt="<?php echo htmlspecialchars($dressName); ?> image <?php echo $index + 1; ?>">
                    </figure>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php include '../includes/footer.php'; ?>
