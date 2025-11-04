<?php
require_once 'config/config.php';
require_once 'classes/Booking.php';
require_once 'classes/Guest.php';
require_once 'classes/PackageRate.php';

requireLogin();

$page_title = 'Booking Management';
$current_page = 'bookings';

$booking = new Booking();
$guestObj = new Guest();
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
            $guest_id = intval($_POST['guest_id']);
            $package_id = intval($_POST['package_id']);
            $booking_date = $_POST['booking_date'];
            $check_in_time = $_POST['check_in_time'] ?? null;
            $check_out_time = $_POST['check_out_time'] ?? null;
            $payment_method = $_POST['payment_method'];
            $amount = floatval($_POST['amount']);
            $reference_id = sanitizeInput($_POST['reference_id'] ?? '');
            $payment_status = $_POST['payment_status'];
            $payment_date = ($payment_status === 'Paid') ? date('Y-m-d H:i:s') : null;
            $notes = sanitizeInput($_POST['notes'] ?? '');
            
            if (empty($guest_id) || empty($package_id) || empty($booking_date) || empty($payment_method)) {
                $error = 'Please fill in all required fields.';
            } else {
                $data = [
                    'guest_id' => $guest_id,
                    'package_id' => $package_id,
                    'booking_date' => $booking_date,
                    'check_in_time' => $check_in_time,
                    'check_out_time' => $check_out_time,
                    'payment_method' => $payment_method,
                    'amount' => $amount,
                    'reference_id' => $reference_id,
                    'payment_status' => $payment_status,
                    'payment_date' => $payment_date,
                    'notes' => $notes
                ];
                
                if ($action === 'add') {
                    $result = $booking->create($data, $_SESSION['user_id']);
                } else {
                    $booking_id = intval($_POST['booking_id']);
                    $result = $booking->update($booking_id, $data, $_SESSION['user_id']);
                }
                
                if ($result['success']) {
                    $message = $result['message'];
                } else {
                    $error = $result['message'];
                }
            }
        } elseif ($action === 'delete') {
            $booking_id = intval($_POST['booking_id']);
            $result = $booking->delete($booking_id, $_SESSION['user_id']);
            if ($result['success']) {
                $message = $result['message'];
            } else {
                $error = $result['message'];
            }
        }
    }
}

// Get bookings list with filters
$filters = [];
if (!empty($_GET['date_from'])) {
    $filters['date_from'] = $_GET['date_from'];
}
if (!empty($_GET['date_to'])) {
    $filters['date_to'] = $_GET['date_to'];
}
if (!empty($_GET['payment_status'])) {
    $filters['payment_status'] = $_GET['payment_status'];
}
if (!empty($_GET['payment_method'])) {
    $filters['payment_method'] = $_GET['payment_method'];
}

$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$limit = RECORDS_PER_PAGE;
$offset = ($page - 1) * $limit;

$bookings = $booking->getAll($filters, $limit, $offset);
$total_records = $booking->getCount($filters);
$total_pages = ceil($total_records / $limit);

// Get packages for dropdown
$packages = $packageObj->getAll(true);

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
    <h2><i class="fas fa-calendar-check"></i> Booking Management</h2>
    <button class="btn btn-primary" onclick="showAddModal()">
        <i class="fas fa-calendar-plus"></i> Add New Booking
    </button>
</div>

