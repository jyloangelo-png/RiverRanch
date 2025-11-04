# Maintenance Guide - Guest Logging System

This guide covers routine maintenance tasks, troubleshooting, and best practices for keeping the Guest Logging System running smoothly.

## 📅 Routine Maintenance Schedule

### Daily Tasks

- [ ] Monitor error logs
- [ ] Check system performance
- [ ] Verify backup completion
- [ ] Review access logs for suspicious activity

### Weekly Tasks

- [ ] Review audit trail for anomalies
- [ ] Test backup restoration
- [ ] Update package rates if needed
- [ ] Clean up old temporary files
- [ ] Check disk space usage

### Monthly Tasks

- [ ] Update system documentation
- [ ] Review user accounts and permissions
- [ ] Analyze usage patterns
- [ ] Generate comprehensive reports
- [ ] Test all export functions
- [ ] Review and archive old backups

### Quarterly Tasks

- [ ] Update PHP and MySQL
- [ ] Update dependencies (`composer update`)
- [ ] Security audit
- [ ] Performance optimization
- [ ] User training refresher
- [ ] Review and update policies

## 🔧 Common Maintenance Tasks

### 1. Database Maintenance

#### Optimize Database Tables

```sql
-- Connect to MySQL
mysql -u root -p

-- Use the database
USE guest_logging_system;

-- Optimize all tables
OPTIMIZE TABLE users;
OPTIMIZE TABLE guests;
OPTIMIZE TABLE bookings;
OPTIMIZE TABLE package_rates;
OPTIMIZE TABLE audit_trail;
OPTIMIZE TABLE access_logs;

-- Check table status
CHECK TABLE users;
CHECK TABLE guests;
CHECK TABLE bookings;
```

#### Clean Old Audit Logs

```sql
-- Keep only last 6 months of audit logs
DELETE FROM audit_trail WHERE created_at < DATE_SUB(NOW(), INTERVAL 6 MONTH);

-- Keep only last 3 months of access logs
DELETE FROM access_logs WHERE created_at < DATE_SUB(NOW(), INTERVAL 3 MONTH);
```

#### Repair Corrupted Tables (if needed)

```sql
REPAIR TABLE table_name;
```

### 2. Backup Management

#### Manual Backup via Admin Panel

1. Login as Administrator
2. Navigate to Admin → Backup
3. Click "Create New Backup"
4. Download the backup file
5. Store in secure offsite location

#### Verify Backup Integrity

```bash
# Test backup file
gunzip -t backup_file.sql.gz

# Extract and verify
gunzip backup_file.sql.gz
mysql -u root -p test_db < backup_file.sql
```

#### Restore from Backup

```bash
# Create a backup of current database first!
mysqldump -u root -p guest_logging_system > current_backup.sql

# Restore from backup
mysql -u root -p guest_logging_system < backup_file.sql
```

### 3. Log Management

#### Check Error Logs

```bash
# Apache error log
tail -f /var/log/apache2/error.log

# PHP error log (if configured)
tail -f /var/log/php_errors.log

# Application error log
tail -f /path/to/RRlog_system/logs/error.log
```

#### Rotate Logs

Create `/etc/logrotate.d/guestlog`:

```
/var/log/apache2/guestlog-*.log {
    daily
    missingok
    rotate 30
    compress
    delaycompress
    notifempty
    create 640 www-data www-data
    sharedscripts
    postrotate
        systemctl reload apache2 > /dev/null 2>&1
    endscript
}
```

### 4. User Management

#### Reset User Password (via MySQL)

```sql
-- Generate new password hash using PHP
php -r "echo password_hash('new_password', PASSWORD_DEFAULT);"

-- Update user password
UPDATE users 
SET password = '$2y$10$generated_hash_here' 
WHERE username = 'username';
```

#### Deactivate Inactive Users

```sql
-- Find users who haven't logged in for 90 days
SELECT id, username, full_name, last_login 
FROM users 
WHERE last_login < DATE_SUB(NOW(), INTERVAL 90 DAY) 
AND status = 'Active';

-- Deactivate them
UPDATE users 
SET status = 'Inactive' 
WHERE last_login < DATE_SUB(NOW(), INTERVAL 90 DAY);
```

