<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../classes/User.php';

requireAdmin();

$page_title = 'User Management';
$current_page = 'users';

$userObj = new User();
$message = '';
$error = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request. Please try again.';
    } else {
        $action = $_POST['action'] ?? '';
        
        if ($action === 'add') {
            $data = [
                'username' => sanitizeInput($_POST['username']),
                'password' => $_POST['password'],
                'full_name' => sanitizeInput($_POST['full_name']),
                'email' => sanitizeInput($_POST['email']),
                'role' => $_POST['role'],
                'status' => $_POST['status']
            ];
            
            if (empty($data['username']) || empty($data['password']) || empty($data['full_name'])) {
                $error = 'Username, password, and full name are required.';
            } elseif (strlen($data['password']) < 6) {
                $error = 'Password must be at least 6 characters long.';
            } else {
                $result = $userObj->create($data, $_SESSION['user_id']);
                if ($result['success']) {
                    $message = $result['message'];
                } else {
                    $error = $result['message'];
                }
            }
        } elseif ($action === 'edit') {
            $user_id = intval($_POST['user_id']);
            $data = [
                'full_name' => sanitizeInput($_POST['full_name']),
                'email' => sanitizeInput($_POST['email']),
                'role' => $_POST['role'],
                'status' => $_POST['status']
            ];
            
            $result = $userObj->update($user_id, $data, $_SESSION['user_id']);
            if ($result['success']) {
                $message = $result['message'];
            } else {
                $error = $result['message'];
            }
        } elseif ($action === 'reset_password') {
            $user_id = intval($_POST['user_id']);
            $new_password = $_POST['new_password'];
            
            if (strlen($new_password) < 6) {
                $error = 'Password must be at least 6 characters long.';
            } else {
                $result = $userObj->resetPassword($user_id, $new_password, $_SESSION['user_id']);
                if ($result['success']) {
                    $message = $result['message'];
                } else {
                    $error = $result['message'];
                }
            }
        } elseif ($action === 'delete') {
            $user_id = intval($_POST['user_id']);
            $result = $userObj->delete($user_id, $_SESSION['user_id']);
            if ($result['success']) {
                $message = $result['message'];
            } else {
                $error = $result['message'];
            }
        }
    }
}

$users = $userObj->getAll();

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
    <h2><i class="fas fa-user-shield"></i> User Management</h2>
    <button class="btn btn-primary" onclick="showAddModal()">
        <i class="fas fa-user-plus"></i> Add New User
    </button>
</div>

<div class="table-responsive">
    <table class="table">
        <thead>
            <tr>
                <th>ID</th>
                <th>Username</th>
                <th>Full Name</th>
                <th>Email</th>
                <th>Role</th>
                <th>Status</th>
                <th>Last Login</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($users as $user): ?>
                <tr>
                    <td><?php echo $user['id']; ?></td>
                    <td><?php echo htmlspecialchars($user['username']); ?></td>
                    <td><?php echo htmlspecialchars($user['full_name']); ?></td>
                    <td><?php echo htmlspecialchars($user['email'] ?? 'N/A'); ?></td>
                    <td><span class="badge badge-<?php echo $user['role'] === 'Admin' ? 'danger' : 'info'; ?>">
                        <?php echo $user['role']; ?>
                    </span></td>
                    <td><span class="badge badge-<?php echo $user['status'] === 'Active' ? 'success' : 'secondary'; ?>">
                        <?php echo $user['status']; ?>
                    </span></td>
                    <td><?php echo $user['last_login'] ? date('M d, Y h:i A', strtotime($user['last_login'])) : 'Never'; ?></td>
                    <td>
                        <button class="btn btn-sm btn-warning" onclick="editUser(<?php echo $user['id']; ?>)">
                            <i class="fas fa-edit"></i>
                        </button>
                        <button class="btn btn-sm btn-info" onclick="showResetPassword(<?php echo $user['id']; ?>, '<?php echo htmlspecialchars($user['username']); ?>')">
                            <i class="fas fa-key"></i>
                        </button>
                        <?php if ($user['id'] != $_SESSION['user_id']): ?>
                        <button class="btn btn-sm btn-danger" onclick="deleteUser(<?php echo $user['id']; ?>, '<?php echo htmlspecialchars($user['username']); ?>')">
                            <i class="fas fa-trash"></i>
                        </button>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<!-- Add/Edit User Modal -->