<!-- Filter Bar -->
<div class="filter-bar">
    <form method="GET" action="" class="filter-form">
        <div class="form-group">
            <label>Date From</label>
            <input type="date" name="date_from" value="<?php echo $_GET['date_from'] ?? ''; ?>" class="form-control">
        </div>
        <div class="form-group">
            <label>Date To</label>
            <input type="date" name="date_to" value="<?php echo $_GET['date_to'] ?? ''; ?>" class="form-control">
        </div>
        <div class="form-group">
            <label>Payment Status</label>
            <select name="payment_status" class="form-control">
                <option value="">All</option>
                <option value="Paid" <?php echo ($_GET['payment_status'] ?? '') === 'Paid' ? 'selected' : ''; ?>>Paid</option>
                <option value="Pending" <?php echo ($_GET['payment_status'] ?? '') === 'Pending' ? 'selected' : ''; ?>>Pending</option>
                <option value="Cancelled" <?php echo ($_GET['payment_status'] ?? '') === 'Cancelled' ? 'selected' : ''; ?>>Cancelled</option>
            </select>
        </div>
        <div class="form-group">
            <label>Payment Method</label>
            <select name="payment_method" class="form-control">
                <option value="">All</option>
                <option value="Cash" <?php echo ($_GET['payment_method'] ?? '') === 'Cash' ? 'selected' : ''; ?>>Cash</option>
                <option value="GCash" <?php echo ($_GET['payment_method'] ?? '') === 'GCash' ? 'selected' : ''; ?>>GCash</option>
                <option value="PayMaya" <?php echo ($_GET['payment_method'] ?? '') === 'PayMaya' ? 'selected' : ''; ?>>PayMaya</option>
            </select>
        </div>
        <div class="form-group">
            <button type="submit" class="btn btn-primary"><i class="fas fa-filter"></i> Filter</button>
            <a href="bookings.php" class="btn btn-secondary"><i class="fas fa-times"></i> Clear</a>
        </div>
    </form>
</div>

<!-- Bookings Table -->
<div class="table-responsive">
    <table class="table">
        <thead>
            <tr>
                <th>ID</th>
                <th>Date</th>
                <th>Guest</th>
                <th>Package</th>
                <th>Payment Method</th>
                <th>Amount</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if (count($bookings) > 0): ?>
                <?php foreach ($bookings as $b): ?>
                    <tr>
                        <td><?php echo $b['id']; ?></td>
                        <td><?php echo date('M d, Y', strtotime($b['booking_date'])); ?></td>
                        <td><?php echo htmlspecialchars($b['guest_name']); ?><br>
                            <small class="text-muted"><?php echo htmlspecialchars($b['contact_number']); ?></small>
                        </td>
                        <td><?php echo htmlspecialchars($b['package_name']); ?></td>
                        <td><span class="badge badge-<?php echo $b['payment_method'] === 'Cash' ? 'success' : 'info'; ?>">
                            <?php echo $b['payment_method']; ?>
                        </span></td>
                        <td>₱<?php echo number_format($b['amount'], 2); ?></td>
                        <td>
                            <span class="badge badge-<?php 
                                echo $b['payment_status'] === 'Paid' ? 'success' : 
                                    ($b['payment_status'] === 'Pending' ? 'warning' : 'danger'); 
                            ?>">
                                <?php echo $b['payment_status']; ?>
                            </span>
                        </td>
                        <td>
                            <button class="btn btn-sm btn-info" onclick="viewBooking(<?php echo $b['id']; ?>)">
                                <i class="fas fa-eye"></i>
                            </button>
                            <button class="btn btn-sm btn-warning" onclick="editBooking(<?php echo $b['id']; ?>)">
                                <i class="fas fa-edit"></i>
                            </button>
                            <button class="btn btn-sm btn-danger" onclick="deleteBooking(<?php echo $b['id']; ?>)">
                                <i class="fas fa-trash"></i>
                            </button>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="8" class="text-center">No bookings found.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<!-- Pagination -->
<?php if ($total_pages > 1): ?>
<div class="pagination">
    <?php 
    $query_params = http_build_query(array_merge($_GET, ['page' => $page - 1]));
    ?>
    <?php if ($page > 1): ?>
        <a href="?<?php echo str_replace('page=' . $page, 'page=' . ($page - 1), $query_params); ?>" class="btn btn-sm btn-secondary">Previous</a>
    <?php endif; ?>
    
    <span class="pagination-info">Page <?php echo $page; ?> of <?php echo $total_pages; ?></span>
    
    <?php if ($page < $total_pages): ?>
        <a href="?<?php echo str_replace('page=' . $page, 'page=' . ($page + 1), $query_params); ?>" class="btn btn-sm btn-secondary">Next</a>
    <?php endif; ?>
</div>
<?php endif; ?>