#### Audit User Activity

```sql
-- Check recent user logins
SELECT username, action, ip_address, created_at 
FROM access_logs 
WHERE action LIKE 'Login%' 
ORDER BY created_at DESC 
LIMIT 20;

-- Check failed login attempts
SELECT username, COUNT(*) as attempts 
FROM access_logs 
WHERE action = 'Login Failed' 
AND created_at > DATE_SUB(NOW(), INTERVAL 24 HOUR) 
GROUP BY username 
ORDER BY attempts DESC;
```

### 5. Performance Optimization

#### Clear PHP OPcache

```php
// Create clear_cache.php
<?php
if (function_exists('opcache_reset')) {
    opcache_reset();
    echo "OPcache cleared!";
} else {
    echo "OPcache not enabled";
}
?>
```

#### Optimize Images

```bash
# Install optimization tools
sudo apt-get install jpegoptim optipng

# Optimize images
jpegoptim --strip-all /path/to/images/*.jpg
optipng -o7 /path/to/images/*.png
```

#### Database Query Optimization

```sql
-- Find slow queries
SELECT * FROM mysql.slow_log ORDER BY query_time DESC LIMIT 10;

-- Add indexes if needed (example)
ALTER TABLE bookings ADD INDEX idx_booking_date (booking_date);
ALTER TABLE guests ADD INDEX idx_contact (contact_number);
```

### 6. Security Maintenance

#### Update System Packages

```bash
sudo apt-get update
sudo apt-get upgrade

# Update PHP
sudo apt-get install --only-upgrade php7.4

# Update MySQL
sudo apt-get install --only-upgrade mysql-server
```

#### Check File Permissions

```bash
# Check for files with wrong permissions
find /path/to/RRlog_system -type f -perm 777

# Reset permissions
find /path/to/RRlog_system -type f -exec chmod 644 {} \;
find /path/to/RRlog_system -type d -exec chmod 755 {} \;
chmod 775 uploads backups
```

#### Review Access Logs for Security Issues

```sql
-- Check for multiple failed login attempts
SELECT ip_address, COUNT(*) as attempts 
FROM access_logs 
WHERE action = 'Login Failed' 
AND created_at > DATE_SUB(NOW(), INTERVAL 1 HOUR) 
GROUP BY ip_address 
HAVING attempts > 5;

-- Check suspicious actions
SELECT * FROM audit_trail 
WHERE action = 'DELETE' 
AND created_at > DATE_SUB(NOW(), INTERVAL 24 HOUR);
```

## 🐛 Troubleshooting Common Issues

### Issue: Slow Performance

**Diagnosis:**
```sql
-- Check database size
SELECT table_name, 
       ROUND(((data_length + index_length) / 1024 / 1024), 2) AS "Size (MB)" 
FROM information_schema.TABLES 
WHERE table_schema = "guest_logging_system" 
ORDER BY (data_length + index_length) DESC;
```

**Solutions:**
1. Optimize database tables
2. Add appropriate indexes
3. Clear old logs
4. Enable PHP OPcache
5. Increase memory limit
6. Check server resources

### Issue: Backup Failures

**Diagnosis:**
- Check disk space: `df -h`
- Check permissions: `ls -la backups/`
- Review error logs

**Solutions:**
1. Free up disk space
2. Fix permissions: `chmod 775 backups/`
3. Increase PHP timeout
4. Check database connection

### Issue: Export Not Working

**Diagnosis:**
```bash
# Check if dependencies are installed
composer show | grep dompdf
composer show | grep phpspreadsheet

# Check PHP memory limit
php -i | grep memory_limit
```

**Solutions:**
1. Run `composer install`
2. Increase memory limit in php.ini
3. Check temporary directory permissions
4. Review error logs

### Issue: Session Problems

**Diagnosis:**
```php
// Check session configuration
php -i | grep session
```

