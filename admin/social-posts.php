<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/../config/database.php';

requireAdminLogin();
requireAdminPermission('manage_social_posts');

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

function uploadSocialImage(array $file, string $uploadDir, string &$uploadError = null): ?string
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

    $newFilename = 'social_' . time() . '_' . uniqid('', true) . '.' . $allowedMimeTypes[$mimeType];
    $uploadPath = rtrim($uploadDir, '/') . '/' . $newFilename;

    if (!move_uploaded_file($file['tmp_name'], $uploadPath)) {
        $uploadError = 'Failed to move uploaded file. Check directory permissions.';
        return null;
    }

    return 'assets/images/social/' . $newFilename;
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'add_post') {
            // Handle image upload (required for social posts)
            $image_path = null;
            $upload_error = null;
            
            if (isset($_FILES['image'])) {
                $image_path = uploadSocialImage($_FILES['image'], __DIR__ . '/../assets/images/social/', $upload_error);
            } else {
                $upload_error = "Image is required for social posts.";
            }
            
            if ($image_path && !$upload_error) {
                $stmt = $db->prepare("INSERT INTO social_posts (title, description, image_path, platform, post_url, post_date, is_active) VALUES (?, ?, ?, ?, ?, ?, ?)");
                $is_active = isset($_POST['is_active']) ? 1 : 0;
                $post_date = !empty($_POST['post_date']) ? $_POST['post_date'] : null;
                $post_url = !empty($_POST['post_url']) ? $_POST['post_url'] : null;
                $stmt->bind_param("ssssssi", $_POST['title'], $_POST['description'], $image_path, $_POST['platform'], $post_url, $post_date, $is_active);
                $stmt->execute();
                $stmt->close();
                $success = "Social post added successfully!";
            } elseif ($upload_error) {
                $error = "Failed to add post: " . $upload_error;
            }
            
        } elseif ($_POST['action'] === 'update_post') {
            // Handle image upload
            $image_path = $_POST['existing_image'];
            $upload_error = null;
            
            if (isset($_FILES['image'])) {
                $new_image_path = uploadSocialImage($_FILES['image'], __DIR__ . '/../assets/images/social/', $upload_error);
                if ($new_image_path) {
                    if ($image_path && file_exists(__DIR__ . '/../' . $image_path)) {
                        unlink(__DIR__ . '/../' . $image_path);
                    }
                    $image_path = $new_image_path;
                }
            }
            
            $stmt = $db->prepare("UPDATE social_posts SET title = ?, description = ?, image_path = ?, platform = ?, post_url = ?, post_date = ?, is_active = ? WHERE id = ?");
            $is_active = isset($_POST['is_active']) ? 1 : 0;
            $post_date = !empty($_POST['post_date']) ? $_POST['post_date'] : null;
            $post_url = !empty($_POST['post_url']) ? $_POST['post_url'] : null;
            $stmt->bind_param("ssssssii", $_POST['title'], $_POST['description'], $image_path, $_POST['platform'], $post_url, $post_date, $is_active, $_POST['post_id']);
            $stmt->execute();
            $stmt->close();
            
            if ($upload_error) {
                $error = "Post updated, but image upload failed: " . $upload_error;
            } else {
                $success = "Post updated successfully!";
            }
            
        } elseif ($_POST['action'] === 'delete_post') {
            // Get image path before deleting
            $stmt = $db->prepare("SELECT image_path FROM social_posts WHERE id = ?");
            $stmt->bind_param("i", $_POST['post_id']);
            $stmt->execute();
            $result = $stmt->get_result();
            $post = $result->fetch_assoc();
            $stmt->close();
            
            // Delete image file if exists
            if ($post['image_path'] && file_exists(__DIR__ . '/../' . $post['image_path'])) {
                unlink(__DIR__ . '/../' . $post['image_path']);
            }
            
            // Delete post
            $stmt = $db->prepare("DELETE FROM social_posts WHERE id = ?");
            $stmt->bind_param("i", $_POST['post_id']);
            $stmt->execute();
            $stmt->close();
            $success = "Post deleted successfully!";
        }
    }
}

