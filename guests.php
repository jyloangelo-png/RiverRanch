<?php
require_once 'config/config.php';
require_once 'classes/Guest.php';

requireLogin();

$page_title = 'Guest Management';
$current_page = 'guests';

$guest = new Guest();
$message = '';
$error = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request. Please try again.';
    } else {
        $action = $_POST['action'] ?? '';
        
        if ($action === 'add') {
            // Validate inputs
            $full_name = sanitizeInput($_POST['full_name'] ?? '');
            $address = sanitizeInput($_POST['address'] ?? '');
            $contact_number = sanitizeInput($_POST['contact_number'] ?? '');
            $email = sanitizeInput($_POST['email'] ?? '');
            
            if (empty($full_name) || empty($address) || empty($contact_number)) {
                $error = 'Full Name, Address, and Contact Number are required.';
            } elseif (!$guest->validatePhone($contact_number)) {
                $error = 'Invalid phone number format. Use +639XXXXXXXXX or 09XXXXXXXXX';
            } else {
                $data = [
                    'full_name' => $full_name,
                    'address' => $address,
                    'contact_number' => $contact_number,
                    'email' => $email
                ];
                
                $result = $guest->create($data, $_SESSION['user_id']);
                if ($result['success']) {
                    $message = $result['message'];
                } else {
                    $error = $result['message'];
                }
            }
        } elseif ($action === 'edit') {
            $guest_id = intval($_POST['guest_id']);
            $full_name = sanitizeInput($_POST['full_name'] ?? '');
            $address = sanitizeInput($_POST['address'] ?? '');
            $contact_number = sanitizeInput($_POST['contact_number'] ?? '');
            $email = sanitizeInput($_POST['email'] ?? '');
            
            if (empty($full_name) || empty($address) || empty($contact_number)) {
                $error = 'Full Name, Address, and Contact Number are required.';
            } elseif (!$guest->validatePhone($contact_number)) {
                $error = 'Invalid phone number format. Use +639XXXXXXXXX or 09XXXXXXXXX';
            } else {
                $data = [
                    'full_name' => $full_name,
                    'address' => $address,
                    'contact_number' => $contact_number,
                    'email' => $email
                ];
                
                $result = $guest->update($guest_id, $data, $_SESSION['user_id']);
                if ($result['success']) {
                    $message = $result['message'];
                } else {
                    $error = $result['message'];
                }
            }
        } elseif ($action === 'delete') {
            $guest_id = intval($_POST['guest_id']);
            $result = $guest->delete($guest_id, $_SESSION['user_id']);
            if ($result['success']) {
                $message = $result['message'];
            } else {
                $error = $result['message'];
            }
        }
    }
}

// Get guests list
$search = $_GET['search'] ?? '';
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$limit = RECORDS_PER_PAGE;
$offset = ($page - 1) * $limit;

if (!empty($search)) {
    $guests = $guest->search($search, $limit, $offset);
    $total_records = $guest->getCount($search);
} else {
    $guests = $guest->getAll($limit, $offset);
    $total_records = $guest->getCount();
}

$total_pages = ceil($total_records / $limit);

$csrf_token = generateCSRFToken();

include 'includes/header.php';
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
    <h2><i class="fas fa-users"></i> Guest Management</h2>
    <button class="btn btn-primary" onclick="showAddModal()">
        <i class="fas fa-user-plus"></i> Add New Guest
    </button>
</div>

<!-- Search Bar -->
<div class="search-bar">
    <form method="GET" action="" class="search-form">
        <input type="text" name="search" placeholder="Search by name, contact, or address..." 
               value="<?php echo htmlspecialchars($search); ?>" class="form-control">
        <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i> Search</button>
        <?php if (!empty($search)): ?>
            <a href="guests.php" class="btn btn-secondary"><i class="fas fa-times"></i> Clear</a>
        <?php endif; ?>
    </form>
</div>

<!-- Guests Table -->
<div class="table-responsive">
    <table class="table">
        <thead>
            <tr>
                <th>ID</th>
                <th>Full Name</th>
                <th>Contact Number</th>
                <th>Address</th>
                <th>Email</th>
                <th>Total Bookings</th>
                <th>Last Visit</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if (count($guests) > 0): ?>
                <?php foreach ($guests as $g): ?>
                    <tr>
                        <td><?php echo $g['id']; ?></td>
                        <td><?php echo htmlspecialchars($g['full_name']); ?></td>
                        <td><?php echo htmlspecialchars($g['contact_number']); ?></td>
                        <td><?php echo htmlspecialchars($g['address']); ?></td>
                        <td><?php echo htmlspecialchars($g['email'] ?? 'N/A'); ?></td>
                        <td><?php echo $g['total_bookings'] ?? 0; ?></td>
                        <td><?php echo $g['last_visit'] ? date('M d, Y', strtotime($g['last_visit'])) : 'Never'; ?></td>
                        <td>
                            <button class="btn btn-sm btn-info" onclick="viewGuest(<?php echo $g['id']; ?>)">
                                <i class="fas fa-eye"></i>
                            </button>
                            <button class="btn btn-sm btn-warning" onclick="editGuest(<?php echo $g['id']; ?>)">
                                <i class="fas fa-edit"></i>
                            </button>
                            <button class="btn btn-sm btn-danger" onclick="deleteGuest(<?php echo $g['id']; ?>, '<?php echo htmlspecialchars($g['full_name']); ?>')">
                                <i class="fas fa-trash"></i>
                            </button>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="8" class="text-center">No guests found.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<!-- Pagination -->
