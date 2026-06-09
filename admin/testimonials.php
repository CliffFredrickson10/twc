<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/../config/database.php';

requireAdminLogin();
requireAdminPermission('manage_testimonials');

$db = getDBConnection();

function getUploadErrorMessage(int $errorCode): string
{
    $upload_errors = [
        UPLOAD_ERR_INI_SIZE => 'File exceeds upload_max_filesize in php.ini',
        UPLOAD_ERR_FORM_SIZE => 'File exceeds MAX_FILE_SIZE in HTML form',
        UPLOAD_ERR_PARTIAL => 'File was only partially uploaded',
        UPLOAD_ERR_NO_FILE => 'No file was uploaded',
        UPLOAD_ERR_NO_TMP_DIR => 'Missing temporary folder',
        UPLOAD_ERR_CANT_WRITE => 'Failed to write file to disk',
        UPLOAD_ERR_EXTENSION => 'A PHP extension stopped the file upload'
    ];

    return $upload_errors[$errorCode] ?? 'Unknown upload error';
}

function uploadTestimonialImage(array $file, string $uploadDir, string &$uploadError = null): ?string
{
    if (!isset($file['size']) || (int)$file['size'] <= 0) {
        return null;
    }

    if ((int)$file['error'] !== UPLOAD_ERR_OK) {
        $uploadError = getUploadErrorMessage((int)$file['error']);
        return null;
    }

    if (!is_dir($uploadDir) && !mkdir($uploadDir, 0777, true)) {
        $uploadError = 'Failed to create upload directory.';
        return null;
    }

    $allowedMimeTypes = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/gif' => 'gif',
        'image/webp' => 'webp',
        'image/heic' => 'heic',
        'image/heif' => 'heif'
    ];

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = $finfo ? finfo_file($finfo, $file['tmp_name']) : false;
    if ($finfo) {
        finfo_close($finfo);
    }

    if (!$mimeType || !isset($allowedMimeTypes[$mimeType])) {
        $uploadError = 'Invalid file type. Please upload a JPEG, PNG, GIF, WebP, or HEIC image.';
        return null;
    }

    $newFilename = 'testimonial_' . time() . '_' . uniqid('', true) . '.' . $allowedMimeTypes[$mimeType];
    $uploadPath = rtrim($uploadDir, '/') . '/' . $newFilename;

    if (!move_uploaded_file($file['tmp_name'], $uploadPath)) {
        $uploadError = 'Failed to move uploaded file. Check directory permissions.';
        return null;
    }

    return 'assets/images/testimonials/' . $newFilename;
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'add_testimonial') {
            // Handle image upload
            $image_path = null;
            $upload_error = null;
            
            if (isset($_FILES['image'])) {
                $image_path = uploadTestimonialImage($_FILES['image'], __DIR__ . '/../assets/images/testimonials/', $upload_error);
            }
            
            $stmt = $db->prepare("INSERT INTO testimonials (customer_name, wedding_date, rating, testimonial_text, image_path, is_active) VALUES (?, ?, ?, ?, ?, ?)");
            $is_active = isset($_POST['is_active']) ? 1 : 0;
            $stmt->bind_param("ssissi", $_POST['customer_name'], $_POST['wedding_date'], $_POST['rating'], $_POST['testimonial_text'], $image_path, $is_active);
            $stmt->execute();
            $stmt->close();
            
            if ($upload_error) {
                $error = "Testimonial added, but image upload failed: " . $upload_error;
            } else if ($image_path) {
                $success = "Testimonial added successfully with image!";
            } else {
                $success = "Testimonial added successfully!";
            }
            
        } elseif ($_POST['action'] === 'update_testimonial') {
            // Handle image upload
            $image_path = $_POST['existing_image'];
            $upload_error = null;
            
            if (isset($_FILES['image'])) {
                $new_image_path = uploadTestimonialImage($_FILES['image'], __DIR__ . '/../assets/images/testimonials/', $upload_error);
                if ($new_image_path) {
                    if ($image_path && file_exists(__DIR__ . '/../' . $image_path)) {
                        unlink(__DIR__ . '/../' . $image_path);
                    }
                    $image_path = $new_image_path;
                }
            }
            
            $stmt = $db->prepare("UPDATE testimonials SET customer_name = ?, wedding_date = ?, rating = ?, testimonial_text = ?, image_path = ?, is_active = ? WHERE id = ?");
            $is_active = isset($_POST['is_active']) ? 1 : 0;
            $stmt->bind_param("ssissii", $_POST['customer_name'], $_POST['wedding_date'], $_POST['rating'], $_POST['testimonial_text'], $image_path, $is_active, $_POST['testimonial_id']);
            $stmt->execute();
            $stmt->close();
            
            if ($upload_error) {
                $error = "Testimonial updated, but image upload failed: " . $upload_error;
            } else {
                $success = "Testimonial updated successfully!";
            }
            
        } elseif ($_POST['action'] === 'delete_testimonial') {
            // Get image path before deleting
            $stmt = $db->prepare("SELECT image_path FROM testimonials WHERE id = ?");
            $stmt->bind_param("i", $_POST['testimonial_id']);
            $stmt->execute();
            $result = $stmt->get_result();
            $testimonial = $result->fetch_assoc();
            $stmt->close();
            
            // Delete image file if exists
            if ($testimonial['image_path'] && file_exists(__DIR__ . '/../' . $testimonial['image_path'])) {
                unlink(__DIR__ . '/../' . $testimonial['image_path']);
            }
            
            // Delete testimonial
            $stmt = $db->prepare("DELETE FROM testimonials WHERE id = ?");
            $stmt->bind_param("i", $_POST['testimonial_id']);
            $stmt->execute();
            $stmt->close();
            $success = "Testimonial deleted successfully!";
        }
    }
}

