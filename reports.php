<?php
require_once 'config/config.php';
require_once 'classes/Report.php';
require_once 'classes/Booking.php';
require_once 'classes/Guest.php';

requireLogin();

$page_title = 'Reports & Analytics';
$current_page = 'reports';

$report = new Report();
$booking = new Booking();
$guestObj = new Guest();

// Default date range (current month)
$date_from = $_GET['date_from'] ?? date('Y-m-01');
$date_to = $_GET['date_to'] ?? date('Y-m-d');

$csrf_token = generateCSRFToken();

include 'includes/header.php';
?>

<div class="page-header">
    <h2><i class="fas fa-chart-line"></i> Reports & Analytics</h2>
</div>

<!-- Date Range Filter -->
<div class="filter-bar">
    <form method="GET" action="" class="filter-form">
        <div class="form-group">
            <label>Date From</label>
            <input type="date" name="date_from" value="<?php echo $date_from; ?>" class="form-control" required>
        </div>
        <div class="form-group">
            <label>Date To</label>
            <input type="date" name="date_to" value="<?php echo $date_to; ?>" class="form-control" required>
        </div>
        <div class="form-group">
            <button type="submit" class="btn btn-primary"><i class="fas fa-sync"></i> Update</button>
        </div>
    </form>
</div>

<!-- Report Tabs -->
<div class="tabs">
    <button class="tab-btn active" onclick="showTab('arrivals')">Daily Arrivals</button>
    <button class="tab-btn" onclick="showTab('collections')">Collections</button>
    <button class="tab-btn" onclick="showTab('summary')">Booking Summary</button>
    <button class="tab-btn" onclick="showTab('frequent')">Frequent Guests</button>
    <button class="tab-btn" onclick="showTab('revenue')">Revenue Summary</button>
</div>

<!-- Daily Arrivals Report -->
<div id="arrivals" class="tab-content active">
    <div class="report-header">
        <h3>Daily Guest Arrivals</h3>
        <div class="export-buttons">
            <a href="export.php?type=arrivals&format=pdf&date_from=<?php echo $date_from; ?>&date_to=<?php echo $date_to; ?>" 
               class="btn btn-sm btn-danger" target="_blank">
                <i class="fas fa-file-pdf"></i> Export PDF
            </a>
            <a href="export.php?type=arrivals&format=excel&date_from=<?php echo $date_from; ?>&date_to=<?php echo $date_to; ?>" 
               class="btn btn-sm btn-success">
                <i class="fas fa-file-excel"></i> Export Excel
            </a>
        </div>
    </div>
    
    <?php
    $arrivals = $report->getDailyArrivals($date_from, $date_to);
    ?>
    
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Guest Name</th>
                    <th>Contact</th>
                    <th>Package</th>
                    <th>Check-in</th>
                    <th>Check-out</th>
                    <th>Status</th>
                    <th>Amount</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($arrivals) > 0): 
                    $total = 0;
                ?>
                    <?php foreach ($arrivals as $arr): ?>
                        <tr>
                            <td><?php echo date('M d, Y', strtotime($arr['booking_date'])); ?></td>
                            <td><?php echo htmlspecialchars($arr['full_name']); ?></td>
                            <td><?php echo htmlspecialchars($arr['contact_number']); ?></td>
                            <td><?php echo htmlspecialchars($arr['package_name']); ?></td>
                            <td><?php echo $arr['check_in_time'] ?? 'N/A'; ?></td>
                            <td><?php echo $arr['check_out_time'] ?? 'N/A'; ?></td>
                            <td>
                                <span class="badge badge-<?php 
                                    echo $arr['payment_status'] === 'Paid' ? 'success' : 
                                        ($arr['payment_status'] === 'Pending' ? 'warning' : 'danger'); 
                                ?>">
                                    <?php echo $arr['payment_status']; ?>
                                </span>
                            </td>
                            <td>₱<?php echo number_format($arr['amount'], 2); ?></td>
                        </tr>
                        <?php if ($arr['payment_status'] === 'Paid') $total += $arr['amount']; ?>
                    <?php endforeach; ?>
                    <tr class="table-footer">
                        <td colspan="7" class="text-right"><strong>Total Paid:</strong></td>
                        <td><strong>₱<?php echo number_format($total, 2); ?></strong></td>
                    </tr>
                <?php else: ?>
                    <tr>
                        <td colspan="8" class="text-center">No arrivals found for selected period.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Collections Report -->
