# Security Guide - Guest Logging System

This document outlines the security features, best practices, and compliance requirements for the Guest Logging System.

## 🔒 Security Features

### 1. Authentication & Authorization

#### Secure Login System
- **Password Hashing:** Uses bcrypt algorithm (PASSWORD_DEFAULT)
- **Session Management:** Secure session handling with httponly cookies
- **Login Attempts Logging:** All login attempts are logged with IP addresses
- **Role-Based Access Control:** Two roles (Admin and Clerk) with different permissions

#### Best Practices
```php
// Always use strong passwords
- Minimum 8 characters
- Mix of uppercase, lowercase, numbers, and symbols
- No common words or patterns
- Change regularly (every 90 days recommended)
```

### 2. SQL Injection Prevention

The system uses **PDO prepared statements** throughout:

```php
// SAFE - Using prepared statements
$stmt = $conn->prepare("SELECT * FROM users WHERE username = :username");
$stmt->bindParam(':username', $username);

// UNSAFE - Never use this
$query = "SELECT * FROM users WHERE username = '$username'";
```

**All database queries use prepared statements** - no raw SQL concatenation.

### 3. Cross-Site Scripting (XSS) Protection

#### Input Sanitization
```php
// All user inputs are sanitized
function sanitizeInput($data) {
    return htmlspecialchars(strip_tags(trim($data)), ENT_QUOTES, 'UTF-8');
}
```

#### Output Encoding
```php
// Always encode output in HTML
<?php echo htmlspecialchars($user_input); ?>
```

### 4. Cross-Site Request Forgery (CSRF) Protection

#### CSRF Token Generation
```php
// Token generated for each session
function generateCSRFToken() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}
```

#### Token Validation
```php
// Every form submission validates the token
function validateCSRFToken($token) {
    return isset($_SESSION['csrf_token']) && 
           hash_equals($_SESSION['csrf_token'], $token);
}
```

**All forms include CSRF tokens** - no exceptions.

### 5. Session Security

#### Configuration
```php
// Secure session settings
ini_set('session.cookie_httponly', 1);  // Prevent JavaScript access
ini_set('session.use_only_cookies', 1); // Only use cookies
ini_set('session.cookie_secure', 1);    // HTTPS only (production)
session_start();
```

#### Session Best Practices
- Sessions expire after inactivity
- Secure cookie flags set
- Session ID regenerated after login
- No session data in URLs

### 6. File Security

#### Upload Protection
```php
// Validate file types
$allowed_extensions = ['jpg', 'jpeg', 'png', 'pdf'];

// Check file size
$max_size = 10 * 1024 * 1024; // 10MB

// Rename uploaded files
$new_filename = uniqid() . '_' . basename($file);
```

#### Directory Protection
```apache
# .htaccess blocks direct access to sensitive directories
<FilesMatch "\.(php|sql|db)$">
    Order allow,deny
    Deny from all
</FilesMatch>
```

### 7. Audit Trail

#### Complete Activity Logging
```sql
-- All CREATE, UPDATE, DELETE operations are logged
INSERT INTO audit_trail (
    user_id, action, table_name, record_id,
    old_values, new_values, ip_address, user_agent
) VALUES (?, ?, ?, ?, ?, ?, ?, ?);
```

#### What is Logged
- User authentication (success/failure)
- Record creation
- Record updates (old and new values)
- Record deletion
- IP addresses
- User agents
- Timestamps

### 8. Access Logs

```sql
-- Every login attempt is recorded
INSERT INTO access_logs (
    user_id, username, action,
    ip_address, user_agent, status
) VALUES (?, ?, ?, ?, ?, ?);
```

## 🛡️ Security Best Practices

### For Administrators

#### 1. Password Management
```
✓ Change default admin password immediately
✓ Use strong, unique passwords
✓ Enable two-factor authentication (if available)
✓ Never share passwords
✓ Store passwords securely (password manager)
✓ Change passwords every 90 days
```

#### 2. User Management
```
✓ Create individual accounts for each user
✓ Assign minimum necessary permissions
✓ Review user accounts monthly
✓ Deactivate accounts when users leave
✓ Never use generic accounts
✓ Monitor for suspicious activity
```

#### 3. Backup Security
```
✓ Encrypt backup files
✓ Store backups in secure location
✓ Test backup restoration regularly
✓ Keep multiple backup versions
✓ Store offsite backups
✓ Protect backup credentials
```

#### 4. System Updates
```
✓ Keep PHP updated
✓ Keep MySQL updated
✓ Update dependencies regularly
✓ Apply security patches promptly
✓ Test updates in staging first
✓ Review changelogs for security fixes
```

### For Users

#### 1. Password Guidelines
```
Good Password Example: P@ssw0rd123!MyG@t
Bad Password Examples: password, 123456, admin123

Tips:
- At least 12 characters
- Mix of character types
- Avoid personal information
- No dictionary words
- Use password manager
```

#### 2. Safe Browsing
```
✓ Always log out when done
✓ Don't save passwords in browser
✓ Use private/incognito mode on shared computers
✓ Don't click suspicious links
✓ Verify URL before entering credentials
✓ Report suspicious activity
```

#### 3. Data Handling
```
✓ Don't share sensitive information
✓ Verify recipient before exporting data
✓ Delete downloaded reports after use
✓ Don't email sensitive data unencrypted
✓ Follow data protection policies
```

## 🔐 HTTPS/SSL Configuration

### Why HTTPS is Required

1. **Encrypts data in transit**
2. **Prevents man-in-the-middle attacks**
3. **Builds user trust**
4. **SEO benefits**
5. **Compliance requirement**

