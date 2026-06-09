-- The Wedding Collective Database Schema

CREATE DATABASE IF NOT EXISTS wedding_collective;
USE wedding_collective;

-- Locations table
CREATE TABLE IF NOT EXISTS locations (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    address TEXT,
    city VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Studios table
CREATE TABLE IF NOT EXISTS studios (
    id INT PRIMARY KEY AUTO_INCREMENT,
    location_id INT NOT NULL,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (location_id) REFERENCES locations(id) ON DELETE CASCADE
);

-- Bookings table
CREATE TABLE IF NOT EXISTS bookings (
    id INT PRIMARY KEY AUTO_INCREMENT,
    studio_id INT NOT NULL,
    customer_name VARCHAR(255) NOT NULL,
    customer_email VARCHAR(255) NOT NULL,
    customer_phone VARCHAR(20) NOT NULL,
    customer_location VARCHAR(255),
    booking_date DATE NOT NULL,
    wedding_date DATE,
    booking_time TIME NOT NULL,
    duration INT DEFAULT 90,
    price DECIMAL(10,2) NOT NULL,
    payment_method ENUM('payfast', 'paypal') NOT NULL,
    payment_status ENUM('pending', 'paid', 'failed') DEFAULT 'pending',
    payment_reference VARCHAR(255),
    status ENUM('pending', 'confirmed', 'cancelled') DEFAULT 'pending',
    notes TEXT,
    number_of_guests INT DEFAULT 0,
    standard_dress_size VARCHAR(10),
    tried_on_dresses_before ENUM('yes', 'no'),
    how_did_you_hear VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (studio_id) REFERENCES studios(id) ON DELETE CASCADE,
    INDEX idx_booking_date (booking_date),
    INDEX idx_studio_booking (studio_id, booking_date)
);

-- Day-level operational notes for the bookings calendar (not linked to a specific booking)
CREATE TABLE IF NOT EXISTS booking_day_notes (
    id INT PRIMARY KEY AUTO_INCREMENT,
    note_date DATE NOT NULL,
    note_text TEXT NOT NULL,
    updated_by VARCHAR(100) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_note_date (note_date),
    INDEX idx_note_date (note_date)
);

-- Time blocks to reserve extra appointment windows on a day
CREATE TABLE IF NOT EXISTS booking_day_time_blocks (
    id INT PRIMARY KEY AUTO_INCREMENT,
    block_date DATE NOT NULL,
    studio_id INT NOT NULL,
    block_start_time TIME NOT NULL,
    duration_minutes INT NOT NULL,
    blocked_for_booking_id INT DEFAULT NULL,
    blocked_for_name VARCHAR(255) NOT NULL,
    created_by VARCHAR(100) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (studio_id) REFERENCES studios(id) ON DELETE CASCADE,
    FOREIGN KEY (blocked_for_booking_id) REFERENCES bookings(id) ON DELETE SET NULL,
    INDEX idx_block_date_studio (block_date, studio_id),
    INDEX idx_block_booking (blocked_for_booking_id)
);

-- Contact messages table
CREATE TABLE IF NOT EXISTS contact_messages (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(255) NOT NULL,
    email VARCHAR(255) NOT NULL,
    phone VARCHAR(20),
    subject VARCHAR(255),
    message TEXT NOT NULL,
    status ENUM('new', 'read', 'replied') DEFAULT 'new',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Admin authentication and permissions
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

-- Default admin user (password: admin123)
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

-- Insert initial locations
INSERT INTO locations (name, city, address) VALUES
('Pretoria Studio Complex', 'Pretoria', '123 Wedding Avenue, Pretoria, 0001'),
('Cape Town Bridal Centre', 'Cape Town', '456 Bride Street, Cape Town, 8001');

-- Insert studios
INSERT INTO studios (location_id, name, description) VALUES
(1, 'Pretoria Studio A', 'Elegant studio with natural lighting and vintage décor'),
(1, 'Pretoria Studio B', 'Modern studio with contemporary styling area'),
(2, 'Cape Town Studio', 'Luxurious oceanside studio with panoramic views');
