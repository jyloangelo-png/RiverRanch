# Deployment Guide - Guest Logging System

This guide provides detailed instructions for deploying the Guest Logging System to a production environment.

## 🎯 Pre-Deployment Checklist

### Server Requirements

- [ ] PHP 7.4 or higher
- [ ] MySQL 5.7+ or MariaDB 10.3+
- [ ] Apache 2.4+ with mod_rewrite enabled
- [ ] SSL Certificate for HTTPS
- [ ] Minimum 512MB RAM
- [ ] Minimum 1GB disk space

### PHP Extensions Required

- [ ] PDO
- [ ] PDO_MySQL
- [ ] mbstring
- [ ] json
- [ ] openssl
- [ ] curl (optional, for external APIs)

## 📦 Deployment Steps

### 1. Prepare the Server

#### For Shared Hosting

1. **Access Control Panel** (cPanel, Plesk, etc.)
2. **Create Database**
   - Database Name: `yourdomain_guestlog`
   - Create database user with all privileges
   - Note the credentials

3. **Upload Files**
   - Upload all files via FTP/SFTP
   - Or use File Manager in control panel
   - Upload to: `/public_html/` or `/www/`

#### For VPS/Dedicated Server

```bash
# Update system
sudo apt-get update
sudo apt-get upgrade

# Install Apache
sudo apt-get install apache2

# Install PHP
sudo apt-get install php7.4 php7.4-mysql php7.4-mbstring php7.4-json php7.4-curl

# Install MySQL
sudo apt-get install mysql-server

# Enable mod_rewrite
sudo a2enmod rewrite

# Restart Apache
sudo systemctl restart apache2
```

### 2. Configure the Application

#### Update Database Configuration

Edit `config/database.php`:

```php
private $host = "localhost";           // Your database host
private $db_name = "yourdomain_guestlog";  // Your database name
private $username = "your_db_user";     // Your database username
private $password = "your_db_password"; // Your database password
```

#### Update Application Configuration

Edit `config/config.php`:

```php
// Change to your production URL
define('BASE_URL', 'https://yourdomain.com/');

// Enable HTTPS in production
ini_set('session.cookie_secure', 1);  // Change 0 to 1

// Disable error display in production
error_reporting(0);
ini_set('display_errors', 0);
```

### 3. Set File Permissions

```bash
# Navigate to application directory
cd /path/to/RRlog_system

# Set directory permissions
chmod 755 .
chmod 755 config
chmod 755 classes
chmod 755 assets
chmod 755 api
chmod 755 admin

# Set write permissions for uploads and backups
chmod 775 uploads
chmod 775 backups

# Set file permissions
find . -type f -exec chmod 644 {} \;
chmod 755 install.php
```

### 4. Install Dependencies

```bash
# Install Composer if not already installed
curl -sS https://getcomposer.org/installer | php
sudo mv composer.phar /usr/local/bin/composer

# Install application dependencies
cd /path/to/RRlog_system
composer install --no-dev --optimize-autoloader
```

### 5. Run Database Installation

1. Navigate to: `https://yourdomain.com/install.php`
2. Verify configuration settings
3. Click "Install Database"
4. Wait for completion
5. **Delete install.php immediately!**

```bash
rm install.php
```

### 6. Configure SSL/HTTPS

#### Using Let's Encrypt (Free)

```bash
# Install Certbot
sudo apt-get install certbot python3-certbot-apache

# Obtain certificate
sudo certbot --apache -d yourdomain.com -d www.yourdomain.com

# Auto-renewal is configured automatically
```

#### Update .htaccess for HTTPS

Uncomment these lines in `.htaccess`:

```apache
RewriteCond %{HTTPS} off
RewriteRule ^(.*)$ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]
```

### 7. Configure Apache Virtual Host

Create `/etc/apache2/sites-available/guestlog.conf`:

```apache
<VirtualHost *:80>
    ServerName yourdomain.com
    ServerAlias www.yourdomain.com
    DocumentRoot /var/www/html/RRlog_system
    
    <Directory /var/www/html/RRlog_system>
        Options -Indexes +FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>
    
    ErrorLog ${APACHE_LOG_DIR}/guestlog-error.log
    CustomLog ${APACHE_LOG_DIR}/guestlog-access.log combined
</VirtualHost>

<VirtualHost *:443>
    ServerName yourdomain.com
    ServerAlias www.yourdomain.com
    DocumentRoot /var/www/html/RRlog_system
    
    SSLEngine on
    SSLCertificateFile /path/to/cert.pem
    SSLCertificateKeyFile /path/to/privkey.pem
    
    <Directory /var/www/html/RRlog_system>
        Options -Indexes +FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>
    
    ErrorLog ${APACHE_LOG_DIR}/guestlog-ssl-error.log
    CustomLog ${APACHE_LOG_DIR}/guestlog-ssl-access.log combined
</VirtualHost>
```

Enable the site:

```bash
sudo a2ensite guestlog.conf
sudo systemctl reload apache2
```

### 8. Security Hardening

#### Update php.ini Settings

```ini
; Disable dangerous functions
disable_functions = exec,passthru,shell_exec,system,proc_open,popen

; Hide PHP version
expose_php = Off

; Session security
session.cookie_httponly = 1
session.cookie_secure = 1
session.use_strict_mode = 1

; File upload limits
upload_max_filesize = 10M
post_max_size = 10M

; Memory limit
memory_limit = 256M
```

