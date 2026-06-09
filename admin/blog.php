<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/../config/database.php';

requireAdminLogin();
requireAdminPermission('manage_blog');

$db = getDBConnection();

// Self-bootstrap table + permission row if migration hasn't been run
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

function getUploadErrorMessage(int $errorCode): string {
    $upload_errors = [
        UPLOAD_ERR_INI_SIZE => 'File exceeds upload_max_filesize in php.ini',
        UPLOAD_ERR_FORM_SIZE => 'File exceeds MAX_FILE_SIZE in HTML form',
        UPLOAD_ERR_PARTIAL => 'File was only partially uploaded',
        UPLOAD_ERR_NO_FILE => 'No file was uploaded',
        UPLOAD_ERR_NO_TMP_DIR => 'Missing temporary folder',
        UPLOAD_ERR_CANT_WRITE => 'Failed to write file to disk',
        UPLOAD_ERR_EXTENSION => 'A PHP extension stopped the file upload',
    ];
    return $upload_errors[$errorCode] ?? 'Unknown upload error';
}

function uploadBlogImage(array $file, string $uploadDir, ?string &$uploadError = null): ?string {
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
    ];
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = $finfo ? finfo_file($finfo, $file['tmp_name']) : false;
    if ($finfo) {
        finfo_close($finfo);
    }
    if (!$mimeType || !isset($allowedMimeTypes[$mimeType])) {
        $uploadError = 'Invalid file type. Please upload a JPEG, PNG, GIF, or WebP image.';
        return null;
    }
    $newFilename = 'blog_' . time() . '_' . uniqid('', true) . '.' . $allowedMimeTypes[$mimeType];
    $uploadPath = rtrim($uploadDir, '/') . '/' . $newFilename;
    if (!move_uploaded_file($file['tmp_name'], $uploadPath)) {
        $uploadError = 'Failed to move uploaded file. Check directory permissions.';
        return null;
    }
    return 'assets/images/blog/' . $newFilename;
}

function generateSlug(string $title, ?string $provided = null): string {
    $source = trim((string)$provided) !== '' ? $provided : $title;
    $slug = strtolower(trim($source));
    $slug = preg_replace('/[^a-z0-9\s-]/', '', $slug);
    $slug = preg_replace('/[\s-]+/', '-', $slug);
    $slug = trim($slug, '-');
    return $slug !== '' ? $slug : 'post-' . time();
}

function ensureUniqueSlug(mysqli $db, string $slug, ?int $ignoreId = null): string {
    $base = $slug;
    $candidate = $slug;
    $i = 2;
    while (true) {
        if ($ignoreId !== null) {
            $stmt = $db->prepare('SELECT id FROM blog_posts WHERE slug = ? AND id <> ? LIMIT 1');
            $stmt->bind_param('si', $candidate, $ignoreId);
        } else {
            $stmt = $db->prepare('SELECT id FROM blog_posts WHERE slug = ? LIMIT 1');
            $stmt->bind_param('s', $candidate);
        }
        $stmt->execute();
        $exists = $stmt->get_result()->num_rows > 0;
        $stmt->close();
        if (!$exists) {
            return $candidate;
        }
        $candidate = $base . '-' . $i++;
    }
}

