# The Wedding Collective - Setup Checklist

Use this checklist to ensure your website is properly configured and ready to go live.

## Pre-Installation

- [ ] Web server with PHP 7.4+ installed
- [ ] MySQL 5.7+ database server available
- [ ] FTP/SSH access to server
- [ ] PayFast merchant account created (or ready to create)
- [ ] Domain name configured and pointing to server

## Installation Steps

### Database Setup
- [ ] MySQL database `wedding_collective` created
- [ ] Database user created with strong password
- [ ] User granted all privileges on database
- [ ] `schema.sql` imported successfully
- [ ] Verified 2 locations and 3 studios exist in database
- [ ] Tested database connection

### File Configuration
- [ ] All files uploaded to web server
- [ ] `config/database.php` updated with correct credentials
- [ ] Site URL updated in config
- [ ] File permissions set (755 for directories, 644 for files)
- [ ] `logs/` directory is writable

### PayFast Setup (for testing)
- [ ] PayFast sandbox credentials added to config
- [ ] Passphrase created and added
- [ ] Using sandbox URL for testing
- [ ] Notify URL configured in PayFast dashboard
- [ ] Return URL configured
- [ ] Cancel URL configured
- [ ] ITN enabled in PayFast settings

### Content Customization
- [ ] Contact phone numbers updated in:
  - [ ] `pages/contact.php`
  - [ ] `includes/footer.php`
  - [ ] `pages/about.php`
- [ ] Email addresses updated throughout site
- [ ] Physical addresses verified
- [ ] Business hours updated
- [ ] About Us content customized
- [ ] Social media links added (if applicable)

### Functionality Testing
- [ ] Homepage loads without errors
- [ ] All navigation links work
- [ ] About Us page displays correctly
- [ ] Catalogue page loads
- [ ] Bride Guide page accessible
- [ ] Contact form submits successfully
- [ ] Contact messages saved to database
- [ ] Booking page loads
- [ ] Location selection populates studios
- [ ] Date picker shows future dates only
- [ ] Time slots load for selected date/studio
- [ ] Booking submission works
- [ ] PayFast payment test successful (sandbox)
- [ ] Booking confirmation page displays
- [ ] Cash payment option works

### Mobile & Browser Testing
- [ ] Mobile responsive design verified
- [ ] Navigation menu works on mobile
- [ ] Forms work on mobile devices
- [ ] Tested on Chrome
- [ ] Tested on Safari
- [ ] Tested on Firefox
- [ ] Tested on mobile Safari (iPhone)
- [ ] Tested on mobile Chrome (Android)

### Security & Performance
- [ ] SSL certificate installed (HTTPS)
- [ ] `.htaccess` file configured
- [ ] Sensitive files protected
- [ ] Error display turned off in production
- [ ] Database credentials secure
- [ ] PayFast signature verification working
- [ ] File compression enabled
- [ ] Browser caching configured

### SEO & Analytics (Optional)
- [ ] Page titles optimized
- [ ] Meta descriptions added
- [ ] Google Analytics installed
- [ ] Google Search Console configured
- [ ] Sitemap created
- [ ] Robots.txt created
- [ ] Favicon added

### Legal & Compliance (Recommended)
- [ ] Privacy policy page created
- [ ] Terms and conditions added
- [ ] Cookie consent notice (if applicable - POPIA compliance)
- [ ] GDPR compliance reviewed (if applicable)
- [ ] Contact information accurate

### Going Live
- [ ] All test bookings removed from database
- [ ] PayFast switched to production mode
- [ ] Production PayFast credentials added
- [ ] Site URL changed to HTTPS
- [ ] Force HTTPS enabled in .htaccess
- [ ] Error logging configured
- [ ] Backup system in place
- [ ] DNS propagation complete
- [ ] Email notifications working (if implemented)

### Post-Launch
- [ ] Test booking made and confirmed
- [ ] PayFast payment verified
- [ ] Email notifications received
- [ ] Database backup created
- [ ] Server monitoring configured
- [ ] Contact form spam protection added (if needed)
- [ ] Performance optimization done
- [ ] CDN configured (if needed)

### Ongoing Maintenance
- [ ] Weekly database backups scheduled
- [ ] Monthly security updates
- [ ] Regular content updates
- [ ] Monitor booking confirmations daily
- [ ] Review contact form submissions
- [ ] Check PayFast logs weekly
- [ ] Monitor server resources
- [ ] Update dress catalogue regularly

## Troubleshooting Checklist

If something isn't working:

### Database Issues
- [ ] Check MySQL service is running
- [ ] Verify credentials in config
- [ ] Confirm database exists
- [ ] Check user privileges
- [ ] Review error logs

### PayFast Issues
- [ ] Verify merchant credentials
- [ ] Check notify URL is accessible
- [ ] Review PayFast logs
- [ ] Confirm passphrase matches
- [ ] Check SSL certificate is valid

### Booking System Issues
- [ ] Check JavaScript console for errors
- [ ] Verify API files are accessible
- [ ] Confirm studios exist in database
- [ ] Check date/time validation
- [ ] Review booking table structure

### Email Issues (if implemented)
- [ ] SMTP settings correct
- [ ] Email server accessible
- [ ] From address authorized
- [ ] Test email sends successfully
- [ ] Check spam folders

## Quick Links

- **Admin Access**: Create your own admin panel
- **Database**: phpMyAdmin or MySQL client
- **PayFast Dashboard**: https://www.payfast.co.za
- **Logs**: `/logs/payfast-notifications.log`
- **Documentation**: See README.md and INSTALLATION.md

## Support Contacts

- **Technical Support**: [Your IT team]
- **PayFast Support**: support@payfast.co.za
- **Web Hosting**: [Your hosting provider]

---

## Notes

Use this section to track configuration details:

**Database Name**: ___________________________

**Database User**: ___________________________

**Hosting Provider**: ___________________________

**SSL Certificate Type**: ___________________________

**PayFast Merchant ID**: ___________________________

**Go-Live Date**: ___________________________

**Last Backup Date**: ___________________________

**Next Review Date**: ___________________________

---

**Status**: [ ] In Development [ ] Testing [ ] Ready for Launch [ ] Live

**Completed By**: ___________________________

**Date**: ___________________________

**Verified By**: ___________________________

**Date**: ___________________________
