-- The Wedding Collective - Database Test & Sample Data
-- Run this after schema.sql to verify installation and add test data

USE wedding_collective;

-- Verify tables exist
SELECT 'Checking tables...' AS status;
SHOW TABLES;

-- Verify locations
SELECT 'Checking locations...' AS status;
SELECT * FROM locations;

-- Verify studios
SELECT 'Checking studios...' AS status;
SELECT s.id, s.name, l.name as location, l.city 
FROM studios s 
JOIN locations l ON s.location_id = l.id;

-- Add a test booking (optional - for testing only)
-- INSERT INTO bookings 
-- (studio_id, customer_name, customer_email, customer_phone, booking_date, booking_time, duration, price, payment_method, payment_status, status, notes)
-- VALUES 
-- (1, 'Test Customer', 'test@example.com', '0123456789', DATE_ADD(CURDATE(), INTERVAL 7 DAY), '10:30:00', 90, 500.00, 'cash', 'pending', 'pending', 'Test booking');

-- Check if booking was created
-- SELECT 'Test booking created' AS status;
-- SELECT * FROM bookings ORDER BY created_at DESC LIMIT 1;

SELECT 'Database verification complete!' AS status;
SELECT CONCAT('Total locations: ', COUNT(*)) AS result FROM locations;
SELECT CONCAT('Total studios: ', COUNT(*)) AS result FROM studios;
SELECT CONCAT('Total bookings: ', COUNT(*)) AS result FROM bookings;
SELECT CONCAT('Total contact messages: ', COUNT(*)) AS result FROM contact_messages;
SELECT CONCAT('Total admin users: ', COUNT(*)) AS result FROM admin_users;
SELECT CONCAT('Total admin permissions: ', COUNT(*)) AS result FROM admin_permissions;
SELECT CONCAT('Total booking day notes: ', COUNT(*)) AS result FROM booking_day_notes;