**Solutions:**
1. Check session directory permissions
2. Clear browser cache and cookies
3. Verify session.cookie_secure setting
4. Check session garbage collection settings

### Issue: Email Not Sending (if configured)

**Diagnosis:**
```bash
# Test mail function
php -r "mail('test@example.com', 'Test', 'Test message');"
```

**Solutions:**
1. Configure SMTP settings
2. Check firewall rules for SMTP ports
3. Verify email credentials
4. Check spam folder

## 📊 Monitoring and Analytics

### System Health Checks

Create monitoring script `monitor.sh`:

```bash
#!/bin/bash

# Check disk space
df -h | grep -E '^/dev/'

# Check memory usage
free -h

# Check MySQL status
systemctl status mysql

# Check Apache status
systemctl status apache2

# Check recent errors
tail -n 20 /var/log/apache2/error.log
```

### Usage Statistics

```sql
-- Booking statistics
SELECT 
    DATE(booking_date) as date,
    COUNT(*) as total_bookings,
    SUM(CASE WHEN payment_status = 'Paid' THEN amount ELSE 0 END) as revenue
FROM bookings
WHERE booking_date >= DATE_SUB(NOW(), INTERVAL 30 DAY)
GROUP BY DATE(booking_date)
ORDER BY date DESC;

-- Popular packages
SELECT 
    p.package_name,
    COUNT(b.id) as bookings,
    SUM(CASE WHEN b.payment_status = 'Paid' THEN b.amount ELSE 0 END) as revenue
FROM package_rates p
LEFT JOIN bookings b ON p.id = b.package_id
WHERE b.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
GROUP BY p.id
ORDER BY bookings DESC;

-- Active users
SELECT 
    COUNT(DISTINCT user_id) as active_users
FROM access_logs
WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
AND status = 'Success';
```

## 🔄 Update Procedures

### Updating PHP Dependencies

```bash
# Check current versions
composer show

# Update all dependencies
composer update

# Update specific package
composer update vendor/package

# Clear cache
rm -rf vendor/
composer install --no-dev --optimize-autoloader
```

### Updating the Application

1. **Backup Everything**
   ```bash
   # Backup database
   mysqldump -u root -p guest_logging_system > backup_before_update.sql
   
   # Backup files
   tar -czf backup_files.tar.gz /path/to/RRlog_system
   ```

2. **Download New Version**
   ```bash
   # Using Git
   git pull origin main
   
   # Or download and extract manually
   ```

3. **Update Dependencies**
   ```bash
   composer install --no-dev --optimize-autoloader
   ```

4. **Run Database Migrations** (if any)
   ```sql
   -- Run any new schema changes
   SOURCE updates/migration_v1.1.sql;
   ```

5. **Test Functionality**
   - Test login
   - Test guest creation
   - Test booking creation
   - Test reports
   - Test exports

6. **Clear Caches**
   ```bash
   # Clear OPcache
   sudo systemctl restart apache2
   
   # Clear browser cache
   ```

## 📞 Emergency Procedures

### System Down

1. Check server status
2. Review error logs
3. Restart services:
   ```bash
   sudo systemctl restart apache2
   sudo systemctl restart mysql
   ```
4. Restore from backup if needed

### Data Corruption

1. Stop accepting new data
2. Identify affected records
3. Restore from latest backup
4. Verify data integrity
5. Document incident

### Security Breach

1. Immediately change all passwords
2. Review access logs
3. Identify compromise point
4. Patch vulnerabilities
5. Restore from clean backup
6. Notify affected parties
7. Document incident

## 📝 Maintenance Checklist Template

```
Date: __________
Performed by: __________

□ Database optimized
□ Backups verified
□ Logs reviewed
□ Security checks completed
□ Performance metrics reviewed
□ User accounts audited
□ Disk space checked
□ Updates applied
□ Documentation updated
□ Test restore completed

Notes:
_______________________________________
_______________________________________
_______________________________________

Next maintenance: __________
```

---

**Remember:** Always test maintenance procedures in a development environment first!
