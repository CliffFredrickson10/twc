USE wedding_collective;

CREATE TABLE IF NOT EXISTS admin_users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(100) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS admin_permissions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    permission_key VARCHAR(100) NOT NULL UNIQUE,
    permission_name VARCHAR(150) NOT NULL,
    description VARCHAR(255) DEFAULT NULL,
    display_order INT NOT NULL DEFAULT 0,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS admin_user_permissions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    permission_id INT NOT NULL,
    is_allowed TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_user_permission (user_id, permission_id),
    FOREIGN KEY (user_id) REFERENCES admin_users(id) ON DELETE CASCADE,
    FOREIGN KEY (permission_id) REFERENCES admin_permissions(id) ON DELETE CASCADE
);

INSERT INTO admin_permissions (permission_key, permission_name, description, display_order, is_active) VALUES
('view_dashboard', 'Dashboard', 'Access the admin dashboard', 10, 1),
('manage_bookings', 'Bookings', 'View and manage bookings', 20, 1),
('manage_contacts', 'Inbox', 'View and manage contact queries', 25, 1),
('manage_brands', 'Brands', 'View and manage brands', 30, 1),
('manage_dresses', 'Dresses', 'View and manage dresses', 40, 1),
('manage_testimonials', 'Testimonials', 'View and manage testimonials', 50, 1),
('manage_social_posts', 'Social Posts', 'View and manage social posts', 60, 1),
('manage_permissions', 'Manage User Permissions', 'Grant and update permissions for admin users', 70, 1)
ON DUPLICATE KEY UPDATE
    permission_name = VALUES(permission_name),
    description = VALUES(description),
    display_order = VALUES(display_order),
    is_active = VALUES(is_active);

INSERT INTO admin_users (username, password_hash, is_active)
VALUES ('admin', '$2y$12$LhEYgmHS5wv.iB/G/MtwpeDvkhpTxBfKYjWPv9vXgki2GXXBfh1QG', 1)
ON DUPLICATE KEY UPDATE
    password_hash = VALUES(password_hash),
    is_active = VALUES(is_active);

INSERT INTO admin_user_permissions (user_id, permission_id, is_allowed)
SELECT u.id, p.id, 1
FROM admin_users u
CROSS JOIN admin_permissions p
WHERE u.username = 'admin'
ON DUPLICATE KEY UPDATE
    is_allowed = VALUES(is_allowed);