#### Configure Firewall

```bash
# Allow HTTP and HTTPS
sudo ufw allow 80/tcp
sudo ufw allow 443/tcp

# Allow SSH (if using)
sudo ufw allow 22/tcp

# Enable firewall
sudo ufw enable
```

#### Secure MySQL

```bash
sudo mysql_secure_installation
```

### 9. Configure Backup Strategy

#### Automated Database Backups

Create backup script `/usr/local/bin/backup-guestlog.sh`:

```bash
#!/bin/bash
BACKUP_DIR="/var/backups/guestlog"
DATE=$(date +%Y%m%d_%H%M%S)
DB_NAME="yourdomain_guestlog"
DB_USER="backup_user"
DB_PASS="backup_password"

mkdir -p $BACKUP_DIR
mysqldump -u$DB_USER -p$DB_PASS $DB_NAME | gzip > $BACKUP_DIR/backup_$DATE.sql.gz

# Keep only last 30 days of backups
find $BACKUP_DIR -type f -mtime +30 -delete
```

Make executable and add to crontab:

```bash
chmod +x /usr/local/bin/backup-guestlog.sh

# Add to crontab (daily at 2 AM)
crontab -e
0 2 * * * /usr/local/bin/backup-guestlog.sh
```

### 10. Performance Optimization

#### Enable PHP OPcache

Edit `php.ini`:

```ini
opcache.enable=1
opcache.memory_consumption=128
opcache.interned_strings_buffer=8
opcache.max_accelerated_files=4000
opcache.revalidate_freq=60
opcache.fast_shutdown=1
```

#### Configure Apache for Performance

```apache
# Enable compression
<IfModule mod_deflate.c>
    AddOutputFilterByType DEFLATE text/html text/plain text/xml text/css text/javascript application/javascript
</IfModule>

# Enable browser caching
<IfModule mod_expires.c>
    ExpiresActive On
    ExpiresByType image/jpg "access plus 1 year"
    ExpiresByType image/jpeg "access plus 1 year"
    ExpiresByType image/gif "access plus 1 year"
    ExpiresByType image/png "access plus 1 year"
    ExpiresByType text/css "access plus 1 month"
    ExpiresByType application/javascript "access plus 1 month"
</IfModule>
```

### 11. Monitoring Setup

#### Install Log Monitoring

```bash
# Install logwatch
sudo apt-get install logwatch

# Configure for daily email reports
sudo vi /etc/cron.daily/00logwatch
```

#### Setup Uptime Monitoring

Use services like:
- UptimeRobot (free)
- Pingdom
- StatusCake

### 12. Post-Deployment Tasks

- [ ] Test all functionality
- [ ] Change default admin password
- [ ] Create additional user accounts
- [ ] Configure package rates
- [ ] Test backup and restore process
- [ ] Verify SSL certificate
- [ ] Test all export features
- [ ] Review error logs
- [ ] Configure email notifications (if needed)
- [ ] Document custom configurations

## 🌐 Making the System Internet-Searchable

### 1. Domain Configuration

1. Register a domain name
2. Point DNS to your server IP
3. Configure A record: `yourdomain.com -> YOUR_SERVER_IP`
4. Configure CNAME: `www.yourdomain.com -> yourdomain.com`

### 2. SEO Configuration

Create `robots.txt` in root:

```
User-agent: *
Disallow: /admin/
Disallow: /api/
Disallow: /config/
Disallow: /classes/
Disallow: /backups/
Disallow: /uploads/
Allow: /login.php
Allow: /assets/
```

Create `sitemap.xml`:

```xml
<?xml version="1.0" encoding="UTF-8"?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
    <url>
        <loc>https://yourdomain.com/</loc>
        <changefreq>daily</changefreq>
        <priority>1.0</priority>
    </url>
</urlset>
```

### 3. Submit to Search Engines

1. **Google Search Console**
   - Add property
   - Verify ownership
   - Submit sitemap

2. **Bing Webmaster Tools**
   - Add site
   - Verify
   - Submit sitemap

### 4. Add Meta Tags

Update pages with:

```html
<meta name="description" content="Secure guest logging and booking management system">
<meta name="keywords" content="guest logging, booking management, accommodation">
<meta name="author" content="Your Company Name">
<meta property="og:title" content="Guest Logging System">
<meta property="og:description" content="Manage guests and bookings efficiently">
<meta property="og:image" content="https://yourdomain.com/assets/images/logo.png">
```

## 🚨 Troubleshooting Deployment Issues

### Issue: 500 Internal Server Error

**Solutions:**
- Check Apache error logs: `tail -f /var/log/apache2/error.log`
- Verify .htaccess syntax
- Check file permissions
- Ensure mod_rewrite is enabled

### Issue: Database Connection Failed

**Solutions:**
- Verify database credentials
- Check MySQL service: `sudo systemctl status mysql`
- Test connection: `mysql -u username -p`
- Check firewall rules

### Issue: Session Not Persisting

**Solutions:**
- Check session directory permissions
- Verify PHP session configuration
- Clear browser cookies
- Check session.cookie_secure setting

### Issue: Export Features Not Working

**Solutions:**
- Run `composer install`
- Check PHP memory limit
- Verify write permissions on temp directory
- Check error logs for specific issues

## 📞 Support Contacts

For deployment assistance:
- Check server logs
- Review error messages
- Contact hosting provider
- Consult system administrator

---

**Remember:** Always backup before deploying updates!