<!-- Add/Edit Booking Modal -->
<div id="bookingModal" class="modal">
    <div class="modal-content modal-large">
        <div class="modal-header">
            <h3 id="modalTitle">Add New Booking</h3>
            <span class="close" onclick="closeModal()">&times;</span>
        </div>
        <form method="POST" action="" id="bookingForm">
            <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
            <input type="hidden" name="action" id="formAction" value="add">
            <input type="hidden" name="booking_id" id="bookingId">
            
            <div class="form-row">
                <div class="form-group col-md-6">
                    <label for="guest_id">Guest <span class="required">*</span></label>
                    <input type="text" id="guestSearch" class="form-control" placeholder="Search guest by name or contact...">
                    <input type="hidden" id="guest_id" name="guest_id" required>
                    <div id="guestResults" class="search-results"></div>
                </div>
                
                <div class="form-group col-md-6">
                    <label for="package_id">Package <span class="required">*</span></label>
                    <select id="package_id" name="package_id" class="form-control" required onchange="updateAmount()">
                        <option value="">Select Package</option>
                        <?php foreach ($packages as $pkg): ?>
                            <option value="<?php echo $pkg['id']; ?>" data-rate="<?php echo $pkg['rate']; ?>">
                                <?php echo htmlspecialchars($pkg['package_name']); ?> - ₱<?php echo number_format($pkg['rate'], 2); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group col-md-4">
                    <label for="booking_date">Booking Date <span class="required">*</span></label>
                    <input type="date" id="booking_date" name="booking_date" class="form-control" required>
                </div>
                
                <div class="form-group col-md-4">
                    <label for="check_in_time">Check-in Time</label>
                    <input type="time" id="check_in_time" name="check_in_time" class="form-control">
                </div>
                
                <div class="form-group col-md-4">
                    <label for="check_out_time">Check-out Time</label>
                    <input type="time" id="check_out_time" name="check_out_time" class="form-control">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group col-md-4">
                    <label for="payment_method">Payment Method <span class="required">*</span></label>
                    <select id="payment_method" name="payment_method" class="form-control" required onchange="toggleReferenceId()">
                        <option value="">Select Method</option>
                        <option value="Cash">Cash</option>
                        <option value="GCash">GCash</option>
                        <option value="PayMaya">PayMaya</option>
                    </select>
                </div>
                
                <div class="form-group col-md-4">
                    <label for="amount">Amount <span class="required">*</span></label>
                    <input type="number" id="amount" name="amount" class="form-control" step="0.01" required>
                </div>
                
                <div class="form-group col-md-4" id="referenceIdGroup" style="display:none;">
                    <label for="reference_id">Reference ID</label>
                    <input type="text" id="reference_id" name="reference_id" class="form-control">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group col-md-6">
                    <label for="payment_status">Payment Status <span class="required">*</span></label>
                    <select id="payment_status" name="payment_status" class="form-control" required>
                        <option value="Pending">Pending</option>
                        <option value="Paid">Paid</option>
                        <option value="Cancelled">Cancelled</option>
                    </select>
                </div>
                
                <div class="form-group col-md-6">
                    <label for="notes">Notes</label>
                    <textarea id="notes" name="notes" class="form-control" rows="2"></textarea>
                </div>
            </div>
            
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal()">Cancel</button>
                <button type="submit" class="btn btn-primary">Save Booking</button>
            </div>
        </form>
    </div>
</div>

<!-- View Booking Modal -->
<div id="viewModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Booking Details</h3>
            <span class="close" onclick="closeViewModal()">&times;</span>
        </div>
        <div id="viewContent"></div>
    </div>
</div>

<script>
let guestSearchTimeout;

document.getElementById('guestSearch').addEventListener('input', function() {
    clearTimeout(guestSearchTimeout);
    const search = this.value;
    
    if (search.length < 2) {
        document.getElementById('guestResults').innerHTML = '';
        return;
    }
    
    guestSearchTimeout = setTimeout(function() {
        fetch('api/guests.php?search=' + encodeURIComponent(search))
            .then(response => response.json())
            .then(data => {
                if (data.success && data.guests.length > 0) {
                    let html = '<ul class="guest-list">';
                    data.guests.forEach(guest => {
                        html += `<li onclick="selectGuest(${guest.id}, '${guest.full_name.replace(/'/g, "\\'")}')">
                            <strong>${guest.full_name}</strong><br>
                            <small>${guest.contact_number} - ${guest.address}</small>
                        </li>`;
                    });
                    html += '</ul>';
                    document.getElementById('guestResults').innerHTML = html;
                } else {
                    document.getElementById('guestResults').innerHTML = '<p class="no-results">No guests found</p>';
                }
            });
    }, 300);
});

