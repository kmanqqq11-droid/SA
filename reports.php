<?php
require_once 'config/database.php';
require_once 'includes/functions.php';
requireRole('Admin');

$page_title = 'Reports';

// Get date filters
$date_from = $_GET['date_from'] ?? date('Y-m-01');
$date_to = $_GET['date_to'] ?? date('Y-m-d');

// Get occupancy stats
$occupancy = $conn->query("SELECT 
    COUNT(CASE WHEN status IN ('Occupied', 'Booked') THEN 1 END) as occupied,
    COUNT(CASE WHEN status = 'Available' THEN 1 END) as available,
    COUNT(*) as total
    FROM rooms")->fetch_assoc();

// Get revenue from payments table (FIXED)
$revenue = $conn->query("SELECT 
    COALESCE(SUM(amount), 0) as total_revenue,
    COUNT(*) as total_transactions,
    COALESCE(AVG(amount), 0) as avg_bill
    FROM payments 
    WHERE payment_status = 'Completed' 
    AND DATE(payment_date) BETWEEN '$date_from' AND '$date_to'")->fetch_assoc();

// Get room type occupancy
$room_types = $conn->query("SELECT 
    r.room_type,
    COUNT(*) as total,
    SUM(CASE WHEN r.status IN ('Occupied', 'Booked') THEN 1 ELSE 0 END) as occupied
    FROM rooms r
    GROUP BY r.room_type");

// Get Top Guests by Spending (FIXED - from payments, not bookings)
$top_guests = $conn->query("SELECT 
    g.guest_id,
    CONCAT(g.first_name, ' ', g.last_name) as guest_name,
    g.total_stays,
    COALESCE(SUM(p.amount), 0) as total_spent
    FROM guests g
    LEFT JOIN bookings b ON g.guest_id = b.guest_id
    LEFT JOIN payments p ON b.booking_id = p.booking_id AND p.payment_status = 'Completed'
    GROUP BY g.guest_id
    ORDER BY total_spent DESC
    LIMIT 10");

// Get Recent Payments (FIXED - correct join)
$transactions = $conn->query("SELECT 
    p.invoice_number,
    p.amount,
    p.payment_method,
    p.payment_date,
    b.booking_ref,
    CONCAT(g.first_name, ' ', g.last_name) as guest_name
    FROM payments p
    JOIN bookings b ON p.booking_id = b.booking_id
    JOIN guests g ON b.guest_id = g.guest_id
    WHERE p.payment_status = 'Completed'
    ORDER BY p.payment_date DESC
    LIMIT 20");

// Get Daily Revenue Chart Data - FIXED
$daily_revenue = $conn->query("SELECT 
    DATE(payment_date) as date,
    COALESCE(SUM(amount), 0) as total
    FROM payments 
    WHERE payment_status = 'Completed' 
    AND DATE(payment_date) BETWEEN '$date_from' AND '$date_to'
    GROUP BY DATE(payment_date)
    ORDER BY date ASC
    LIMIT 7");
    ?>
<?php include 'includes/header.php'; ?>

<div class="reports-container">
    <!-- Date Filter -->
    <div class="filter-bar" style="background: white; padding: 20px; border-radius: 12px; margin-bottom: 20px;">
        <form method="GET" action="" style="display: flex; gap: 15px; align-items: flex-end; flex-wrap: wrap;">
            <div class="form-group" style="margin-bottom: 0;">
                <label>From Date</label>
                <input type="date" name="date_from" value="<?php echo $date_from; ?>" class="form-control">
            </div>
            <div class="form-group" style="margin-bottom: 0;">
                <label>To Date</label>
                <input type="date" name="date_to" value="<?php echo $date_to; ?>" class="form-control">
            </div>
            <button type="submit" class="btn btn-primary"><i class="fas fa-filter"></i> Filter</button>
            <a href="reports.php" class="btn btn-secondary"><i class="fas fa-sync"></i> Reset</a>
        </form>
    </div>
    
    <!-- Stats Cards -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-info">
                <h3><i class="fas fa-dollar-sign"></i> Total Revenue</h3>
                <div class="stat-number" style="color: #27ae60;"><?php echo formatCurrency($revenue['total_revenue'] ?? 0); ?></div>
                <small><?php echo date('M d, Y', strtotime($date_from)); ?> - <?php echo date('M d, Y', strtotime($date_to)); ?></small>
            </div>
            <div class="stat-icon"><i class="fas fa-chart-line"></i></div>
        </div>
        <div class="stat-card">
            <div class="stat-info">
                <h3><i class="fas fa-receipt"></i> Transactions</h3>
                <div class="stat-number"><?php echo $revenue['total_transactions'] ?? 0; ?></div>
                <small>Completed payments</small>
            </div>
            <div class="stat-icon"><i class="fas fa-credit-card"></i></div>
        </div>
        <div class="stat-card">
            <div class="stat-info">
                <h3><i class="fas fa-chart-simple"></i> Average Bill</h3>
                <div class="stat-number" style="color: #3498db;"><?php echo formatCurrency($revenue['avg_bill'] ?? 0); ?></div>
                <small>Per transaction</small>
            </div>
            <div class="stat-icon"><i class="fas fa-calculator"></i></div>
        </div>
        <div class="stat-card">
            <div class="stat-info">
                <h3><i class="fas fa-building"></i> Occupancy Rate</h3>
                <div class="stat-number">
                    <?php 
                    $rate = $occupancy['total'] > 0 ? round(($occupancy['occupied'] / $occupancy['total']) * 100) : 0;
                    echo $rate . '%'; 
                    ?>
                </div>
                <small><?php echo $occupancy['occupied']; ?> / <?php echo $occupancy['total']; ?> rooms occupied</small>
            </div>
            <div class="stat-icon"><i class="fas fa-percent"></i></div>
        </div>
    </div>

    <!-- Room Type Occupancy -->
    <div class="card" style="background: white; border-radius: 12px; margin-bottom: 20px; overflow: hidden;">
        <div class="card-header" style="background: var(--primary); color: white; padding: 15px 20px;">
            <h3 style="margin: 0;"><i class="fas fa-bed"></i> Room Type Occupancy</h3>
        </div>
        <div class="card-body" style="padding: 20px; overflow-x: auto;">
            <table class="data-table" style="width: 100%;">
                <thead>
                    <tr>
                        <th>Room Type</th>
                        <th>Total Rooms</th>
                        <th>Occupied</th>
                        <th>Available</th>
                        <th>Occupancy %</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($type = $room_types->fetch_assoc()): ?>
                    <tr>
                        <td><strong><?php echo $type['room_type']; ?></strong></td>
                        <td><?php echo $type['total']; ?></td>
                        <td><?php echo $type['occupied']; ?></td>
                        <td><?php echo $type['total'] - $type['occupied']; ?></td>
                        <td>
                            <div style="background: #e9ecef; border-radius: 10px; overflow: hidden; width: 100px;">
                                <div style="background: <?php echo $type['occupied'] > 0 ? '#27ae60' : '#dc3545'; ?>; width: <?php echo round(($type['occupied'] / $type['total']) * 100); ?>%; height: 8px;"></div>
                            </div>
                            <span style="margin-left: 10px;"><?php echo round(($type['occupied'] / $type['total']) * 100); ?>%</span>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Daily Revenue Chart -->
    <div class="card" style="background: white; border-radius: 12px; margin-bottom: 20px; overflow: hidden;">
        <div class="card-header" style="background: var(--primary); color: white; padding: 15px 20px;">
            <h3 style="margin: 0;"><i class="fas fa-chart-bar"></i> Daily Revenue (Last 7 Days)</h3>
        </div>
        <div class="card-body" style="padding: 20px;">
            <div style="display: flex; gap: 10px; flex-wrap: wrap; justify-content: center;">
                <?php while($day = $daily_revenue->fetch_assoc()): ?>
                <div style="text-align: center; flex: 1; min-width: 80px;">
                    <div style="background: linear-gradient(to top, #1e3c72, #2a5298); width: 100%; height: <?php echo min(150, max(20, $day['total'] / 20)); ?>px; border-radius: 8px 8px 0 0; margin-bottom: 8px;"></div>
                    <div style="font-size: 12px; font-weight: bold;"><?php echo formatCurrency($day['total']); ?></div>
                    <div style="font-size: 10px; color: #666;"><?php echo date('M d', strtotime($day['date'])); ?></div>
                </div>
                <?php endwhile; ?>
                <?php if($daily_revenue->num_rows == 0): ?>
                <div style="text-align: center; padding: 40px; color: #999;">No revenue data available</div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Top Guests by Spending -->
    <div class="card" style="background: white; border-radius: 12px; margin-bottom: 20px; overflow: hidden;">
        <div class="card-header" style="background: var(--primary); color: white; padding: 15px 20px;">
            <h3 style="margin: 0;"><i class="fas fa-trophy"></i> Top Guests by Spending</h3>
        </div>
        <div class="card-body" style="padding: 20px; overflow-x: auto;">
            <table class="data-table" style="width: 100%;">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Guest Name</th>
                        <th>Total Stays</th>
                        <th>Total Spent</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $rank = 1;
                    while($guest = $top_guests->fetch_assoc()): 
                    ?>
                    <tr>
                        <td>
                            <?php if($rank == 1): ?>
                                🥇
                            <?php elseif($rank == 2): ?>
                                🥈
                            <?php elseif($rank == 3): ?>
                                🥉
                            <?php else: ?>
                                <?php echo $rank; ?>
                            <?php endif; ?>
                        </td>
                        <td><strong><?php echo htmlspecialchars($guest['guest_name']); ?></strong></td>
                        <td><?php echo $guest['total_stays']; ?> stays</td>
                        <td style="color: #27ae60; font-weight: bold;"><?php echo formatCurrency($guest['total_spent']); ?></td>
                    </tr>
                    <?php 
                    $rank++;
                    endwhile; 
                    if($rank == 1): ?>
                    <tr>
                        <td colspan="4" style="text-align: center; color: #999;">No guest spending data available</td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Recent Payment Transactions -->
    <div class="card" style="background: white; border-radius: 12px; margin-bottom: 20px; overflow: hidden;">
        <div class="card-header" style="background: var(--primary); color: white; padding: 15px 20px; display: flex; justify-content: space-between; align-items: center;">
            <h3 style="margin: 0;"><i class="fas fa-credit-card"></i> Payment Transactions</h3>
            <button onclick="exportToCSV()" class="btn btn-sm" style="background: white; color: var(--primary);">
                <i class="fas fa-download"></i> Export CSV
            </button>
        </div>
        <div class="card-body" style="padding: 20px; overflow-x: auto;">
            <table class="data-table" style="width: 100%;" id="transactionsTable">
                <thead>
                    <tr>
                        <th>Invoice #</th>
                        <th>Booking Ref</th>
                        <th>Guest Name</th>
                        <th>Amount</th>
                        <th>Payment Method</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($trans = $transactions->fetch_assoc()): ?>
                    <tr>
                        <td><strong><?php echo $trans['invoice_number']; ?></strong></td>
                        <td><?php echo $trans['booking_ref']; ?></td>
                        <td><?php echo htmlspecialchars($trans['guest_name']); ?></td>
                        <td style="color: #27ae60; font-weight: bold;"><?php echo formatCurrency($trans['amount']); ?></td>
                        <td>
                            <span class="badge badge-info">
                                <i class="fas <?php echo $trans['payment_method'] == 'Cash' ? 'fa-money-bill' : 'fa-credit-card'; ?>"></i>
                                <?php echo $trans['payment_method']; ?>
                            </span>
                        </td>
                        <td><?php echo date('M d, Y h:i A', strtotime($trans['payment_date'])); ?></td>
                    </tr>
                    <?php endwhile; ?>
                    <?php if($transactions->num_rows == 0): ?>
                    <tr>
                        <td colspan="6" style="text-align: center; color: #999;">No payment transactions found</td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<style>
.card {
    box-shadow: 0 2px 8px rgba(0,0,0,0.08);
}
.filter-bar .form-group {
    margin-bottom: 0;
}
.filter-bar label {
    font-size: 12px;
    margin-bottom: 4px;
    color: #666;
}
.btn-sm {
    padding: 5px 12px;
    font-size: 12px;
}
</style>

<script>
function exportToCSV() {
    let csv = [];
    let rows = document.querySelectorAll('#transactionsTable tr');
    
    for (let row of rows) {
        let rowData = [];
        let cols = row.querySelectorAll('th, td');
        for (let col of cols) {
            rowData.push('"' + col.innerText.replace(/"/g, '""') + '"');
        }
        csv.push(rowData.join(','));
    }
    
    let blob = new Blob([csv.join('\n')], { type: 'text/csv' });
    let url = URL.createObjectURL(blob);
    let a = document.createElement('a');
    a.href = url;
    a.download = 'transactions_<?php echo date('Ymd'); ?>.csv';
    a.click();
    URL.revokeObjectURL(url);
}
</script>

<?php include 'includes/footer.php'; ?>