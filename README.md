# Guest Logging System

A secure, responsive web application for guest logging and booking management with comprehensive features including guest registration, booking tracking, payment management, reporting, and admin controls.

## 📋 Features

### Guest Management
- ✅ Add new guests with validation (Full Name, Address, Contact Number)
- ✅ Search guests by name, contact, or address (partial matches)
- ✅ Paginated guest list with view/edit/delete functionality
- ✅ Server-side validation for required fields and phone format
- ✅ Track guest visit history and frequency

### Booking & Payment System
- ✅ Create bookings with guest selection
- ✅ Multiple payment methods: Cash, GCash, PayMaya
- ✅ Package rates: Morning (₱75), Overnight (₱120)
- ✅ Payment status tracking (Paid, Pending, Cancelled)
- ✅ Reference ID recording for digital payments
- ✅ Check-in/Check-out time logging

### Reports & Analytics
- ✅ Daily guest arrivals log
- ✅ Daily collection reports (sum by date and payment method)
- ✅ Booking summary (counts by package and payment status)
- ✅ Frequent guests list (by number of visits in period)
- ✅ Revenue summary with breakdown by payment method
- ✅ Package performance analytics

### Admin Controls
- ✅ Secure admin authentication (login/logout)
- ✅ Role-based access control (Admin and Clerk roles)
- ✅ User management (add/edit/delete users)
- ✅ Package rate management (add/edit/delete rates)
- ✅ Password reset functionality

### Export & Backup
- ✅ Export reports to PDF format
- ✅ Export reports to Excel (XLSX) format
- ✅ Database backup (downloadable SQL dump)
- ✅ Backup management (create, download, delete)

### Security & Compliance
- ✅ HTTPS support (required in production)
- ✅ SQL injection prevention using PDO prepared statements
- ✅ CSRF protection on all forms
- ✅ Server-side input validation and sanitization
- ✅ Secure password hashing (bcrypt)
- ✅ Session security with httponly cookies
- ✅ Comprehensive audit trail for all critical actions
- ✅ Access logs with IP and user agent tracking
- ✅ XSS protection

## 🛠️ Technology Stack

- **Backend:** PHP 7.4+
- **Database:** MySQL 5.7+ / MariaDB 10.3+
- **Frontend:** HTML5, CSS3, JavaScript (ES6+)
- **Libraries:**
  - DomPDF (PDF generation)
  - PhpSpreadsheet (Excel export)
  - Font Awesome (icons)
- **Server:** Apache 2.4+ with mod_rewrite

## 📦 Installation

### Prerequisites

1. **Web Server:**
   - XAMPP, WAMP, or LAMP stack
   - Apache 2.4+ with mod_rewrite enabled
   - PHP 7.4 or higher
   - MySQL 5.7+ or MariaDB 10.3+

2. **PHP Extensions:**
   - PDO
   - PDO_MySQL
   - mbstring
   - json
   - openssl

3. **Composer** (for dependency management)

### Installation Steps

1. **Clone or Download the Project**
   ```bash
   cd C:\xampp\htdocs
   # Or download and extract to this directory
   ```

2. **Install Dependencies**
   ```bash
   cd RRlog_system
   composer install
   ```

3. **Configure Database**
   - Edit `config/database.php` if needed
   - Default settings:
     - Host: localhost
     - Database: guest_logging_system
     - Username: root
     - Password: (empty)

4. **Run the Installer**
   - Open your browser and navigate to:
     ```
     http://localhost/RRlog_system/install.php
     ```
   - Click "Install Database" button
   - Follow the on-screen instructions
   - **IMPORTANT:** Delete `install.php` after installation!

5. **Login**
   - Navigate to: `http://localhost/RRlog_system`
   - Default credentials:
     - Username: `admin`
     - Password: `admin123`
   - **Change the password immediately after first login!**

## 🚀 Usage

### For Clerks

1. **Guest Management**
   - Navigate to "Guests" menu
   - Click "Add New Guest" to register
   - Use search bar to find existing guests
   - View/Edit guest information as needed

2. **Booking Management**
   - Navigate to "Bookings" menu
   - Click "Add New Booking"
   - Search and select guest
   - Choose package (Morning/Overnight)
   - Select payment method
   - Enter payment details
   - Save booking

3. **View Reports**
   - Navigate to "Reports" menu
   - Select date range
   - View different report types
   - Export to PDF or Excel if needed

### For Administrators

All clerk features plus:

1. **User Management**
   - Navigate to Admin → Users
   - Add new users (Admin or Clerk)
   - Edit user roles and status
   - Reset user passwords
   - Delete users (except own account)

2. **Package Management**
   - Navigate to Admin → Packages
   - Add new package rates
   - Edit existing rates
   - Activate/Deactivate packages
   - Delete unused packages

3. **Audit Trail**
   - Navigate to Admin → Audit Trail
   - View all system actions
   - Filter by user, action, table, date
   - Review changes made to records

4. **Database Backup**
   - Navigate to Admin → Backup
   - Create new backup
   - Download existing backups
   - Manage backup files

## 📊 Database Structure

### Main Tables

- **users** - System users with authentication
- **guests** - Guest information and contact details
- **package_rates** - Booking package rates
- **bookings** - Booking records with payment details
- **audit_trail** - System audit logs
- **access_logs** - User access logs

See `database/schema.sql` for complete structure.

## 🔒 Security Features

1. **Authentication & Authorization**
   - Secure login system
   - Role-based access control
   - Session management
   - Password hashing (bcrypt)

2. **Input Validation**
   - Server-side validation
   - SQL injection prevention
   - XSS protection
   - CSRF tokens on all forms

3. **Audit & Logging**
   - Complete audit trail
   - Access logs with IP tracking
   - User action tracking
   - Data change history

4. **Data Protection**
   - Prepared statements (PDO)
   - Input sanitization
   - Secure file permissions
   - HTTPS support

## 📱 Responsive Design

The system is fully responsive and works on:
- Desktop computers
- Tablets
- Mobile phones

## 🌐 SEO & Accessibility

To make the system searchable on the internet:

1. **Use a proper domain name**
   - Register a domain (e.g., yourcompany.com)
   - Point it to your server

2. **Enable HTTPS**
   - Install SSL certificate
   - Update `.htaccess` to force HTTPS

3. **Configure robots.txt**
   - Create `/robots.txt` file
   - Allow/disallow pages as needed

4. **Add meta tags**
   - Update page titles
   - Add meta descriptions
   - Include keywords

5. **Submit to search engines**
   - Google Search Console
   - Bing Webmaster Tools

**Note:** For security reasons, it's recommended to keep the admin panel behind authentication and not index sensitive pages.

## 🐛 Troubleshooting

### Common Issues

1. **Database Connection Error**
   - Check MySQL service is running
   - Verify database credentials in `config/database.php`
   - Ensure database exists

2. **Permission Denied**
   - Check folder permissions for `backups/` and `uploads/`
   - Set permissions: `chmod 755` for directories

3. **Session Issues**
   - Clear browser cookies
   - Check PHP session configuration
   - Verify session directory permissions

4. **Export Not Working**
   - Run `composer install` to install dependencies
   - Check PHP memory limit
   - Verify write permissions

## 📞 Support

For issues and questions:
- Check the documentation files
- Review error logs
- Contact system administrator

## 📝 License

This project is proprietary software. All rights reserved.

## 👥 Credits

Developed for secure guest logging and booking management.

---

**Version:** 1.0.0  
**Last Updated:** 2024
