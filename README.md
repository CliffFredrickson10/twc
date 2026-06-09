# The Wedding Collective Website

An elegant, fully-functional wedding dress boutique website built with vanilla PHP and MySQL.

## Features

- **Elegant Design**: Beautiful, responsive design with sophisticated typography and color scheme
- **Multiple Pages**: Home, About Us, Catalogue, Bride Guide, Booking, and Contact pages
- **Booking System**: Complete appointment booking system with:
  - Location selection (Pretoria with 2 studios, Cape Town with 1 studio)
  - Date and time slot selection
  - Real-time availability checking
  - R500.00 for 1.5-hour appointments
- **Payment Integration**: 
  - PayFast online payment gateway integration
  - Cash payment on arrival option
- **MySQL Database**: Complete database schema with bookings, locations, studios, and contact messages
- **Responsive Design**: Mobile-friendly design that works on all devices
- **Contact Form**: Functional contact form with database storage

## Tech Stack

- **Frontend**: HTML5, CSS3, Vanilla JavaScript
- **Backend**: PHP 7.4+
- **Database**: MySQL 5.7+
- **Payment Gateway**: PayFast

## Installation

### Prerequisites

- PHP 7.4 or higher
- MySQL 5.7 or higher
- Web server (Apache or Nginx)
- PayFast merchant account (for payment processing)

### Step 1: Database Setup

1. Create a MySQL database named `wedding_collective`
2. Import the database schema:

```bash
mysql -u your_username -p wedding_collective < database/schema.sql
```

Or manually execute the SQL file in phpMyAdmin or your preferred MySQL client.

### Step 2: Configuration

1. Open `config/database.php`
2. Update the database credentials:

```php
define('DB_HOST', 'localhost');
define('DB_USER', 'your_username');
define('DB_PASS', 'your_password');
define('DB_NAME', 'wedding_collective');
```

3. Update PayFast credentials (get these from your PayFast account):

```php
define('PAYFAST_MERCHANT_ID', 'YOUR_MERCHANT_ID');
define('PAYFAST_MERCHANT_KEY', 'YOUR_MERCHANT_KEY');
define('PAYFAST_PASSPHRASE', 'YOUR_PASSPHRASE');
```

4. Update the site URL:

```php
define('SITE_URL', 'http://yourdomain.com');
```

### Step 3: File Permissions

Ensure the logs directory is writable:

```bash
chmod 755 logs/
```

### Step 4: PayFast Configuration

1. Log into your PayFast account
2. Go to Settings > Integration
3. Set the following URLs:
   - **Notify URL**: `http://yourdomain.com/api/payfast-notify.php`
   - **Return URL**: `http://yourdomain.com/pages/booking-confirmation.php`
   - **Cancel URL**: `http://yourdomain.com/pages/booking.php`

4. Enable PayFast Instant Transaction Notifications (ITN)

### Step 5: Testing

For testing PayFast payments, use the sandbox mode:
- The `PAYFAST_URL` in config is already set to sandbox
- Use PayFast sandbox credentials for testing
- Switch to production URL when going live: `https://www.payfast.co.za/eng/process`

## File Structure

```
TWC/
├── api/
│   ├── get-studios.php          # API to fetch studios by location
│   ├── get-available-times.php  # API to fetch available time slots
│   ├── process-booking.php      # Process booking submissions
│   └── payfast-notify.php       # PayFast ITN handler
├── assets/
│   ├── css/
│   │   └── style.css            # Main stylesheet
│   └── js/
│       └── main.js              # Main JavaScript file
├── config/
│   └── database.php             # Database configuration
├── database/
│   └── schema.sql               # Database schema
├── includes/
│   ├── header.php               # Site header
│   └── footer.php               # Site footer
├── logs/
│   └── payfast-notifications.log # PayFast notification logs
├── pages/
│   ├── about.php                # About Us page
│   ├── booking.php              # Booking page
│   ├── booking-confirmation.php # Booking confirmation page
│   ├── bride-guide.php          # Bride Guide page
│   ├── catalogue.php            # Wedding Dress Catalogue
│   └── contact.php              # Contact page
├── index.php                    # Homepage
└── README.md                    # This file
```

## Database Schema

### Tables

1. **locations**: Stores studio locations (Pretoria, Cape Town)
2. **studios**: Stores individual studios at each location
3. **bookings**: Stores all appointment bookings
4. **contact_messages**: Stores contact form submissions

## Usage

### Booking Flow

1. Customer selects location (Pretoria or Cape Town)
2. System displays available studios for that location
3. Customer selects date and studio
4. System displays available time slots
5. Customer fills in personal information
6. Customer selects payment method (PayFast or Cash)
7. If PayFast: Customer is redirected to PayFast for payment
8. After payment/submission: Customer sees confirmation page

### Available Time Slots

- 9:00 AM
- 10:30 AM
- 12:00 PM
- 1:30 PM
- 3:00 PM
- 4:30 PM

Each appointment is 90 minutes long.

## Security Considerations

1. **Input Validation**: All user inputs are validated and sanitized
2. **SQL Injection Protection**: Prepared statements used throughout
3. **XSS Protection**: All output is escaped with `htmlspecialchars()`
4. **Payment Security**: PayFast signature verification implemented

## Customization

### Changing Colors

Edit the CSS variables in `assets/css/style.css`:

```css
:root {
    --primary-color: #d4a574;
    --secondary-color: #8b6f47;
    --accent-color: #e8d5c4;
    /* ... */
}
```

### Adding More Studios

Insert directly into the database:

```sql
INSERT INTO studios (location_id, name, description) 
VALUES (1, 'New Studio Name', 'Studio description');
```

### Modifying Time Slots

Edit the `$timeSlots` array in `api/get-available-times.php`

### Changing Booking Price/Duration

Edit constants in `config/database.php`:

```php
define('BOOKING_PRICE', 550.00);
define('BOOKING_DURATION', 90);
```

## Support

For issues or questions:
- Email: info@theweddingcollective.co.za
- Phone: +27 12 345 6789

## License

Copyright © 2026 The Wedding Collective. All rights reserved.

## Credits

- Design & Development: Custom build
- Fonts: Google Fonts (Cormorant Garamond, Montserrat)
- Payment Gateway: PayFast

## Version

Version 1.0 - April 2026
