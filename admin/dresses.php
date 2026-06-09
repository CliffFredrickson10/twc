<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/../config/database.php';

requireAdminLogin();
requireAdminPermission('manage_dresses');

$db = getDBConnection();

function sanitizeFolderSegment(string $segment): string
{
    $segment = trim($segment);
    $segment = preg_replace('/[\\\\\/:*?"<>|]+/', ' ', $segment);
    $segment = preg_replace('/\s+/', ' ', $segment);
    return trim((string)$segment);
}

function uploadDressImages(array $files, string $targetDir, ?string &$error = null): array
{
    if (!isset($files['name']) || !is_array($files['name'])) {
        return [];
    }

    if (!is_dir($targetDir) && !mkdir($targetDir, 0777, true)) {
        $error = 'Failed to create dress image folder.';
        return [];
    }

    $allowedMimeTypes = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/gif' => 'gif',
        'image/webp' => 'webp',
        'image/heic' => 'heic',
        'image/heif' => 'heif'
    ];

    $uploadedPaths = [];
    $finfo = finfo_open(FILEINFO_MIME_TYPE);

    $count = count($files['name']);
    for ($i = 0; $i < $count; $i++) {
        $name = $files['name'][$i] ?? '';
        $tmpName = $files['tmp_name'][$i] ?? '';
        $errCode = (int)($files['error'][$i] ?? UPLOAD_ERR_NO_FILE);

        if ($errCode === UPLOAD_ERR_NO_FILE || $name === '' || $tmpName === '') {
            continue;
        }

        if ($errCode !== UPLOAD_ERR_OK) {
            $error = 'One of the selected images failed to upload.';
            continue;
        }

        $mimeType = $finfo ? finfo_file($finfo, $tmpName) : false;
        if (!$mimeType || !isset($allowedMimeTypes[$mimeType])) {
            $error = 'One or more files have invalid image types.';
            continue;
        }

        $ext = $allowedMimeTypes[$mimeType];
        $baseName = pathinfo($name, PATHINFO_FILENAME);
        $baseName = sanitizeFolderSegment($baseName);
        if ($baseName === '') {
            $baseName = 'dress-image';
        }

        $filename = $baseName . '-' . ($i + 1) . '.' . $ext;
        $fullPath = rtrim($targetDir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $filename;

        // Ensure unique filename if the same name already exists.
        $suffix = 2;
        while (file_exists($fullPath)) {
            $filename = $baseName . '-' . ($i + 1) . '-' . $suffix . '.' . $ext;
            $fullPath = rtrim($targetDir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $filename;
            $suffix++;
        }

        if (!move_uploaded_file($tmpName, $fullPath)) {
            $error = 'Failed to save one or more images. Please check folder permissions.';
            continue;
        }

        $uploadedPaths[] = $fullPath;
    }

    if ($finfo) {
        finfo_close($finfo);
    }

    return $uploadedPaths;
}

function absPathToWebPath(string $fullPath): string
{
    $projectRoot = realpath(__DIR__ . '/..');
    if ($projectRoot === false) {
        return '';
    }

    $normalizedRoot = rtrim(str_replace('\\\\', '/', $projectRoot), '/');
    $normalizedPath = str_replace('\\\\', '/', $fullPath);

    if (strpos($normalizedPath, $normalizedRoot) !== 0) {
        return '';
    }

    return '/' . ltrim(substr($normalizedPath, strlen($normalizedRoot)), '/');
}

function hasUploadedFiles(array $files): bool
{
    if (!isset($files['error'])) {
        return false;
    }

    $errors = $files['error'];
    if (!is_array($errors)) {
        return (int)$errors !== UPLOAD_ERR_NO_FILE;
    }

    foreach ($errors as $err) {
        if ((int)$err !== UPLOAD_ERR_NO_FILE) {
            return true;
        }
    }

    return false;
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'add_dress') {
            $collectionNameRaw = trim($_POST['collection_name'] ?? '');
            $collectionName = sanitizeFolderSegment($collectionNameRaw);
            $dressNameFolder = sanitizeFolderSegment($_POST['name'] ?? '');

            if ($collectionName === '') {
                $error = 'Collection name is required when adding a dress.';
            } elseif ($dressNameFolder === '') {
                $error = 'Dress name is required.';
            }

            $imageUrl = null;
            $uploadError = null;

            if (!isset($error)) {
                $brandStmt = $db->prepare("SELECT name FROM brands WHERE id = ?");
                $brandStmt->bind_param("i", $_POST['brand_id']);
                $brandStmt->execute();
                $brandRow = $brandStmt->get_result()->fetch_assoc();
                $brandStmt->close();

                if (!$brandRow) {
                    $error = 'Selected brand was not found.';
                } else {
                    $brandFolder = sanitizeFolderSegment($brandRow['name']);
                    $targetDir = __DIR__ . '/../assets/images/' . $brandFolder . '/' . $collectionName . '/' . $dressNameFolder;

                    $uploaded = uploadDressImages($_FILES['dress_images'] ?? [], $targetDir, $uploadError);
                    if (!empty($uploaded)) {
                        $imageUrl = absPathToWebPath($uploaded[0]);
                    }
                }
            }

            $is_available = isset($_POST['is_available']) ? 1 : 0;
            $featured = isset($_POST['featured']) ? 1 : 0;
            if (!isset($error)) {
                $stmt = $db->prepare("INSERT INTO dresses (brand_id, name, description, price_min, price_max, size_range, color, style, image_url, is_available, featured) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->bind_param("issddssssii", $_POST['brand_id'], $_POST['name'], $_POST['description'], 
                    $_POST['price_min'], $_POST['price_max'], $_POST['size_range'], $_POST['color'], $_POST['style'], $imageUrl, $is_available, $featured);
                $stmt->execute();
                $stmt->close();

                if ($uploadError) {
                    $success = "Dress added successfully, but some images could not be uploaded: " . $uploadError;
                } elseif ($imageUrl) {
                    $success = "Dress added successfully with images!";
                } else {
                    $success = "Dress added successfully. No images were uploaded.";
                }
            }
        } elseif ($_POST['action'] === 'update_dress') {
            $existingImageUrl = trim($_POST['existing_image_url'] ?? '');
            $imageUrl = $existingImageUrl !== '' ? $existingImageUrl : null;
            $uploadError = null;

            if (hasUploadedFiles($_FILES['additional_images'] ?? [])) {
                $targetDir = null;

                if (!empty($existingImageUrl)) {
                    $existingAbsPath = __DIR__ . '/..' . $existingImageUrl;
                    $existingDir = dirname($existingAbsPath);
                    if (is_dir($existingDir)) {
                        $targetDir = $existingDir;
                    }
                }

                if ($targetDir === null) {
                    $editCollectionNameRaw = trim($_POST['edit_collection_name'] ?? '');
                    $editCollectionName = sanitizeFolderSegment($editCollectionNameRaw);
                    $dressNameFolder = sanitizeFolderSegment($_POST['name'] ?? '');

                    if ($editCollectionName === '') {
                        $error = 'Collection name is required when adding images to a dress that has no existing image folder.';
                    } elseif ($dressNameFolder === '') {
                        $error = 'Dress name is required.';
                    } else {
                        $brandStmt = $db->prepare("SELECT name FROM brands WHERE id = ?");
                        $brandStmt->bind_param("i", $_POST['brand_id']);
                        $brandStmt->execute();
                        $brandRow = $brandStmt->get_result()->fetch_assoc();
                        $brandStmt->close();

                        if (!$brandRow) {
                            $error = 'Selected brand was not found.';
                        } else {
                            $brandFolder = sanitizeFolderSegment($brandRow['name']);
                            $targetDir = __DIR__ . '/../assets/images/' . $brandFolder . '/' . $editCollectionName . '/' . $dressNameFolder;
                        }
                    }
                }

                if (!isset($error) && $targetDir !== null) {
                    $uploaded = uploadDressImages($_FILES['additional_images'], $targetDir, $uploadError);
                    if (!empty($uploaded) && empty($imageUrl)) {
                        $imageUrl = absPathToWebPath($uploaded[0]);
                    }
                }
            }

            $is_available = isset($_POST['is_available']) ? 1 : 0;
            $featured = isset($_POST['featured']) ? 1 : 0;

            if (!isset($error)) {
                $stmt = $db->prepare("UPDATE dresses SET brand_id = ?, name = ?, description = ?, price_min = ?, price_max = ?, size_range = ?, color = ?, style = ?, image_url = ?, is_available = ?, featured = ? WHERE id = ?");
                $stmt->bind_param("issddssssiii", $_POST['brand_id'], $_POST['name'], $_POST['description'], 
                    $_POST['price_min'], $_POST['price_max'], $_POST['size_range'], $_POST['color'], $_POST['style'], $imageUrl, $is_available, $featured, $_POST['dress_id']);
                $stmt->execute();
                $stmt->close();

                if ($uploadError) {
                    $success = "Dress updated, but some additional images could not be uploaded: " . $uploadError;
                } else {
                    $success = "Dress updated successfully!";
                }
            }
        } elseif ($_POST['action'] === 'delete_dress') {
            $stmt = $db->prepare("DELETE FROM dresses WHERE id = ?");
            $stmt->bind_param("i", $_POST['dress_id']);
            $stmt->execute();
            $stmt->close();
            $success = "Dress deleted successfully!";
        }
    }
}

