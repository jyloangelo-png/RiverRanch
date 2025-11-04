<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title ?? APP_NAME; ?></title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="wrapper">
        <!-- Sidebar -->
        <aside class="sidebar">
            <div class="sidebar-header">
                <h3><?php echo APP_NAME; ?></h3>
            </div>
            
            <nav class="sidebar-nav">
                <ul>
                    <li>
                        <a href="<?php echo BASE_URL; ?>dashboard.php" class="<?php echo ($current_page ?? '') === 'dashboard' ? 'active' : ''; ?>">
                            <i class="fas fa-dashboard"></i> Dashboard
                        </a>
                    </li>
                    <li>
                        <a href="<?php echo BASE_URL; ?>guests.php" class="<?php echo ($current_page ?? '') === 'guests' ? 'active' : ''; ?>">
                            <i class="fas fa-users"></i> Guests
                        </a>
                    </li>
                    <li>
                        <a href="<?php echo BASE_URL; ?>bookings.php" class="<?php echo ($current_page ?? '') === 'bookings' ? 'active' : ''; ?>">
                            <i class="fas fa-calendar-check"></i> Bookings
                        </a>
                    </li>
                    <li>
                        <a href="<?php echo BASE_URL; ?>reports.php" class="<?php echo ($current_page ?? '') === 'reports' ? 'active' : ''; ?>">
                            <i class="fas fa-chart-line"></i> Reports
                        </a>
                    </li>
                    <?php if (isAdmin()): ?>
                    <li class="sidebar-divider"></li>
                    <li>
                        <a href="<?php echo BASE_URL; ?>admin/users.php" class="<?php echo ($current_page ?? '') === 'users' ? 'active' : ''; ?>">
                            <i class="fas fa-user-shield"></i> Users
                        </a>
                    </li>
                    <li>
                        <a href="<?php echo BASE_URL; ?>admin/packages.php" class="<?php echo ($current_page ?? '') === 'packages' ? 'active' : ''; ?>">
                            <i class="fas fa-box"></i> Packages
                        </a>
                    </li>
                    <li>
                        <a href="<?php echo BASE_URL; ?>admin/audit-trail.php" class="<?php echo ($current_page ?? '') === 'audit' ? 'active' : ''; ?>">
                            <i class="fas fa-history"></i> Audit Trail
                        </a>
                    </li>
                    <li>
                        <a href="<?php echo BASE_URL; ?>admin/backup.php" class="<?php echo ($current_page ?? '') === 'backup' ? 'active' : ''; ?>">
                            <i class="fas fa-database"></i> Backup
                        </a>
                    </li>
                    <?php endif; ?>
                </ul>
            </nav>
        </aside>
        
        <!-- Main Content -->
        <div class="main-content">
            <!-- Top Navigation -->
            <header class="top-nav">
                <div class="nav-left">
                    <button class="sidebar-toggle" id="sidebarToggle">
                        <i class="fas fa-bars"></i>
                    </button>
                    <h2 class="page-title"><?php echo $page_title ?? 'Dashboard'; ?></h2>
                </div>
                
                <div class="nav-right">
                    <div class="user-info">
                        <span class="user-name"><?php echo htmlspecialchars($_SESSION['full_name'] ?? 'User'); ?></span>
                        <span class="user-role">(<?php echo htmlspecialchars($_SESSION['role'] ?? 'User'); ?>)</span>
                    </div>
                    <a href="<?php echo BASE_URL; ?>logout.php" class="btn btn-sm btn-danger">
                        <i class="fas fa-sign-out-alt"></i> Logout
                    </a>
                </div>
            </header>
            
            <!-- Page Content -->
            <div class="page-content">
