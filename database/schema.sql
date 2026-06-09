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

-- Insert initial locations
INSERT INTO locations (name, city, address) VALUES
('Pretoria Studio Complex', 'Pretoria', '123 Wedding Avenue, Pretoria, 0001'),
('Cape Town Bridal Centre', 'Cape Town', '456 Bride Street, Cape Town, 8001');

-- Insert studios
INSERT INTO studios (location_id, name, description) VALUES
(1, 'Pretoria Studio A', 'Elegant studio with natural lighting and vintage décor'),
(1, 'Pretoria Studio B', 'Modern studio with contemporary styling area'),
(2, 'Cape Town Studio', 'Luxurious oceanside studio with panoramic views');