$success = null;
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];

    if ($action === 'add_post' || $action === 'update_post') {
        $title = trim($_POST['title'] ?? '');
        $excerpt = trim($_POST['excerpt'] ?? '');
        $content = trim($_POST['content'] ?? '');
        $author = trim($_POST['author'] ?? '');
        $is_published = isset($_POST['is_published']) ? 1 : 0;
        $published_at = !empty($_POST['published_at']) ? $_POST['published_at'] : date('Y-m-d H:i:s');
        $postId = (int)($_POST['post_id'] ?? 0);

        if ($title === '' || $content === '') {
            $error = 'Title and content are required.';
        } else {
            $slug = ensureUniqueSlug($db, generateSlug($title, $_POST['slug'] ?? null), $action === 'update_post' ? $postId : null);

            $featured_image = $_POST['existing_image'] ?? null;
            $upload_error = null;
            if (!empty($_FILES['featured_image']['name'])) {
                $new_image = uploadBlogImage($_FILES['featured_image'], __DIR__ . '/../assets/images/blog/', $upload_error);
                if ($new_image) {
                    if ($featured_image && file_exists(__DIR__ . '/../' . $featured_image)) {
                        unlink(__DIR__ . '/../' . $featured_image);
                    }
                    $featured_image = $new_image;
                }
            }

            if ($action === 'add_post') {
                $stmt = $db->prepare("INSERT INTO blog_posts (title, slug, excerpt, content, featured_image, author, is_published, published_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->bind_param('ssssssis', $title, $slug, $excerpt, $content, $featured_image, $author, $is_published, $published_at);
                $stmt->execute();
                $stmt->close();
                $success = $upload_error ? 'Post added, but image upload failed: ' . $upload_error : 'Blog post added successfully!';
            } else {
                $stmt = $db->prepare("UPDATE blog_posts SET title = ?, slug = ?, excerpt = ?, content = ?, featured_image = ?, author = ?, is_published = ?, published_at = ? WHERE id = ?");
                $stmt->bind_param('ssssssisi', $title, $slug, $excerpt, $content, $featured_image, $author, $is_published, $published_at, $postId);
                $stmt->execute();
                $stmt->close();
                $success = $upload_error ? 'Post updated, but image upload failed: ' . $upload_error : 'Blog post updated successfully!';
            }
        }
    } elseif ($action === 'delete_post') {
        $postId = (int)($_POST['post_id'] ?? 0);
        if ($postId > 0) {
            $stmt = $db->prepare('SELECT featured_image FROM blog_posts WHERE id = ?');
            $stmt->bind_param('i', $postId);
            $stmt->execute();
            $row = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if ($row && !empty($row['featured_image']) && file_exists(__DIR__ . '/../' . $row['featured_image'])) {
                unlink(__DIR__ . '/../' . $row['featured_image']);
            }

            $stmt = $db->prepare('DELETE FROM blog_posts WHERE id = ?');
            $stmt->bind_param('i', $postId);
            $stmt->execute();
            $stmt->close();
            $success = 'Blog post deleted.';
        }
    }
}

