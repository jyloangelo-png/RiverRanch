<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../classes/DatabaseBackup.php';

requireAdmin();

$page_title = 'Database Backup';
$current_page = 'backup';

$backup = new DatabaseBackup();
$message = '';
$error = '';

// Handle actions
if (isset($_GET['action'])) {
    $action = $_GET['action'];
    
    if ($action === 'create') {
        $result = $backup->createBackup();
        if ($result['success']) {
            $message = 'Backup created successfully! File: ' . $result['filename'] . ' (Size: ' . number_format($result['size'] / 1024, 2) . ' KB)';
        } else {
            $error = $result['message'];
        }
    } elseif ($action === 'download' && isset($_GET['file'])) {
        $filename = basename($_GET['file']);
        $backup->downloadBackup($filename);
        exit;
    } elseif ($action === 'delete' && isset($_GET['file'])) {
        $filename = basename($_GET['file']);
        $result = $backup->deleteBackup($filename);
        if ($result['success']) {
            $message = $result['message'];
        } else {
            $error = $result['message'];
        }
    }
}

$backups = $backup->getBackupList();

include __DIR__ . '/../includes/header.php';
?>

<?php if ($message): ?>
    <div class="alert alert-success alert-dismissible">
        <?php echo htmlspecialchars($message); ?>
        <button type="button" class="close">&times;</button>
    </div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="alert alert-danger alert-dismissible">
        <?php echo htmlspecialchars($error); ?>
        <button type="button" class="close">&times;</button>
    </div>
<?php endif; ?>

<div class="page-header">
    <h2><i class="fas fa-database"></i> Database Backup</h2>
    <a href="?action=create" class="btn btn-primary" onclick="return confirm('Create a new database backup?')">
        <i class="fas fa-plus"></i> Create New Backup
    </a>
</div>

<div class="info-box mb-4">
    <h4><i class="fas fa-info-circle"></i> Backup Information</h4>
    <ul>
        <li>Backups are stored in: <code><?php echo BACKUP_PATH; ?></code></li>
        <li>Regular backups are recommended before major updates or data changes</li>
        <li>Backup files contain all database structure and data</li>
        <li>Keep backup files in a secure location</li>
    </ul>
</div>

<!-- Backups Table -->
<div class="table-responsive">
    <table class="table">
        <thead>
            <tr>
                <th>Filename</th>
                <th>Date Created</th>
                <th>File Size</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if (count($backups) > 0): ?>
                <?php foreach ($backups as $bkp): ?>
                    <tr>
                        <td><code><?php echo htmlspecialchars($bkp['filename']); ?></code></td>
                        <td><?php echo date('M d, Y h:i:s A', strtotime($bkp['date'])); ?></td>
                        <td><?php echo number_format($bkp['size'] / 1024, 2); ?> KB</td>
                        <td>
                            <a href="?action=download&file=<?php echo urlencode($bkp['filename']); ?>" 
                               class="btn btn-sm btn-success">
                                <i class="fas fa-download"></i> Download
                            </a>
                            <a href="?action=delete&file=<?php echo urlencode($bkp['filename']); ?>" 
                               class="btn btn-sm btn-danger"
                               onclick="return confirm('Are you sure you want to delete this backup?')">
                                <i class="fas fa-trash"></i> Delete
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="4" class="text-center">No backups found. Create your first backup now.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<div class="backup-instructions">
    <h3><i class="fas fa-question-circle"></i> How to Restore a Backup</h3>
    <ol>
        <li>Download the backup file you want to restore</li>
        <li>Access phpMyAdmin or MySQL command line</li>
        <li>Select the <code>guest_logging_system</code> database</li>
        <li>Click on "Import" tab</li>
        <li>Choose the downloaded SQL file</li>
        <li>Click "Go" to execute the restoration</li>
    </ol>
    
    <div class="alert alert-warning">
        <strong>Warning:</strong> Restoring a backup will overwrite all current data. Make sure to create a current backup before restoring an old one.
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
