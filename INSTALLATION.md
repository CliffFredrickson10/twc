# Installation Guide for The Wedding Collective Website

## Quick Start Guide

Follow these steps to get your website up and running:

### 1. System Requirements

Ensure your server meets these requirements:
- PHP 7.4 or higher
- MySQL 5.7 or higher
- Apache web server with mod_rewrite enabled
- Minimum 100MB disk space
- SSL certificate (recommended for production)

### 2. Download and Upload Files

1. Download/clone all website files
2. Upload to your web server (e.g., via FTP, cPanel File Manager, or SSH)
3. Recommended location: `/public_html/` or `/var/www/html/`

### 3. Create MySQL Database

**Option A: Using cPanel**
1. Log into cPanel
2. Go to "MySQL Databases"
3. Create database: `wedding_collective`
4. Create database user with a strong password
5. Add user to database with ALL PRIVILEGES

**Option B: Using Command Line**
```bash
mysql -u root -p
CREATE DATABASE wedding_collective;
CREATE USER 'wedding_user'@'localhost' IDENTIFIED BY 'strong_password';
GRANT ALL PRIVILEGES ON wedding_collective.* TO 'wedding_user'@'localhost';
FLUSH PRIVILEGES;
EXIT;
```

### 4. Import Database Schema

**Option A: Using phpMyAdmin**
1. Open phpMyAdmin
2. Select `wedding_collective` database
3. Click "Import" tab
4. Choose file: `database/schema.sql`
5. Click "Go"

**Option B: Using Command Line**
```bash
mysql -u wedding_user -p wedding_collective < database/schema.sql
```

### 5. Configure Database Connection

Edit `config/database.php`:

```php
// Update these values
define('DB_HOST', 'localhost');           // Usually 'localhost'
define('DB_USER', 'wedding_user');        // Your database username
define('DB_PASS', 'your_password');       // Your database password
define('DB_NAME', 'wedding_collective');  // Database name

// Update site URL
define('SITE_URL', 'http://yourdomain.com'); // Your actual domain
```

### 6. Set File Permissions

Set proper permissions for security:

```bash
# Make logs directory writable
chmod 755 logs/
chmod 666 logs/payfast-notifications.log

# Ensure config is readable but not writable from web
chmod 644 config/database.php
```

### 7. Test the Website

Visit your website and test:
1. Homepage loads correctly ✓
2. Navigation works ✓
3. All pages are accessible ✓
4. Contact form works ✓
5. Booking form displays ✓

### 8. Configure PayFast (For Live Payments)

**Step 8.1: Get PayFast Credentials**
1. Create account at https://www.payfast.co.za
2. Complete merchant verification
3. Go to Settings > Integration
4. Note your:
   - Merchant ID
   - Merchant Key
   - Create a Passphrase (strong password)

**Step 8.2: Update Config**

Edit `config/database.php`:

```php
define('PAYFAST_MERCHANT_ID', '10000100');  // Your merchant ID
define('PAYFAST_MERCHANT_KEY', '46f0cd694581a'); // Your merchant key
define('PAYFAST_PASSPHRASE', 'YourSecurePassphrase123!'); // Your passphrase

// For testing (sandbox)
define('PAYFAST_URL', 'https://sandbox.payfast.co.za/eng/process');

// For production (live payments) - switch when ready
// define('PAYFAST_URL', 'https://www.payfast.co.za/eng/process');
```

**Step 8.3: Configure PayFast URLs**

In your PayFast dashboard (Settings > Integration):

- **Notify URL**: `https://yourdomain.com/api/payfast-notify.php`
- **Return URL**: `https://yourdomain.com/pages/booking-confirmation.php`
- **Cancel URL**: `https://yourdomain.com/pages/booking.php`

Enable "Instant Transaction Notifications (ITN)"

### 9. Configure PayPal (For Live Payments)

**Step 9.1: Get PayPal Credentials**
1. Create PayPal Business account at https://www.paypal.com/businesswallet
2. Go to https://developer.paypal.com/dashboard/
3. Log in with your PayPal account
4. Create a new App under "My Apps & Credentials"
5. Note your:
   - Client ID
   - Secret Key

**Step 9.2: Update Config**

Edit `config/database.php`:

```php
// PayPal configuration
define('PAYPAL_CLIENT_ID', 'YOUR_CLIENT_ID_HERE');
define('PAYPAL_CLIENT_SECRET', 'YOUR_SECRET_KEY_HERE');

// For testing (sandbox)
define('PAYPAL_MODE', 'sandbox');

// For production (live payments) - switch when ready
// define('PAYPAL_MODE', 'live');
```

