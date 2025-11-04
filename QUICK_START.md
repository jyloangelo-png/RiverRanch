# Quick Start Guide - Guest Logging System

Get up and running in 5 minutes!

## 🚀 Installation (Development Environment)

### Step 1: Requirements Check
- ✅ XAMPP installed
- ✅ Apache and MySQL running
- ✅ Composer installed

### Step 2: Install Dependencies
```bash
cd C:\xampp\htdocs\RRlog_system
composer install
```

### Step 3: Run Installer
1. Open browser: `http://localhost/RRlog_system/install.php`
2. Click "Install Database"
3. Wait for completion
4. **Delete install.php**

### Step 4: Login
- URL: `http://localhost/RRlog_system`
- Username: `admin`
- Password: `admin123`
- **Change password immediately!**

## 📝 First Steps After Login

### 1. Change Admin Password
- Click your name (top right)
- Select "Change Password"
- Enter new secure password

### 2. Add a New User
- Go to Admin → Users
- Click "Add New User"
- Fill in details
- Assign role (Admin/Clerk)
- Save

### 3. Configure Package Rates
- Go to Admin → Packages
- Edit existing rates or add new ones
- Morning rate: ₱75 (default)
- Overnight rate: ₱120 (default)

### 4. Add Your First Guest
- Go to Guests
- Click "Add New Guest"
- Enter: Full Name, Address, Contact
- Format phone: +639XXXXXXXXX or 09XXXXXXXXX
- Save

### 5. Create a Booking
- Go to Bookings
- Click "Add New Booking"
- Search and select guest
- Choose package
- Select payment method (Cash/GCash/PayMaya)
- Enter amount and details
- Save

### 6. View Reports
- Go to Reports
- Select date range
- View different report types:
  - Daily Arrivals
  - Collections
  - Booking Summary
  - Frequent Guests
  - Revenue Summary
- Export to PDF or Excel

## 🎯 Common Tasks

### Add Guest
`Guests → Add New Guest → Fill Form → Save`

### Create Booking
`Bookings → Add New Booking → Select Guest → Choose Package → Enter Payment → Save`

### Generate Report
`Reports → Select Date Range → Choose Report Type → Export`

### Create Backup
`Admin → Backup → Create New Backup → Download`

### Add User
`Admin → Users → Add New User → Assign Role → Save`

## 🔐 Security Reminder

✅ **Do This:**
- Change default password
- Delete install.php
- Use strong passwords
- Enable HTTPS in production
- Regular backups
- Log out when done

❌ **Don't Do This:**
- Share passwords
- Leave install.php
- Use default credentials
- Skip backups
- Stay logged in on shared PCs

## 📱 Quick Reference

### User Roles

**Admin:**
- All clerk permissions
- User management
- Package management
- Audit trail access
- Backup management

**Clerk:**
- Guest management
- Booking management
- View reports
- Export reports

### Payment Methods
- **Cash** - Physical payment
- **GCash** - E-wallet (requires reference ID)
- **PayMaya** - E-wallet (requires reference ID)

### Package Rates
- **Morning** - ₱75
- **Overnight** - ₱120
- *Customizable by admin*

## 🆘 Need Help?

### Documentation
- `README.md` - Complete documentation
- `DEPLOYMENT.md` - Deployment guide
- `MAINTENANCE.md` - Maintenance guide
- `SECURITY.md` - Security guidelines

### Troubleshooting
1. Check error logs
2. Review documentation
3. Contact administrator

## 📞 Support

For technical support, contact your system administrator.

---

**Remember:** This is a development setup. For production deployment, see `DEPLOYMENT.md`.