<div id="collections" class="tab-content">
    <div class="report-header">
        <h3>Daily Collections Report</h3>
        <div class="export-buttons">
            <a href="export.php?type=collections&format=pdf&date_from=<?php echo $date_from; ?>&date_to=<?php echo $date_to; ?>" 
               class="btn btn-sm btn-danger" target="_blank">
                <i class="fas fa-file-pdf"></i> Export PDF
            </a>
            <a href="export.php?type=collections&format=excel&date_from=<?php echo $date_from; ?>&date_to=<?php echo $date_to; ?>" 
               class="btn btn-sm btn-success">
                <i class="fas fa-file-excel"></i> Export Excel
            </a>
        </div>
    </div>
    
    <?php
    $collections = $booking->getDailyCollections($date_from, $date_to);
    $revenue_summary = $report->getRevenueSummary($date_from, $date_to);
    ?>
    
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Payment Method</th>
                    <th>Transactions</th>
                    <th>Total Amount</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($collections) > 0): 
                    $grand_total = 0;
                ?>
                    <?php foreach ($collections as $coll): ?>
                        <tr>
                            <td><?php echo date('M d, Y', strtotime($coll['collection_date'])); ?></td>
                            <td><span class="badge badge-<?php echo $coll['payment_method'] === 'Cash' ? 'success' : 'info'; ?>">
                                <?php echo $coll['payment_method']; ?>
                            </span></td>
                            <td><?php echo $coll['transaction_count']; ?></td>
                            <td>₱<?php echo number_format($coll['total_amount'], 2); ?></td>
                        </tr>
                        <?php $grand_total += $coll['total_amount']; ?>
                    <?php endforeach; ?>
                    <tr class="table-footer">
                        <td colspan="3" class="text-right"><strong>Grand Total:</strong></td>
                        <td><strong>₱<?php echo number_format($grand_total, 2); ?></strong></td>
                    </tr>
                <?php else: ?>
                    <tr>
                        <td colspan="4" class="text-center">No collections found for selected period.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    
    <?php if ($revenue_summary): ?>
    <div class="summary-cards">
        <div class="summary-card">
            <h4>Cash</h4>
            <p class="amount">₱<?php echo number_format($revenue_summary['cash_total'], 2); ?></p>
        </div>
        <div class="summary-card">
            <h4>GCash</h4>
            <p class="amount">₱<?php echo number_format($revenue_summary['gcash_total'], 2); ?></p>
        </div>
        <div class="summary-card">
            <h4>PayMaya</h4>
            <p class="amount">₱<?php echo number_format($revenue_summary['paymaya_total'], 2); ?></p>
        </div>
        <div class="summary-card total">
            <h4>Total Revenue</h4>
            <p class="amount">₱<?php echo number_format($revenue_summary['total_revenue'], 2); ?></p>
        </div>
    </div>
    <?php endif; ?>
</div>

<!-- Booking Summary Report -->
<div id="summary" class="tab-content">
    <div class="report-header">
        <h3>Booking Summary</h3>
        <div class="export-buttons">
            <a href="export.php?type=summary&format=pdf&date_from=<?php echo $date_from; ?>&date_to=<?php echo $date_to; ?>" 
               class="btn btn-sm btn-danger" target="_blank">
                <i class="fas fa-file-pdf"></i> Export PDF
            </a>
            <a href="export.php?type=summary&format=excel&date_from=<?php echo $date_from; ?>&date_to=<?php echo $date_to; ?>" 
               class="btn btn-sm btn-success">
                <i class="fas fa-file-excel"></i> Export Excel
            </a>
        </div>
    </div>
    
    <?php
    $booking_summary = $booking->getDailySummary($date_from, $date_to);
    ?>
    
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Package</th>
                    <th>Total Bookings</th>
                    <th>Paid Count</th>
                    <th>Revenue</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($booking_summary) > 0): 
                    $total_bookings = 0;
                    $total_revenue = 0;
                ?>
                    <?php foreach ($booking_summary as $sum): ?>
                        <tr>
                            <td><?php echo date('M d, Y', strtotime($sum['booking_date'])); ?></td>
                            <td><?php echo htmlspecialchars($sum['package_name']); ?></td>
                            <td><?php echo $sum['booking_count']; ?></td>
                            <td><?php echo $sum['paid_count']; ?></td>
                            <td>₱<?php echo number_format($sum['total_amount'], 2); ?></td>
                        </tr>
                        <?php 
                        $total_bookings += $sum['booking_count'];
                        $total_revenue += $sum['total_amount'];
                        ?>
                    <?php endforeach; ?>
                    <tr class="table-footer">
                        <td colspan="2" class="text-right"><strong>Total:</strong></td>
                        <td><strong><?php echo $total_bookings; ?></strong></td>
                        <td></td>
                        <td><strong>₱<?php echo number_format($total_revenue, 2); ?></strong></td>
                    </tr>
                <?php else: ?>
                    <tr>
                        <td colspan="5" class="text-center">No bookings found for selected period.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Frequent Guests Report -->