$posts = [];
$result = $db->query('SELECT * FROM blog_posts ORDER BY COALESCE(published_at, created_at) DESC');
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
    <title>Manage Blog - Admin</title>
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
                <h1>Manage Blog</h1>
                <button class="btn btn-primary" onclick="openAddBlogModal()">Add New Post</button>
            </div>

            <?php if ($success): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <div class="admin-content">
                <div class="table-container">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Title</th>
                                <th>Slug</th>
                                <th>Author</th>
                                <th>Image</th>
                                <th>Published At</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($posts)): ?>
                                <tr><td colspan="8" style="text-align:center; color:#999;">No blog posts yet. Click "Add New Post" to create one.</td></tr>
                            <?php endif; ?>
                            <?php foreach ($posts as $post): ?>
                                <tr>
                                    <td><?php echo $post['id']; ?></td>
                                    <td><?php echo htmlspecialchars($post['title']); ?></td>
                                    <td><code><?php echo htmlspecialchars($post['slug']); ?></code></td>
                                    <td><?php echo htmlspecialchars($post['author'] ?? ''); ?></td>
                                    <td>
                                        <?php if (!empty($post['featured_image'])): ?>
                                            <img src="<?php echo SITE_URL . '/' . htmlspecialchars($post['featured_image']); ?>" alt="" style="width:60px;height:40px;object-fit:cover;border-radius:4px;">
                                        <?php else: ?>
                                            <span style="color:#999;">—</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo !empty($post['published_at']) ? date('M d, Y H:i', strtotime($post['published_at'])) : '—'; ?></td>
                                    <td>
                                        <span class="status-badge <?php echo $post['is_published'] ? 'status-active' : 'status-inactive'; ?>">
                                            <?php echo $post['is_published'] ? 'Published' : 'Draft'; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <a class="btn-edit" href="<?php echo SITE_URL; ?>/pages/blog.php?slug=<?php echo urlencode($post['slug']); ?>" target="_blank">View</a>
                                        <button class="btn-edit" onclick='openEditBlogModal(<?php echo json_encode($post, JSON_HEX_APOS | JSON_HEX_QUOT); ?>)'>Edit</button>
                                        <button class="btn-delete" onclick="deleteBlogPost(<?php echo $post['id']; ?>)">Delete</button>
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
    <div id="blogModal" class="modal">
        <div class="modal-content" style="max-width: 900px;">
            <span class="close" onclick="closeBlogModal()">&times;</span>
            <h2 id="blogModalTitle">Add New Blog Post</h2>
            <form id="blogForm" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="action" id="blogFormAction" value="add_post">
                <input type="hidden" name="post_id" id="blogPostId">
                <input type="hidden" name="existing_image" id="blogExistingImage">

                <div class="form-group">
                    <label for="blog_title">Title *</label>
                    <input type="text" name="title" id="blog_title" required>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="blog_slug">Slug</label>
                        <input type="text" name="slug" id="blog_slug" placeholder="auto-generated-from-title">
                        <small class="form-help">Leave blank to auto-generate from title.</small>
                    </div>
                    <div class="form-group">
                        <label for="blog_author">Author</label>
                        <input type="text" name="author" id="blog_author">
                    </div>
                </div>

                <div class="form-group">
                    <label for="blog_excerpt">Excerpt</label>
                    <textarea name="excerpt" id="blog_excerpt" rows="2" placeholder="Short summary shown on the blog list page"></textarea>
                </div>

                <div class="form-group">
                    <label for="blog_content">Content * <small class="form-help">(HTML allowed)</small></label>
                    <textarea name="content" id="blog_content" rows="14" required></textarea>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="blog_published_at">Published At</label>
                        <input type="datetime-local" name="published_at" id="blog_published_at">
                    </div>
                    <div class="form-group">
                        <label for="blog_featured_image">Featured Image</label>
                        <input type="file" name="featured_image" id="blog_featured_image" accept="image/jpeg,image/jpg,image/png,image/gif,image/webp">
                        <div id="blogCurrentImage"></div>
                    </div>
                </div>

                <div class="form-group">
                    <label>
                        <input type="checkbox" name="is_published" id="blog_is_published" checked>
                        Published (visible on website)
                    </label>
                </div>

                <div class="form-actions">
                    <button type="button" class="btn btn-secondary" onclick="closeBlogModal()">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Post</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Delete Modal -->
    <div id="blogDeleteModal" class="modal">
        <div class="modal-content">
            <h3>Confirm Delete</h3>
            <p>Delete this blog post? This cannot be undone.</p>
            <form method="POST">
                <input type="hidden" name="action" value="delete_post">
                <input type="hidden" name="post_id" id="deleteBlogPostId">
                <div class="form-actions">
                    <button type="button" class="btn btn-secondary" onclick="closeBlogDeleteModal()">Cancel</button>
                    <button type="submit" class="btn btn-delete">Delete</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openAddBlogModal() {
            document.getElementById('blogModalTitle').textContent = 'Add New Blog Post';
            document.getElementById('blogFormAction').value = 'add_post';
            document.getElementById('blogForm').reset();
            document.getElementById('blogPostId').value = '';
            document.getElementById('blogExistingImage').value = '';
            document.getElementById('blogCurrentImage').innerHTML = '';
            document.getElementById('blog_is_published').checked = true;
            document.getElementById('blogModal').style.display = 'block';
        }
        function openEditBlogModal(post) {
            document.getElementById('blogModalTitle').textContent = 'Edit Blog Post';
            document.getElementById('blogFormAction').value = 'update_post';
            document.getElementById('blogPostId').value = post.id;
            document.getElementById('blog_title').value = post.title || '';
            document.getElementById('blog_slug').value = post.slug || '';
            document.getElementById('blog_author').value = post.author || '';
            document.getElementById('blog_excerpt').value = post.excerpt || '';
            document.getElementById('blog_content').value = post.content || '';
            document.getElementById('blog_is_published').checked = String(post.is_published) === '1';
            if (post.published_at) {
                document.getElementById('blog_published_at').value = post.published_at.replace(' ', 'T').slice(0, 16);
            } else {
                document.getElementById('blog_published_at').value = '';
            }
            document.getElementById('blogExistingImage').value = post.featured_image || '';
            const currentImg = document.getElementById('blogCurrentImage');
            if (post.featured_image) {
                currentImg.innerHTML = '<p style="margin-top:0.5rem;"><small>Current:</small><br><img src="<?php echo SITE_URL; ?>/' + post.featured_image + '" style="max-width:200px;margin-top:0.5rem;border-radius:4px;"></p>';
            } else {
                currentImg.innerHTML = '';
            }
            document.getElementById('blogModal').style.display = 'block';
        }
        function closeBlogModal() { document.getElementById('blogModal').style.display = 'none'; }
        function deleteBlogPost(id) {
            document.getElementById('deleteBlogPostId').value = id;
            document.getElementById('blogDeleteModal').style.display = 'block';
        }
        function closeBlogDeleteModal() { document.getElementById('blogDeleteModal').style.display = 'none'; }
        window.onclick = function(e) {
            const m1 = document.getElementById('blogModal');
            const m2 = document.getElementById('blogDeleteModal');
            if (e.target === m1) closeBlogModal();
            if (e.target === m2) closeBlogDeleteModal();
        };
    </script>
    <?php include 'includes/admin-footer.php'; ?>
</body>
</html>