// Get filter parameters
$brand_filter = isset($_GET['brand']) ? intval($_GET['brand']) : 0;
$availability_filter = isset($_GET['availability']) ? $_GET['availability'] : '';

// Build query
$query = "SELECT d.*, b.name as brand_name 
          FROM dresses d 
          JOIN brands b ON d.brand_id = b.id 
          WHERE 1=1";

if ($brand_filter) {
    $query .= " AND d.brand_id = ?";
}

if ($availability_filter !== '') {
    $query .= " AND d.is_available = ?";
}

$query .= " ORDER BY b.name, d.name";

$stmt = $db->prepare($query);

if ($brand_filter && $availability_filter !== '') {
    $avail = intval($availability_filter);
    $stmt->bind_param("ii", $brand_filter, $avail);
} elseif ($brand_filter) {
    $stmt->bind_param("i", $brand_filter);
} elseif ($availability_filter !== '') {
    $avail = intval($availability_filter);
    $stmt->bind_param("i", $avail);
}

$stmt->execute();
$result = $stmt->get_result();
$dresses = [];
while ($row = $result->fetch_assoc()) {
    $dresses[] = $row;
}
$stmt->close();

// Get all brands for dropdowns
$brandsResult = $db->query("SELECT * FROM brands WHERE is_active = 1 ORDER BY display_order, name");
$brands = [];
while ($row = $brandsResult->fetch_assoc()) {
    $brands[] = $row;
}
$db->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Dresses - Admin</title>
    <link rel="stylesheet" href="<?php echo SITE_URL; ?>/assets/css/style.css">
    <link rel="stylesheet" href="<?php echo SITE_URL; ?>/assets/css/admin.css">