### Obtaining SSL Certificate

#### Option 1: Let's Encrypt (Free)
```bash
# Install Certbot
sudo apt-get install certbot python3-certbot-apache

# Obtain certificate
sudo certbot --apache -d yourdomain.com

# Auto-renewal
sudo certbot renew --dry-run
```

#### Option 2: Commercial Certificate
1. Purchase from Certificate Authority
2. Generate CSR
3. Verify domain ownership
4. Install certificate

### Force HTTPS

Update `.htaccess`:
```apache
RewriteEngine On
RewriteCond %{HTTPS} off
RewriteRule ^(.*)$ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]
```

Update `config/config.php`:
```php
ini_set('session.cookie_secure', 1);  // Change 0 to 1
```

## 🚨 Security Incident Response

### If You Suspect a Breach

#### Immediate Actions
1. **Change all passwords immediately**
2. **Review access logs** for unauthorized access
3. **Check audit trail** for suspicious modifications
4. **Disable affected accounts**
5. **Notify system administrator**

#### Investigation Steps
```sql
-- Check recent failed logins
SELECT * FROM access_logs 
WHERE action = 'Login Failed' 
AND created_at > DATE_SUB(NOW(), INTERVAL 24 HOUR);

-- Check recent deletions
SELECT * FROM audit_trail 
WHERE action = 'DELETE' 
AND created_at > DATE_SUB(NOW(), INTERVAL 24 HOUR);

-- Check unusual activity times
SELECT * FROM access_logs 
WHERE HOUR(created_at) NOT BETWEEN 6 AND 22;
```

#### Recovery Steps
1. Restore from clean backup
2. Patch vulnerability
3. Change all passwords
4. Update security policies
5. Document incident
6. Notify affected parties if required

## 📋 Security Checklist

### Initial Setup
- [ ] Changed default admin password
- [ ] Deleted install.php
- [ ] Configured HTTPS/SSL
- [ ] Set proper file permissions
- [ ] Configured firewall
- [ ] Disabled unnecessary PHP functions
- [ ] Enabled error logging
- [ ] Disabled error display
- [ ] Configured secure session settings
- [ ] Set up automated backups

### Monthly Security Audit
- [ ] Review user accounts
- [ ] Check failed login attempts
- [ ] Review audit trail
- [ ] Check for unusual patterns
- [ ] Update passwords
- [ ] Review file permissions
- [ ] Check for updates
- [ ] Test backup restoration
- [ ] Review access logs
- [ ] Verify SSL certificate

### Quarterly Security Review
- [ ] Update all software
- [ ] Review security policies
- [ ] Conduct penetration testing
- [ ] Review user training
- [ ] Update documentation
- [ ] Review incident response plan
- [ ] Audit third-party dependencies
- [ ] Review firewall rules
- [ ] Check backup encryption
- [ ] Review compliance requirements

## 🔍 Security Testing

### Manual Testing

#### 1. Authentication Testing
```
Test Case: Login with wrong password
Expected: Login fails, attempt logged

Test Case: Login with correct password
Expected: Login succeeds, user redirected

Test Case: Access admin page as clerk
Expected: Access denied
```

#### 2. SQL Injection Testing
```
Test Case: Enter SQL in input fields
Input: ' OR '1'='1
Expected: Input sanitized, no SQL execution
```

#### 3. XSS Testing
```
Test Case: Enter script tag
Input: <script>alert('XSS')</script>
Expected: Output encoded, no script execution
```

#### 4. CSRF Testing
```
Test Case: Submit form without token
Expected: Request rejected

Test Case: Submit form with invalid token
Expected: Request rejected
```

### Automated Testing Tools

```bash
# SQL Injection Testing
sqlmap -u "http://yourdomain.com/login.php" --forms

# XSS Testing
xsser -u "http://yourdomain.com" --auto

# Security Scanning
nikto -h http://yourdomain.com

# SSL Testing
sslscan yourdomain.com
```

## 📜 Compliance & Regulations

### Data Protection
- Collect only necessary information
- Store data securely
- Implement access controls
- Maintain audit trails
- Enable data export
- Respect data retention policies
- Comply with privacy laws

### GDPR Compliance (if applicable)
- Obtain consent for data collection
- Provide data access rights
- Enable data deletion
- Implement data portability
- Maintain processing records
- Report breaches within 72 hours

### Industry Standards
- Follow OWASP Top 10 guidelines
- Implement defense in depth
- Use encryption for sensitive data
- Regular security assessments
- Incident response procedures

## 🆘 Emergency Contacts

```
Security Incident: [Contact System Administrator]
Password Reset: [Contact IT Support]
Data Breach: [Contact Management]
Technical Issues: [Contact Technical Support]
```

## 📚 Additional Resources

### Security References
- OWASP Top 10: https://owasp.org/Top10/
- PHP Security Guide: https://www.php.net/manual/en/security.php
- MySQL Security: https://dev.mysql.com/doc/refman/8.0/en/security.html

### Security Tools
- Burp Suite (vulnerability scanning)
- OWASP ZAP (security testing)
- Nmap (network scanning)
- Wireshark (network analysis)

## 📝 Security Update Log

Keep a log of security updates:

```
Date: YYYY-MM-DD
Update: [Description]
Performed by: [Name]
Verified by: [Name]
Status: [Complete/Pending]
Notes: [Additional information]
```

---

**Remember:** Security is an ongoing process, not a one-time setup. Regular reviews and updates are essential for maintaining a secure system.

**Report Security Issues:** If you discover a security vulnerability, report it immediately to your system administrator.