**Step 9.3: Testing PayPal (Sandbox Mode)**

1. In PayPal Developer Dashboard, create sandbox test accounts:
   - One "Business" account (receives payments)
   - One "Personal" account (makes payments)

2. Use sandbox personal account to test payments:
   - Email from sandbox account
   - Password from sandbox account

**Step 9.4: Going Live with PayPal**

1. In `config/database.php`, change:
   ```php
   define('PAYPAL_MODE', 'live');
   ```

2. Use your live PayPal Client ID and Secret

3. Test with real PayPal account (use small amounts first)

### 10. Testing PayFast (Sandbox Mode)

Use PayFast sandbox for testing:

**Sandbox Credentials:**
- Merchant ID: `10000100`
- Merchant Key: `46f0cd694581a`

**Test Credit Cards:**
- Card: `4000 0000 0000 0002`
- CVV: Any 3 digits
- Expiry: Any future date

### 10. Enable SSL (HTTPS)

For production, enable HTTPS:

**Using cPanel:**
1. Go to "SSL/TLS Status"
2. Install Let's Encrypt certificate (free)
3. Enable AutoSSL

**Update .htaccess** (uncomment these lines):
```apache
RewriteCond %{HTTPS} off
RewriteRule ^(.*)$ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]
```

**Update config:**
```php
define('SITE_URL', 'https://yourdomain.com'); // HTTPS, not HTTP
```

### 11. Customize Content

**Update Contact Information:**

Edit files and replace placeholder contact details:
- `pages/contact.php`
- `includes/footer.php`
- `pages/about.php`

**Update Business Information:**
- Replace phone numbers
- Update email addresses
- Change physical addresses
- Update business hours

**Customize Styling (Optional):**

Edit `assets/css/style.css` CSS variables:
```css
:root {
    --primary-color: #d4a574;    /* Your brand color */
    --secondary-color: #8b6f47;  /* Your secondary color */
    /* ... other colors ... */
}
```

### 12. Final Checks

Before going live:

- [ ] Database is properly configured
- [ ] All pages load without errors
- [ ] Contact form saves to database
- [ ] Booking system displays locations and studios
- [ ] Date picker works correctly
- [ ] PayFast test payment successful
- [ ] SSL certificate installed
- [ ] All contact information updated
- [ ] Mobile responsive design verified
- [ ] Cross-browser testing done
- [ ] Privacy policy and terms added (recommended)

### 13. Go Live with PayFast

When ready for real payments:

1. Complete PayFast merchant verification
2. Update config to production URL:
```php
define('PAYFAST_URL', 'https://www.payfast.co.za/eng/process');
```
3. Test with a small real transaction
4. Monitor `logs/payfast-notifications.log`

### 14. Ongoing Maintenance

**Regular Tasks:**
- Monitor booking confirmations
- Check contact form submissions
- Review PayFast notifications log
- Backup database weekly
- Update PHP/MySQL as needed
- Monitor server storage space

**Database Backup:**
```bash
# Create backup
mysqldump -u wedding_user -p wedding_collective > backup_$(date +%Y%m%d).sql

# Restore from backup
mysql -u wedding_user -p wedding_collective < backup_20260413.sql
```

### Troubleshooting

**Problem: Blank white page**
- Check PHP error logs
- Enable display_errors temporarily in .htaccess
- Verify file permissions

**Problem: Database connection error**
- Verify credentials in config/database.php
- Check if MySQL service is running
- Confirm database exists

**Problem: Booking times not showing**
- Check browser console for errors
- Verify database has sample data
- Check API files for syntax errors

**Problem: PayFast payments not working**
- Verify credentials are correct
- Check notify URL is accessible
- Review payfast-notifications.log
- Ensure SSL is enabled for production

### Support Resources

- **PayFast Documentation**: https://developers.payfast.co.za
- **PHP MySQL Documentation**: https://www.php.net/manual/en/book.mysqli.php
- **Website Support**: info@theweddingcollective.co.za

### Additional Features to Consider

1. **Email Notifications**: Add PHPMailer to send booking confirmations
2. **Admin Panel**: Create admin area to manage bookings
3. **Image Gallery**: Add actual dress photos to catalogue
4. **Customer Reviews**: Add testimonials section
5. **Blog**: Add wedding tips blog
6. **Google Analytics**: Track visitor statistics
7. **Social Media Integration**: Add social sharing buttons

---

**Installation Complete! 🎉**

Your elegant wedding collective website should now be live and fully functional.
