<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../classes/AuditTrail.php';

requireAdmin();

$page_title = 'Audit Trail';
$current_page = 'audit';

$audit = new AuditTrail();

// Get filters
$filters = [];
if (!empty($_GET['user_id'])) {
    $filters['user_id'] = intval($_GET['user_id']);
}
if (!empty($_GET['action'])) {
    $filters['action'] = $_GET['action'];
}
if (!empty($_GET['table_name'])) {
    $filters['table_name'] = $_GET['table_name'];
}
if (!empty($_GET['date_from'])) {
    $filters['date_from'] = $_GET['date_from'];
}
if (!empty($_GET['date_to'])) {
    $filters['date_to'] = $_GET['date_to'];
}

$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$limit = 50;
$offset = ($page - 1) * $limit;

$logs = $audit->getLogs($filters, $limit, $offset);
$total_records = $audit->getCount($filters);
$total_pages = ceil($total_records / $limit);

include __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <h2><i class="fas fa-history"></i> Audit Trail</h2>
</div>

<!-- Filter Bar -->
<div class="filter-bar">
    <form method="GET" action="" class="filter-form">
        <div class="form-group">
            <label>Action</label>
            <select name="action" class="form-control">
                <option value="">All</option>
                <option value="CREATE" <?php echo ($_GET['action'] ?? '') === 'CREATE' ? 'selected' : ''; ?>>CREATE</option>
                <option value="UPDATE" <?php echo ($_GET['action'] ?? '') === 'UPDATE' ? 'selected' : ''; ?>>UPDATE</option>
                <option value="DELETE" <?php echo ($_GET['action'] ?? '') === 'DELETE' ? 'selected' : ''; ?>>DELETE</option>
            </select>
        </div>
        <div class="form-group">
            <label>Table</label>
            <select name="table_name" class="form-control">
                <option value="">All</option>
                <option value="guests" <?php echo ($_GET['table_name'] ?? '') === 'guests' ? 'selected' : ''; ?>>Guests</option>
                <option value="bookings" <?php echo ($_GET['table_name'] ?? '') === 'bookings' ? 'selected' : ''; ?>>Bookings</option>
                <option value="users" <?php echo ($_GET['table_name'] ?? '') === 'users' ? 'selected' : ''; ?>>Users</option>
                <option value="package_rates" <?php echo ($_GET['table_name'] ?? '') === 'package_rates' ? 'selected' : ''; ?>>Package Rates</option>
            </select>
        </div>
        <div class="form-group">
            <label>Date From</label>
            <input type="date" name="date_from" value="<?php echo $_GET['date_from'] ?? ''; ?>" class="form-control">
        </div>
        <div class="form-group">
            <label>Date To</label>
            <input type="date" name="date_to" value="<?php echo $_GET['date_to'] ?? ''; ?>" class="form-control">
        </div>
        <div class="form-group">
            <button type="submit" class="btn btn-primary"><i class="fas fa-filter"></i> Filter</button>
            <a href="audit-trail.php" class="btn btn-secondary"><i class="fas fa-times"></i> Clear</a>
        </div>
    </form>
</div>

<!-- Audit Logs Table -->
<div class="table-responsive">
    <table class="table table-sm">
        <thead>
            <tr>
                <th>ID</th>
                <th>Date/Time</th>
                <th>User</th>
                <th>Action</th>
                <th>Table</th>
                <th>Record ID</th>
                <th>IP Address</th>
                <th>Details</th>
            </tr>
        </thead>
        <tbody>
            <?php if (count($logs) > 0): ?>
                <?php foreach ($logs as $log): ?>
                    <tr>
                        <td><?php echo $log['id']; ?></td>
                        <td><?php echo date('M d, Y h:i:s A', strtotime($log['created_at'])); ?></td>
                        <td><?php echo htmlspecialchars($log['username'] ?? 'Unknown'); ?></td>
                        <td>
                            <span class="badge badge-<?php 
                                echo $log['action'] === 'CREATE' ? 'success' : 
                                    ($log['action'] === 'UPDATE' ? 'warning' : 'danger'); 
                            ?>">
                                <?php echo $log['action']; ?>
                            </span>
                        </td>
                        <td><?php echo htmlspecialchars($log['table_name']); ?></td>
                        <td><?php echo $log['record_id']; ?></td>
                        <td><?php echo htmlspecialchars($log['ip_address']); ?></td>
                        <td>
                            <button class="btn btn-sm btn-info" onclick="viewDetails(<?php echo $log['id']; ?>)">
                                <i class="fas fa-eye"></i> View
                            </button>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="8" class="text-center">No audit logs found.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<!-- Pagination -->
<?php if ($total_pages > 1): ?>
<div class="pagination">
    <?php 
    $query_params = $_GET;
    unset($query_params['page']);
    $query_string = http_build_query($query_params);
    ?>
    <?php if ($page > 1): ?>
        <a href="?page=<?php echo $page - 1; ?>&<?php echo $query_string; ?>" class="btn btn-sm btn-secondary">Previous</a>
    <?php endif; ?>
    
    <span class="pagination-info">Page <?php echo $page; ?> of <?php echo $total_pages; ?></span>
    
    <?php if ($page < $total_pages): ?>
        <a href="?page=<?php echo $page + 1; ?>&<?php echo $query_string; ?>" class="btn btn-sm btn-secondary">Next</a>
    <?php endif; ?>
</div>
<?php endif; ?>

<!-- Details Modal -->
<div id="detailsModal" class="modal">
    <div class="modal-content modal-large">
        <div class="modal-header">
            <h3>Audit Log Details</h3>
            <span class="close" onclick="closeModal()">&times;</span>
        </div>
        <div id="detailsContent"></div>
    </div>
</div>

<script>
function viewDetails(id) {
    const log = <?php echo json_encode($logs); ?>.find(l => l.id === id);
    if (log) {
        let html = '<div class="audit-details">';
        html += '<p><strong>ID:</strong> ' + log.id + '</p>';
        html += '<p><strong>Date/Time:</strong> ' + new Date(log.created_at).toLocaleString() + '</p>';
        html += '<p><strong>User:</strong> ' + (log.full_name || 'Unknown') + ' (' + (log.username || 'N/A') + ')</p>';
        html += '<p><strong>Action:</strong> ' + log.action + '</p>';
        html += '<p><strong>Table:</strong> ' + log.table_name + '</p>';
        html += '<p><strong>Record ID:</strong> ' + log.record_id + '</p>';
        html += '<p><strong>IP Address:</strong> ' + log.ip_address + '</p>';
        html += '<p><strong>User Agent:</strong> ' + (log.user_agent || 'N/A') + '</p>';
        
        if (log.old_values) {
            html += '<h4>Old Values:</h4>';
            html += '<pre>' + JSON.stringify(JSON.parse(log.old_values), null, 2) + '</pre>';
        }
        
        if (log.new_values) {
            html += '<h4>New Values:</h4>';
            html += '<pre>' + JSON.stringify(JSON.parse(log.new_values), null, 2) + '</pre>';
        }
        
        html += '</div>';
        
        document.getElementById('detailsContent').innerHTML = html;
        document.getElementById('detailsModal').style.display = 'block';
    }
}

function closeModal() {
    document.getElementById('detailsModal').style.display = 'none';
}

window.onclick = function(event) {
    const modal = document.getElementById('detailsModal');
    if (event.target == modal) {
        closeModal();
    }
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
