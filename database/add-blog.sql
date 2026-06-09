-- Blog posts table + admin permission
USE wedding_collective;

CREATE TABLE IF NOT EXISTS blog_posts (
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
);

INSERT INTO admin_permissions (permission_key, permission_name, description, display_order, is_active)
VALUES ('manage_blog', 'Blog', 'Create and edit blog posts', 65, 1)
ON DUPLICATE KEY UPDATE
    permission_name = VALUES(permission_name),
    description = VALUES(description),
    display_order = VALUES(display_order),
    is_active = VALUES(is_active);

-- Grant blog permission to existing admin user
INSERT INTO admin_user_permissions (user_id, permission_id, is_allowed)
SELECT u.id, p.id, 1
FROM admin_users u
CROSS JOIN admin_permissions p
WHERE u.username = 'admin' AND p.permission_key = 'manage_blog'
ON DUPLICATE KEY UPDATE
    is_allowed = VALUES(is_allowed);