<div id="userModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3 id="modalTitle">Add New User</h3>
            <span class="close" onclick="closeModal()">&times;</span>
        </div>
        <form method="POST" action="" id="userForm">
            <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
            <input type="hidden" name="action" id="formAction" value="add">
            <input type="hidden" name="user_id" id="userId">
            
            <div class="form-group" id="usernameGroup">
                <label for="username">Username <span class="required">*</span></label>
                <input type="text" id="username" name="username" class="form-control" required>
            </div>
            
            <div class="form-group" id="passwordGroup">
                <label for="password">Password <span class="required">*</span></label>
                <input type="password" id="password" name="password" class="form-control" required>
                <small class="form-text">Minimum 6 characters</small>
            </div>
            
            <div class="form-group">
                <label for="full_name">Full Name <span class="required">*</span></label>
                <input type="text" id="full_name" name="full_name" class="form-control" required>
            </div>
            
            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" class="form-control">
            </div>
            
            <div class="form-group">
                <label for="role">Role <span class="required">*</span></label>
                <select id="role" name="role" class="form-control" required>
                    <option value="Clerk">Clerk</option>
                    <option value="Admin">Admin</option>
                </select>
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
                <button type="submit" class="btn btn-primary">Save User</button>
            </div>
        </form>
    </div>
</div>

<!-- Reset Password Modal -->
<div id="resetPasswordModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Reset Password</h3>
            <span class="close" onclick="closeResetModal()">&times;</span>
        </div>
        <form method="POST" action="">
            <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
            <input type="hidden" name="action" value="reset_password">
            <input type="hidden" name="user_id" id="resetUserId">
            
            <p>Reset password for user: <strong id="resetUsername"></strong></p>
            
            <div class="form-group">
                <label for="new_password">New Password <span class="required">*</span></label>
                <input type="password" id="new_password" name="new_password" class="form-control" required>
                <small class="form-text">Minimum 6 characters</small>
            </div>
            
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeResetModal()">Cancel</button>
                <button type="submit" class="btn btn-primary">Reset Password</button>
            </div>
        </form>
    </div>
</div>

<script>
function showAddModal() {
    document.getElementById('modalTitle').textContent = 'Add New User';
    document.getElementById('formAction').value = 'add';
    document.getElementById('userForm').reset();
    document.getElementById('usernameGroup').style.display = 'block';
    document.getElementById('passwordGroup').style.display = 'block';
    document.getElementById('username').required = true;
    document.getElementById('password').required = true;
    document.getElementById('userModal').style.display = 'block';
}

function editUser(id) {
    fetch('../api/users.php?id=' + id)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const user = data.user;
                document.getElementById('modalTitle').textContent = 'Edit User';
                document.getElementById('formAction').value = 'edit';
                document.getElementById('userId').value = user.id;
                document.getElementById('full_name').value = user.full_name;
                document.getElementById('email').value = user.email || '';
                document.getElementById('role').value = user.role;
                document.getElementById('status').value = user.status;
                document.getElementById('usernameGroup').style.display = 'none';
                document.getElementById('passwordGroup').style.display = 'none';
                document.getElementById('username').required = false;
                document.getElementById('password').required = false;
                document.getElementById('userModal').style.display = 'block';
            }
        });
}

function showResetPassword(id, username) {
    document.getElementById('resetUserId').value = id;
    document.getElementById('resetUsername').textContent = username;
    document.getElementById('resetPasswordModal').style.display = 'block';
}

function deleteUser(id, username) {
    if (confirm('Are you sure you want to delete user "' + username + '"?')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = `
            <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="user_id" value="${id}">
        `;
        document.body.appendChild(form);
        form.submit();
    }
}

function closeModal() {
    document.getElementById('userModal').style.display = 'none';
}

function closeResetModal() {
    document.getElementById('resetPasswordModal').style.display = 'none';
}

window.onclick = function(event) {
    const modal = document.getElementById('userModal');
    const resetModal = document.getElementById('resetPasswordModal');
    if (event.target == modal) {
        closeModal();
    }
    if (event.target == resetModal) {
        closeResetModal();
    }
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
