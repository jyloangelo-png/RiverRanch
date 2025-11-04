<?php
require_once 'config/config.php';
require_once 'classes/Report.php';

requireLogin();

$page_title = 'Dashboard';
$current_page = 'dashboard';

$report = new Report();
$stats = $report->getDashboardStats();

include 'includes/header.php';
?>

<div class="dashboard-stats">
    <div class="stat-card">
        <div class="stat-icon bg-primary">
            <i class="fas fa-users"></i>
        </div>
        <div class="stat-details">
            <h3><?php echo number_format($stats['total_guests'] ?? 0); ?></h3>
            <p>Total Guests</p>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon bg-success">
            <i class="fas fa-calendar-check"></i>
        </div>
        <div class="stat-details">
            <h3><?php echo number_format($stats['today_bookings'] ?? 0); ?></h3>
            <p>Today's Bookings</p>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon bg-warning">
            <i class="fas fa-calendar"></i>
        </div>
        <div class="stat-details">
            <h3><?php echo number_format($stats['month_bookings'] ?? 0); ?></h3>
            <p>This Month</p>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon bg-info">
            <i class="fas fa-peso-sign"></i>
        </div>
        <div class="stat-details">
            <h3>₱<?php echo number_format($stats['today_revenue'] ?? 0, 2); ?></h3>
            <p>Today's Revenue</p>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon bg-success-dark">
            <i class="fas fa-money-bill-wave"></i>
        </div>
        <div class="stat-details">
            <h3>₱<?php echo number_format($stats['month_revenue'] ?? 0, 2); ?></h3>
            <p>Month Revenue</p>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon bg-danger">
            <i class="fas fa-clock"></i>
        </div>
        <div class="stat-details">
            <h3><?php echo number_format($stats['pending_payments'] ?? 0); ?></h3>
            <p>Pending Payments</p>
        </div>
    </div>
</div>

<div class="dashboard-grid">
    <div class="dashboard-section">
        <h3><i class="fas fa-info-circle"></i> Quick Actions</h3>
        <div class="quick-actions">
            <a href="guests.php?action=add" class="action-btn">
                <i class="fas fa-user-plus"></i>
                <span>Add New Guest</span>
            </a>
            <a href="bookings.php?action=add" class="action-btn">
                <i class="fas fa-calendar-plus"></i>
                <span>New Booking</span>
            </a>
            <a href="reports.php" class="action-btn">
                <i class="fas fa-file-alt"></i>
                <span>View Reports</span>
            </a>
            <?php if (isAdmin()): ?>
            <a href="admin/backup.php?action=create" class="action-btn">
                <i class="fas fa-database"></i>
                <span>Backup Database</span>
            </a>
            <?php endif; ?>
        </div>
    </div>
    
    <div class="dashboard-section">
        <h3><i class="fas fa-box"></i> Package Rates</h3>
        <div class="package-rates-list">
            <div class="rate-item">
                <span class="rate-name">Morning</span>
                <span class="rate-price">₱<?php echo number_format(RATE_MORNING, 2); ?></span>
            </div>
            <div class="rate-item">
                <span class="rate-name">Overnight</span>
                <span class="rate-price">₱<?php echo number_format(RATE_OVERNIGHT, 2); ?></span>
            </div>
        </div>
        <?php if (isAdmin()): ?>
        <a href="admin/packages.php" class="btn btn-sm btn-primary mt-3">Manage Packages</a>
        <?php endif; ?>
    </div>
</div>

<div class="dashboard-info">
    <div class="info-box">
        <h4><i class="fas fa-info-circle"></i> System Information</h4>
        <ul>
            <li><strong>Version:</strong> <?php echo APP_VERSION; ?></li>
            <li><strong>Logged in as:</strong> <?php echo htmlspecialchars($_SESSION['full_name']); ?> (<?php echo htmlspecialchars($_SESSION['role']); ?>)</li>
            <li><strong>Date:</strong> <?php echo date('F d, Y'); ?></li>
            <li><strong>Time:</strong> <span id="current-time"><?php echo date('h:i:s A'); ?></span></li>
        </ul>
    </div>
</div>

<script>
// Update clock every second
setInterval(function() {
    const now = new Date();
    const timeStr = now.toLocaleTimeString('en-US', { hour12: true });
    document.getElementById('current-time').textContent = timeStr;
}, 1000);
</script>

<?php include 'includes/footer.php'; ?>