<div id="frequent" class="tab-content">
    <div class="report-header">
        <h3>Frequent Guests</h3>
        <div class="export-buttons">
            <a href="export.php?type=frequent&format=pdf&date_from=<?php echo $date_from; ?>&date_to=<?php echo $date_to; ?>" 
               class="btn btn-sm btn-danger" target="_blank">
                <i class="fas fa-file-pdf"></i> Export PDF
            </a>
            <a href="export.php?type=frequent&format=excel&date_from=<?php echo $date_from; ?>&date_to=<?php echo $date_to; ?>" 
               class="btn btn-sm btn-success">
                <i class="fas fa-file-excel"></i> Export Excel
            </a>
        </div>
    </div>
    
    <?php
    $frequent_guests = $report->getFrequentGuests($date_from, $date_to, 20);
    ?>
    
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Rank</th>
                    <th>Guest Name</th>
                    <th>Contact</th>
                    <th>Address</th>
                    <th>Visits</th>
                    <th>Total Spent</th>
                    <th>Last Visit</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($frequent_guests) > 0): 
                    $rank = 1;
                ?>
                    <?php foreach ($frequent_guests as $fg): ?>
                        <tr>
                            <td><strong><?php echo $rank++; ?></strong></td>
                            <td><?php echo htmlspecialchars($fg['full_name']); ?></td>
                            <td><?php echo htmlspecialchars($fg['contact_number']); ?></td>
                            <td><?php echo htmlspecialchars($fg['address']); ?></td>
                            <td><span class="badge badge-primary"><?php echo $fg['visit_count']; ?></span></td>
                            <td>₱<?php echo number_format($fg['total_spent'], 2); ?></td>
                            <td><?php echo date('M d, Y', strtotime($fg['last_visit'])); ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" class="text-center">No frequent guests found for selected period.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Revenue Summary -->
<div id="revenue" class="tab-content">
    <h3>Revenue Summary</h3>
    
    <?php
    $revenue_summary = $report->getRevenueSummary($date_from, $date_to);
    $package_performance = $report->getPackagePerformance($date_from, $date_to);
    ?>
    
    <?php if ($revenue_summary): ?>
    <div class="revenue-overview">
        <div class="overview-card">
            <h4>Total Bookings</h4>
            <p class="big-number"><?php echo number_format($revenue_summary['total_bookings']); ?></p>
        </div>
        <div class="overview-card success">
            <h4>Paid Bookings</h4>
            <p class="big-number"><?php echo number_format($revenue_summary['paid_bookings']); ?></p>
        </div>
        <div class="overview-card warning">
            <h4>Pending Bookings</h4>
            <p class="big-number"><?php echo number_format($revenue_summary['pending_bookings']); ?></p>
        </div>
        <div class="overview-card danger">
            <h4>Cancelled Bookings</h4>
            <p class="big-number"><?php echo number_format($revenue_summary['cancelled_bookings']); ?></p>
        </div>
    </div>
    
    <div class="revenue-breakdown">
        <h4>Revenue Breakdown</h4>
        <div class="breakdown-grid">
            <div class="breakdown-item">
                <span class="label">Total Revenue (Paid)</span>
                <span class="value">₱<?php echo number_format($revenue_summary['total_revenue'], 2); ?></span>
            </div>
            <div class="breakdown-item">
                <span class="label">Pending Amount</span>
                <span class="value text-warning">₱<?php echo number_format($revenue_summary['pending_amount'], 2); ?></span>
            </div>
            <div class="breakdown-item">
                <span class="label">Cash Payments</span>
                <span class="value">₱<?php echo number_format($revenue_summary['cash_total'], 2); ?></span>
            </div>
            <div class="breakdown-item">
                <span class="label">GCash Payments</span>
                <span class="value">₱<?php echo number_format($revenue_summary['gcash_total'], 2); ?></span>
            </div>
            <div class="breakdown-item">
                <span class="label">PayMaya Payments</span>
                <span class="value">₱<?php echo number_format($revenue_summary['paymaya_total'], 2); ?></span>
            </div>
        </div>
    </div>
    <?php endif; ?>
    
    <h4 class="mt-4">Package Performance</h4>
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Package</th>
                    <th>Total Bookings</th>
                    <th>Paid Count</th>
                    <th>Total Revenue</th>
                    <th>Average Revenue</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($package_performance as $perf): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($perf['package_name']); ?></td>
                        <td><?php echo $perf['booking_count']; ?></td>
                        <td><?php echo $perf['paid_count']; ?></td>
                        <td>₱<?php echo number_format($perf['total_revenue'], 2); ?></td>
                        <td>₱<?php echo number_format($perf['avg_revenue'] ?? 0, 2); ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
function showTab(tabName) {
    // Hide all tabs
    const tabs = document.querySelectorAll('.tab-content');
    tabs.forEach(tab => tab.classList.remove('active'));
    
    // Remove active from buttons
    const buttons = document.querySelectorAll('.tab-btn');
    buttons.forEach(btn => btn.classList.remove('active'));
    
    // Show selected tab
    document.getElementById(tabName).classList.add('active');
    event.target.classList.add('active');
}
</script>

<?php include 'includes/footer.php'; ?>