// Get all testimonials
$result = $db->query("SELECT * FROM testimonials ORDER BY created_at DESC");
$testimonials = [];
while ($row = $result->fetch_assoc()) {
    $testimonials[] = $row;
}
$db->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Testimonials - Admin</title>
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
                <h1>Manage Testimonials</h1>
                <button class="btn btn-primary" onclick="openAddModal()">Add New Testimonial</button>
            </div>
            
            <?php if (isset($success)): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
            <?php endif; ?>

            <?php if (isset($error)): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            
            <div class="admin-content">
                <div class="table-container">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Customer Name</th>
                                <th>Wedding Date</th>
                                <th>Rating</th>
                                <th>Testimonial</th>
                                <th>Image</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($testimonials as $testimonial): ?>
                                <tr>
                                    <td><?php echo $testimonial['id']; ?></td>
                                    <td><?php echo htmlspecialchars($testimonial['customer_name']); ?></td>
                                    <td><?php echo date('M d, Y', strtotime($testimonial['wedding_date'])); ?></td>
                                    <td><?php echo str_repeat('★', $testimonial['rating']); ?></td>
                                    <td class="truncate" style="max-width: 300px;"><?php echo htmlspecialchars(substr($testimonial['testimonial_text'], 0, 100)) . '...'; ?></td>
                                    <td>
                                        <?php if ($testimonial['image_path']): ?>
                                            <img src="<?php echo SITE_URL . '/' . htmlspecialchars($testimonial['image_path']); ?>" alt="Testimonial" style="width: 50px; height: 50px; object-fit: cover; border-radius: 50%;">
                                        <?php else: ?>
                                            <span style="color: #999;">No image</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="status-badge <?php echo $testimonial['is_active'] ? 'status-active' : 'status-inactive'; ?>">
                                            <?php echo $testimonial['is_active'] ? 'Active' : 'Inactive'; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <button class="btn-edit" onclick='openEditModal(<?php echo json_encode($testimonial); ?>)'>Edit</button>
                                        <button class="btn-delete" onclick="deleteTestimonial(<?php echo $testimonial['id']; ?>)">Delete</button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>
    
    <!-- Add/Edit Modal -->
    <div id="testimonialModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal()">&times;</span>
            <h2 id="modalTitle">Add New Testimonial</h2>
            <form id="testimonialForm" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="action" id="formAction" value="add_testimonial">
                <input type="hidden" name="testimonial_id" id="testimonialId">
                <input type="hidden" name="existing_image" id="existingImage">
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="customer_name">Customer Name *</label>
                        <input type="text" name="customer_name" id="customer_name" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="wedding_date">Wedding Date *</label>
                        <input type="date" name="wedding_date" id="wedding_date" required>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="rating">Rating *</label>
                        <select name="rating" id="rating" required>
                            <option value="5">★★★★★ (5 stars)</option>
                            <option value="4">★★★★ (4 stars)</option>
                            <option value="3">★★★ (3 stars)</option>
                            <option value="2">★★ (2 stars)</option>
                            <option value="1">★ (1 star)</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="image">Customer Photo</label>
                        <input type="file" name="image" id="image" accept="image/jpeg,image/jpg,image/png,image/gif,image/webp">
                        <small class="form-help">Optional. JPEG, PNG, GIF, or WebP. Max 2MB.</small>
                        <div id="currentImage"></div>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="testimonial_text">Testimonial *</label>
                    <textarea name="testimonial_text" id="testimonial_text" rows="4" required></textarea>
                </div>
                
                <div class="form-group">
                    <label>
                        <input type="checkbox" name="is_active" id="is_active" checked>
                        Active (Show on website)
                    </label>
                </div>
                
                <div class="form-actions">
                    <button type="button" class="btn btn-secondary" onclick="closeModal()">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Testimonial</button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Delete Confirmation Modal -->
    <div id="deleteModal" class="modal">
        <div class="modal-content">
            <h3>Confirm Delete</h3>
            <p>Are you sure you want to delete this testimonial? This action cannot be undone.</p>
            <form method="POST">
                <input type="hidden" name="action" value="delete_testimonial">
                <input type="hidden" name="testimonial_id" id="deleteTestimonialId">
                <div class="form-actions">
                    <button type="button" class="btn btn-secondary" onclick="closeDeleteModal()">Cancel</button>
                    <button type="submit" class="btn btn-delete">Delete</button>
                </div>
            </form>
        </div>
    </div>
    
    <script src="<?php echo SITE_URL; ?>/assets/js/admin-testimonials.js"></script>
    <?php include 'includes/admin-footer.php'; ?>
</body>
</html>