</head>
<body>
    <?php include 'includes/admin-header.php'; ?>
    
    <div class="admin-container">
        <aside class="admin-sidebar">
            <?php include 'includes/admin-nav.php'; ?>
        </aside>
        
        <main class="admin-main">
            <div class="admin-header">
                <h1>Manage Dresses</h1>
                <button class="btn btn-primary" onclick="showAddDressModal()">Add New Dress</button>
            </div>

            <?php if (isset($success)): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
            <?php endif; ?>

            <?php if (isset($error)): ?>
                <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <!-- Filters -->
            <div class="filters-bar">
                <form method="GET" class="filters-form">
                    <select name="brand" onchange="this.form.submit()">
                        <option value="">All Brands</option>
                        <?php foreach ($brands as $brand): ?>
                            <option value="<?php echo $brand['id']; ?>" <?php echo $brand_filter == $brand['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($brand['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    
                    <select name="availability" onchange="this.form.submit()">
                        <option value="">All Availability</option>
                        <option value="1" <?php echo $availability_filter === '1' ? 'selected' : ''; ?>>Available</option>
                        <option value="0" <?php echo $availability_filter === '0' ? 'selected' : ''; ?>>Not Available</option>
                    </select>
                    
                    <?php if ($brand_filter || $availability_filter !== ''): ?>
                        <a href="dresses.php" class="btn btn-secondary">Clear Filters</a>
                    <?php endif; ?>
                </form>
            </div>

            <!-- Dresses Table -->
            <div class="admin-table-container">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Image</th>
                            <th>Brand</th>
                            <th>Dress Name</th>
                            <th>Style</th>
                            <th>Color</th>
                            <th>Size Range</th>
                            <th>Price Range</th>
                            <th>Available</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($dresses)): ?>
                            <tr>
                                <td colspan="10" style="text-align: center;">No dresses found. Add your first dress!</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($dresses as $dress): ?>
                                <tr>
                                    <td><?php echo $dress['id']; ?></td>
                                    <td>
                                        <?php if ($dress['image_url']): ?>
                                            <img src="<?php echo SITE_URL . htmlspecialchars($dress['image_url']); ?>" 
                                                 alt="<?php echo htmlspecialchars($dress['name']); ?>" 
                                                 class="dress-thumbnail">
                                        <?php else: ?>
                                            <div class="no-image">👗</div>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo htmlspecialchars($dress['brand_name']); ?></td>
                                    <td><strong><?php echo htmlspecialchars($dress['name']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($dress['style']); ?></td>
                                    <td><?php echo htmlspecialchars($dress['color']); ?></td>
                                    <td><?php echo htmlspecialchars($dress['size_range']); ?></td>
                                    <td>
                                        <?php if ($dress['price_min'] == $dress['price_max']): ?>
                                            R<?php echo number_format($dress['price_min'], 0); ?>
                                        <?php else: ?>
                                            R<?php echo number_format($dress['price_min'], 0); ?> - R<?php echo number_format($dress['price_max'], 0); ?>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="badge <?php echo $dress['is_available'] ? 'badge-success' : 'badge-danger'; ?>">
                                            <?php echo $dress['is_available'] ? 'Yes' : 'No'; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php
                                            $dressJson = json_encode($dress, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                                            $dressJsonAttr = htmlspecialchars($dressJson, ENT_QUOTES, 'UTF-8');
                                        ?>
                                        <button class="btn btn-sm btn-secondary" onclick="editDress(JSON.parse(this.dataset.dress))" data-dress="<?php echo $dressJsonAttr; ?>">Edit</button>
                                        <button class="btn btn-sm btn-danger" onclick="deleteDress(<?php echo (int)$dress['id']; ?>, <?php echo htmlspecialchars(json_encode($dress['name']), ENT_QUOTES, 'UTF-8'); ?>)">Delete</button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>

    <!-- Add/Edit Dress Modal -->
    <div id="dressModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal()">&times;</span>
            <h2 id="modalTitle">Add New Dress</h2>
            <form method="POST" id="dressForm" enctype="multipart/form-data">
                <input type="hidden" name="action" id="formAction" value="add_dress">
                <input type="hidden" name="dress_id" id="dressId">
                <input type="hidden" name="existing_image_url" id="existing_image_url">
                
                <div class="form-group">
                    <label for="brand_id">Brand *</label>
                    <select name="brand_id" id="brand_id" required>
                        <option value="">Select Brand</option>
                        <?php foreach ($brands as $brand): ?>
                            <option value="<?php echo $brand['id']; ?>"><?php echo htmlspecialchars($brand['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="name">Dress Name *</label>
                    <input type="text" name="name" id="name" required>
                </div>

                <div id="addDressUploadFields">
                    <div class="form-group">
                        <label for="collection_name">Collection *</label>
                        <input type="text" name="collection_name" id="collection_name" placeholder="e.g., Moonlight Collection">
                    </div>

                    <div class="form-group">
                        <label for="dress_images">Dress Images *</label>
                        <input type="file" name="dress_images[]" id="dress_images" accept="image/*" multiple>
                        <small class="form-help">Images will be stored as: Brand / Collection / Dress Name / images</small>
                    </div>
                </div>

                <div id="editDressUploadFields" style="display: none;">
                    <div class="form-group">
                        <label for="additional_images">Upload Additional Images</label>
                        <input type="file" name="additional_images[]" id="additional_images" accept="image/*" multiple>
                        <small class="form-help">New images are added to this dress's existing folder.</small>
                    </div>

                    <div class="form-group">
                        <label for="edit_collection_name">Collection (only required if this dress has no image folder yet)</label>
                        <input type="text" name="edit_collection_name" id="edit_collection_name" placeholder="e.g., Moonlight Collection">
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="description">Description *</label>
                    <textarea name="description" id="description" rows="4" required></textarea>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="price_min">Min Price (ZAR) *</label>
                        <input type="number" name="price_min" id="price_min" step="0.01" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="price_max">Max Price (ZAR) *</label>
                        <input type="number" name="price_max" id="price_max" step="0.01" required>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="size_range">Size Range *</label>
                        <input type="text" name="size_range" id="size_range" placeholder="e.g., 4-16" required>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="color">Color *</label>
                        <input type="text" name="color" id="color" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="style">Style *</label>
                        <select name="style" id="style" required>
                            <option value="">Select Style</option>
                            <option value="Classic">Basque Waist</option>
                            <option value="Ball Gown">Ball Gown</option>
                            <option value="A-Line">A-Line</option>
                            <option value="Mermaid">Mermaid</option>
                            <option value="Trumpet">Trumpet</option>
                            <option value="Sheath">Sheath</option>
                            <option value="Short">Short</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-group">
                    <label>
                        <input type="checkbox" name="is_available" id="is_available" value="1" checked>
                        Available for Try-On
                    </label>
                </div>
                
                <div class="form-group">
                    <label>
                        <input type="checkbox" name="featured" id="featured" value="1">
                        Featured Dress (Show first)
                    </label>
                </div>
                
                <div class="form-actions">
                    <button type="button" class="btn btn-secondary" onclick="closeModal()">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Dress</button>
                </div>
            </form>
        </div>
    </div>

    <script src="<?php echo SITE_URL; ?>/assets/js/admin-dresses.js"></script>
    <?php include 'includes/admin-footer.php'; ?>
</body>
</html>