// Get all social posts
$result = $db->query("SELECT * FROM social_posts ORDER BY post_date DESC, created_at DESC");
$posts = [];
while ($row = $result->fetch_assoc()) {
    $posts[] = $row;
}
$db->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Social Posts - Admin</title>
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
                <h1>Manage Social Media Posts</h1>
                <button class="btn btn-primary" onclick="openAddModal()">Add New Post</button>
            </div>
            
            <?php if (isset($success)): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
            <?php endif; ?>
            
            <?php if (isset($error)): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            
            <div class="admin-content">
                <div class="social-posts-grid">
                    <?php foreach ($posts as $post): ?>
                        <div class="social-post-card">
                            <div class="social-post-image">
                                <img src="<?php echo SITE_URL . '/' . htmlspecialchars($post['image_path']); ?>" alt="<?php echo htmlspecialchars($post['title']); ?>">
                                <?php if (!$post['is_active']): ?>
                                    <div class="inactive-overlay">Inactive</div>
                                <?php endif; ?>
                            </div>
                            <div class="social-post-content">
                                <div class="social-post-header">
                                    <h3><?php echo htmlspecialchars($post['title']); ?></h3>
                                    <span class="platform-badge platform-<?php echo strtolower($post['platform']); ?>">
                                        <?php echo htmlspecialchars($post['platform']); ?>
                                    </span>
                                </div>
                                <?php if ($post['description']): ?>
                                    <p class="social-post-description"><?php echo htmlspecialchars(substr($post['description'], 0, 100)) . (strlen($post['description']) > 100 ? '...' : ''); ?></p>
                                <?php endif; ?>
                                <div class="social-post-meta">
                                    <span class="post-date">
                                        <?php echo $post['post_date'] ? date('M d, Y', strtotime($post['post_date'])) : 'No date'; ?>
                                    </span>
                                    <?php if ($post['post_url']): ?>
                                        <a href="<?php echo htmlspecialchars($post['post_url']); ?>" target="_blank" class="post-link">View Original</a>
                                    <?php endif; ?>
                                </div>
                                <div class="social-post-actions">
                                    <button class="btn-edit" onclick='openEditModal(<?php echo json_encode($post); ?>)'>Edit</button>
                                    <button class="btn-delete" onclick="deletePost(<?php echo $post['id']; ?>)">Delete</button>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                    
                    <?php if (empty($posts)): ?>
                        <div class="no-posts">
                            <h3>No Social Posts Yet</h3>
                            <p>Add your first social media post to get started!</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>
    
    <!-- Add/Edit Modal -->
    <div id="postModal" class="modal">
        <div class="modal-content modal-large">
            <span class="close" onclick="closeModal()">&times;</span>
            <h2 id="modalTitle">Add New Social Post</h2>
            <form id="postForm" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="action" id="formAction" value="add_post">
                <input type="hidden" name="post_id" id="postId">
                <input type="hidden" name="existing_image" id="existingImage">
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="title">Post Title *</label>
                        <input type="text" name="title" id="title" required maxlength="200">
                    </div>
                    
                    <div class="form-group">
                        <label for="platform">Platform *</label>
                        <select name="platform" id="platform" required>
                            <option value="instagram">Instagram</option>
                            <option value="facebook">Facebook</option>
                            <option value="pinterest">Pinterest</option>
                            <option value="tiktok">TikTok</option>
                            <option value="other">Other</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="description">Description</label>
                    <textarea name="description" id="description" rows="3"></textarea>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="post_date">Post Date</label>
                        <input type="date" name="post_date" id="post_date">
                    </div>
                    
                    <div class="form-group">
                        <label for="post_url">Original Post URL</label>
                        <input type="url" name="post_url" id="post_url" placeholder="https://www.instagram.com/p/...">
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="image">Post Image * <span id="imageRequired">(Required)</span></label>
                    <input type="file" name="image" id="image" accept="image/jpeg,image/jpg,image/png,image/gif,image/webp">
                    <small class="form-help">JPEG, PNG, GIF, or WebP. Max 2MB.</small>
                    <div id="currentImage"></div>
                </div>
                
                <div class="form-group">
                    <label>
                        <input type="checkbox" name="is_active" id="is_active" checked>
                        Active (Show on website)
                    </label>
                </div>
                
                <div class="form-actions">
                    <button type="button" class="btn btn-secondary" onclick="closeModal()">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Post</button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Delete Confirmation Modal -->
    <div id="deleteModal" class="modal">
        <div class="modal-content">
            <h3>Confirm Delete</h3>
            <p>Are you sure you want to delete this social post? This action cannot be undone.</p>
            <form method="POST">
                <input type="hidden" name="action" value="delete_post">
                <input type="hidden" name="post_id" id="deletePostId">
                <div class="form-actions">
                    <button type="button" class="btn btn-secondary" onclick="closeDeleteModal()">Cancel</button>
                    <button type="submit" class="btn btn-delete">Delete</button>
                </div>
            </form>
        </div>
    </div>
    
    <script src="<?php echo SITE_URL; ?>/assets/js/admin-social-posts.js"></script>
    <?php include 'includes/admin-footer.php'; ?>
</body>
</html>