function selectGuest(id, name) {
    document.getElementById('guest_id').value = id;
    document.getElementById('guestSearch').value = name;
    document.getElementById('guestResults').innerHTML = '';
}

function updateAmount() {
    const select = document.getElementById('package_id');
    const amount = select.options[select.selectedIndex].getAttribute('data-rate');
    document.getElementById('amount').value = amount;
}

function toggleReferenceId() {
    const method = document.getElementById('payment_method').value;
    const refGroup = document.getElementById('referenceIdGroup');
    refGroup.style.display = (method === 'GCash' || method === 'PayMaya') ? 'block' : 'none';
}

function showAddModal() {
    document.getElementById('modalTitle').textContent = 'Add New Booking';
    document.getElementById('formAction').value = 'add';
    document.getElementById('bookingForm').reset();
    document.getElementById('booking_date').value = new Date().toISOString().split('T')[0];
    document.getElementById('bookingModal').style.display = 'block';
}

function editBooking(id) {
    fetch('api/bookings.php?id=' + id)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const b = data.booking;
                document.getElementById('modalTitle').textContent = 'Edit Booking';
                document.getElementById('formAction').value = 'edit';
                document.getElementById('bookingId').value = b.id;
                document.getElementById('guest_id').value = b.guest_id;
                document.getElementById('guestSearch').value = b.guest_name;
                document.getElementById('package_id').value = b.package_id;
                document.getElementById('booking_date').value = b.booking_date;
                document.getElementById('check_in_time').value = b.check_in_time || '';
                document.getElementById('check_out_time').value = b.check_out_time || '';
                document.getElementById('payment_method').value = b.payment_method;
                document.getElementById('amount').value = b.amount;
                document.getElementById('reference_id').value = b.reference_id || '';
                document.getElementById('payment_status').value = b.payment_status;
                document.getElementById('notes').value = b.notes || '';
                toggleReferenceId();
                document.getElementById('bookingModal').style.display = 'block';
            } else {
                alert('Error: ' + data.message);
            }
        });
}

function viewBooking(id) {
    fetch('api/bookings.php?id=' + id)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const b = data.booking;
                const html = `
                    <div class="booking-details">
                        <h4>Booking Information</h4>
                        <p><strong>Booking ID:</strong> ${b.id}</p>
                        <p><strong>Date:</strong> ${new Date(b.booking_date).toLocaleDateString()}</p>
                        <p><strong>Guest:</strong> ${b.guest_name}</p>
                        <p><strong>Package:</strong> ${b.package_name}</p>
                        <p><strong>Check-in:</strong> ${b.check_in_time || 'N/A'}</p>
                        <p><strong>Check-out:</strong> ${b.check_out_time || 'N/A'}</p>
                        <h4>Payment Information</h4>
                        <p><strong>Method:</strong> ${b.payment_method}</p>
                        <p><strong>Amount:</strong> ₱${parseFloat(b.amount).toFixed(2)}</p>
                        <p><strong>Reference ID:</strong> ${b.reference_id || 'N/A'}</p>
                        <p><strong>Status:</strong> ${b.payment_status}</p>
                        <p><strong>Notes:</strong> ${b.notes || 'N/A'}</p>
                        <h4>System Information</h4>
                        <p><strong>Created:</strong> ${new Date(b.created_at).toLocaleString()}</p>
                        <p><strong>Created By:</strong> ${b.created_by_name}</p>
                    </div>
                `;
                document.getElementById('viewContent').innerHTML = html;
                document.getElementById('viewModal').style.display = 'block';
            }
        });
}

function deleteBooking(id) {
    if (confirm('Are you sure you want to delete this booking?')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = `
            <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="booking_id" value="${id}">
        `;
        document.body.appendChild(form);
        form.submit();
    }
}

function closeModal() {
    document.getElementById('bookingModal').style.display = 'none';
}

function closeViewModal() {
    document.getElementById('viewModal').style.display = 'none';
}

window.onclick = function(event) {
    const modal = document.getElementById('bookingModal');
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