<?php if ($total_pages > 1): ?>
<div class="pagination">
    <?php if ($page > 1): ?>
        <a href="?page=<?php echo $page - 1; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?>" class="btn btn-sm btn-secondary">Previous</a>
    <?php endif; ?>
    
    <span class="pagination-info">Page <?php echo $page; ?> of <?php echo $total_pages; ?></span>
    
    <?php if ($page < $total_pages): ?>
        <a href="?page=<?php echo $page + 1; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?>" class="btn btn-sm btn-secondary">Next</a>
    <?php endif; ?>
</div>
<?php endif; ?>

<!-- Add/Edit Guest Modal -->
<div id="guestModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3 id="modalTitle">Add New Guest</h3>
            <span class="close" onclick="closeModal()">&times;</span>
        </div>
        <form method="POST" action="" id="guestForm">
            <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
            <input type="hidden" name="action" id="formAction" value="add">
            <input type="hidden" name="guest_id" id="guestId">
            
            <div class="form-group">
                <label for="full_name">Full Name <span class="required">*</span></label>
                <input type="text" id="full_name" name="full_name" class="form-control" required>
            </div>
            
            <div class="form-group">
                <label for="address">Address <span class="required">*</span></label>
                <textarea id="address" name="address" class="form-control" rows="3" required></textarea>
            </div>
            
            <div class="form-group">
                <label for="contact_number">Contact Number <span class="required">*</span></label>
                <input type="text" id="contact_number" name="contact_number" class="form-control" 
                       placeholder="+639XXXXXXXXX or 09XXXXXXXXX" required>
                <small class="form-text">Format: +639XXXXXXXXX or 09XXXXXXXXX</small>
            </div>
            
            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" class="form-control">
            </div>
            
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal()">Cancel</button>
                <button type="submit" class="btn btn-primary">Save Guest</button>
            </div>
        </form>
    </div>
</div>

<!-- View Guest Modal -->
<div id="viewModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Guest Details</h3>
            <span class="close" onclick="closeViewModal()">&times;</span>
        </div>
        <div id="viewContent"></div>
    </div>
</div>

<script>
function showAddModal() {
    document.getElementById('modalTitle').textContent = 'Add New Guest';
    document.getElementById('formAction').value = 'add';
    document.getElementById('guestForm').reset();
    document.getElementById('guestModal').style.display = 'block';
}

function editGuest(id) {
    fetch('api/guests.php?id=' + id)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                document.getElementById('modalTitle').textContent = 'Edit Guest';
                document.getElementById('formAction').value = 'edit';
                document.getElementById('guestId').value = data.guest.id;
                document.getElementById('full_name').value = data.guest.full_name;
                document.getElementById('address').value = data.guest.address;
                document.getElementById('contact_number').value = data.guest.contact_number;
                document.getElementById('email').value = data.guest.email || '';
                document.getElementById('guestModal').style.display = 'block';
            } else {
                alert('Error: ' + data.message);
            }
        })
        .catch(error => {
            alert('Error loading guest data');
            console.error(error);
        });
}

function viewGuest(id) {
    fetch('api/guests.php?id=' + id)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const guest = data.guest;
                const html = `
                    <div class="guest-details">
                        <p><strong>ID:</strong> ${guest.id}</p>
                        <p><strong>Full Name:</strong> ${guest.full_name}</p>
                        <p><strong>Address:</strong> ${guest.address}</p>
                        <p><strong>Contact Number:</strong> ${guest.contact_number}</p>
                        <p><strong>Email:</strong> ${guest.email || 'N/A'}</p>
                        <p><strong>Created:</strong> ${new Date(guest.created_at).toLocaleString()}</p>
                        <p><strong>Last Updated:</strong> ${new Date(guest.updated_at).toLocaleString()}</p>
                    </div>
                `;
                document.getElementById('viewContent').innerHTML = html;
                document.getElementById('viewModal').style.display = 'block';
            }
        });
}

function deleteGuest(id, name) {
    if (confirm('Are you sure you want to delete guest "' + name + '"?')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = `
            <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="guest_id" value="${id}">
        `;
        document.body.appendChild(form);
        form.submit();
    }
}

function closeModal() {
    document.getElementById('guestModal').style.display = 'none';
}

function closeViewModal() {
    document.getElementById('viewModal').style.display = 'none';
}

// Close modal when clicking outside
window.onclick = function(event) {
    const modal = document.getElementById('guestModal');
    const viewModal = document.getElementById('viewModal');
    if (event.target == modal) {
        closeModal();
    }
    if (event.target == viewModal) {
        closeViewModal();
    }
}
</script>

<?php include 'includes/footer.php'; ?>
