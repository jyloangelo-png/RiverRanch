<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../classes/PackageRate.php';

requireAdmin();

$page_title = 'Package Rate Management';
$current_page = 'packages';

$packageObj = new PackageRate();
$message = '';
$error = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request. Please try again.';
    } else {
        $action = $_POST['action'] ?? '';
        
        if ($action === 'add' || $action === 'edit') {
            $data = [
                'package_name' => sanitizeInput($_POST['package_name']),
                'rate' => floatval($_POST['rate']),
                'description' => sanitizeInput($_POST['description']),
                'status' => $_POST['status']
            ];
            
            if (empty($data['package_name']) || $data['rate'] <= 0) {
                $error = 'Package name and valid rate are required.';
            } else {
                if ($action === 'add') {
                    $result = $packageObj->create($data, $_SESSION['user_id']);
                } else {
                    $package_id = intval($_POST['package_id']);
                    $result = $packageObj->update($package_id, $data, $_SESSION['user_id']);
                }
                
                if ($result['success']) {
                    $message = $result['message'];
                } else {
                    $error = $result['message'];
                }
            }
        } elseif ($action === 'delete') {
            $package_id = intval($_POST['package_id']);
            $result = $packageObj->delete($package_id, $_SESSION['user_id']);
            if ($result['success']) {
                $message = $result['message'];
            } else {
                $error = $result['message'];
            }
        }
    }
}

$packages = $packageObj->getAll();

$csrf_token = generateCSRFToken();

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
    <h2><i class="fas fa-box"></i> Package Rate Management</h2>
    <button class="btn btn-primary" onclick="showAddModal()">
        <i class="fas fa-plus"></i> Add New Package
    </button>
</div>

<div class="table-responsive">
    <table class="table">
        <thead>
            <tr>
                <th>ID</th>
                <th>Package Name</th>
                <th>Rate</th>
                <th>Description</th>
                <th>Status</th>
                <th>Created</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($packages as $pkg): ?>
                <tr>
                    <td><?php echo $pkg['id']; ?></td>
                    <td><strong><?php echo htmlspecialchars($pkg['package_name']); ?></strong></td>
                    <td><span class="rate-badge">₱<?php echo number_format($pkg['rate'], 2); ?></span></td>
                    <td><?php echo htmlspecialchars($pkg['description'] ?? 'N/A'); ?></td>
                    <td><span class="badge badge-<?php echo $pkg['status'] === 'Active' ? 'success' : 'secondary'; ?>">
                        <?php echo $pkg['status']; ?>
                    </span></td>
                    <td><?php echo date('M d, Y', strtotime($pkg['created_at'])); ?></td>
                    <td>
                        <button class="btn btn-sm btn-warning" onclick="editPackage(<?php echo $pkg['id']; ?>)">
                            <i class="fas fa-edit"></i>
                        </button>
                        <button class="btn btn-sm btn-danger" onclick="deletePackage(<?php echo $pkg['id']; ?>, '<?php echo htmlspecialchars($pkg['package_name']); ?>')">
                            <i class="fas fa-trash"></i>
                        </button>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<!-- Add/Edit Package Modal -->
<div id="packageModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3 id="modalTitle">Add New Package</h3>
            <span class="close" onclick="closeModal()">&times;</span>
        </div>
        <form method="POST" action="" id="packageForm">
            <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
            <input type="hidden" name="action" id="formAction" value="add">
            <input type="hidden" name="package_id" id="packageId">
            
            <div class="form-group">
                <label for="package_name">Package Name <span class="required">*</span></label>
                <input type="text" id="package_name" name="package_name" class="form-control" required>
            </div>
            
            <div class="form-group">
                <label for="rate">Rate (₱) <span class="required">*</span></label>
                <input type="number" id="rate" name="rate" class="form-control" step="0.01" min="0" required>
            </div>
            
            <div class="form-group">
                <label for="description">Description</label>
                <textarea id="description" name="description" class="form-control" rows="3"></textarea>
            </div>
            
            <div class="form-group">
                <label for="status">Status <span class="required">*</span></label>
                <select id="status" name="status" class="form-control" required>
                    <option value="Active">Active</option>
                    <option value="Inactive">Inactive</option>
                </select>
            </div>
            
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal()">Cancel</button>
                <button type="submit" class="btn btn-primary">Save Package</button>
            </div>
        </form>
    </div>
</div>

<script>
function showAddModal() {
    document.getElementById('modalTitle').textContent = 'Add New Package';
    document.getElementById('formAction').value = 'add';
    document.getElementById('packageForm').reset();
    document.getElementById('packageModal').style.display = 'block';
}

function editPackage(id) {
    fetch('../api/packages.php?id=' + id)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const pkg = data.package;
                document.getElementById('modalTitle').textContent = 'Edit Package';
                document.getElementById('formAction').value = 'edit';
                document.getElementById('packageId').value = pkg.id;
                document.getElementById('package_name').value = pkg.package_name;
                document.getElementById('rate').value = pkg.rate;
                document.getElementById('description').value = pkg.description || '';
                document.getElementById('status').value = pkg.status;
                document.getElementById('packageModal').style.display = 'block';
            }
        });
}

function deletePackage(id, name) {
    if (confirm('Are you sure you want to delete package "' + name + '"?\nNote: Packages with existing bookings cannot be deleted.')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = `
            <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="package_id" value="${id}">
        `;
        document.body.appendChild(form);
        form.submit();
    }
}

function closeModal() {
    document.getElementById('packageModal').style.display = 'none';
}

window.onclick = function(event) {
    const modal = document.getElementById('packageModal');
    if (event.target == modal) {
        closeModal();
    }
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
