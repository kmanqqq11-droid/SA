<?php
require_once 'config/database.php';
require_once 'includes/functions.php';
requireLogin();

$page_title = 'Dashboard';
$stats = getDashboardStats($conn);
$recent_bookings = getRecentBookings($conn, 5);
$pending_tasks = $conn->query("SELECT h.*, r.room_number FROM housekeeping h JOIN rooms r ON h.room_id = r.room_id WHERE h.status = 'Pending' ORDER BY 
    CASE h.priority 
        WHEN 'Urgent' THEN 1 
        WHEN 'High' THEN 2 
        WHEN 'Normal' THEN 3 
        WHEN 'Low' THEN 4 
    END LIMIT 5");
$today_checkins = $conn->query("SELECT b.*, CONCAT(g.first_name, ' ', g.last_name) as guest_name, r.room_number 
                                FROM bookings b 
                                JOIN guests g ON b.guest_id = g.guest_id 
                                JOIN rooms r ON b.room_id = r.room_id 
                                WHERE b.check_in = CURDATE() AND b.status = 'Confirmed'");
$recent_payments = $conn->query("SELECT p.*, CONCAT(g.first_name, ' ', g.last_name) as guest_name 
                                 FROM payments p 
                                 JOIN bookings b ON p.booking_id = b.booking_id 
                                 JOIN guests g ON b.guest_id = g.guest_id 
                                 WHERE p.payment_status = 'Completed' 
                                 ORDER BY p.payment_date DESC LIMIT 5");
?>
<?php include 'includes/header.php'; ?>

<style>
    /* Dashboard Styles */
    .stats-grid-new {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 20px;
        margin-bottom: 30px;
    }
    .stat-card-new {
        background: white;
        border-radius: 16px;
        padding: 20px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        transition: all 0.3s;
    }
    .stat-card-new:hover {
        transform: translateY(-3px);
        box-shadow: 0 8px 25px rgba(0,0,0,0.1);
    }
    .stat-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 15px;
    }
    .stat-header h4 {
        font-size: 13px;
        color: #666;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    .stat-header i {
        font-size: 28px;
        opacity: 0.3;
    }
    .stat-number-new {
        font-size: 32px;
        font-weight: 800;
        margin-bottom: 5px;
        color: #2c3e50;
    }
    .stat-footer {
        font-size: 12px;
        color: #888;
        margin-top: 10px;
        padding-top: 10px;
        border-top: 1px solid #eee;
    }
    .section-card {
        background: white;
        border-radius: 16px;
        overflow: hidden;
        box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        margin-bottom: 25px;
    }
    .section-title-new {
        background: #2c3e50;
        color: white;
        padding: 15px 20px;
        font-weight: 600;
        font-size: 16px;
    }
    .section-title-new i {
        margin-right: 10px;
    }
    .section-title-new a {
        float: right;
        font-size: 12px;
        color: #ecf0f1;
        text-decoration: none;
    }
    .section-title-new a:hover {
        text-decoration: underline;
    }
    .table-new {
        width: 100%;
        padding: 0;
    }
    .booking-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 12px 20px;
        border-bottom: 1px solid #f0f0f0;
        transition: background 0.2s;
    }
    .booking-row:hover {
        background: #f8f9fa;
    }
    .booking-info .name {
        font-weight: 600;
        margin-bottom: 4px;
        color: #2c3e50;
    }
    .booking-info .details {
        font-size: 12px;
        color: #888;
    }
    .booking-status {
        text-align: right;
    }
    .booking-amount {
        font-weight: 700;
        color: #27ae60;
        margin-top: 4px;
        font-size: 14px;
    }
    .task-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 12px 20px;
        border-bottom: 1px solid #f0f0f0;
    }
    .priority-badge {
        padding: 4px 10px;
        border-radius: 20px;
        font-size: 11px;
        font-weight: 600;
    }
    .priority-Urgent { background: #e74c3c; color: white; }
    .priority-High { background: #f39c12; color: white; }
    .priority-Normal { background: #3498db; color: white; }
    .priority-Low { background: #27ae60; color: white; }
    .checkin-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 12px 20px;
        border-bottom: 1px solid #f0f0f0;
    }
    .btn-checkin {
        background: #27ae60;
        color: white;
        border: none;
        padding: 5px 15px;
        border-radius: 20px;
        font-size: 12px;
        cursor: pointer;
        text-decoration: none;
        display: inline-block;
    }
    .btn-checkin:hover {
        background: #219a52;
    }
    .empty-state {
        text-align: center;
        padding: 40px;
        color: #999;
    }
    .two-columns {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 25px;
    }
    @media (max-width: 768px) {
        .two-columns {
            grid-template-columns: 1fr;
        }
    }
</style>

<!-- Statistics Cards -->
<div class="stats-grid-new">
    <div class="stat-card-new">
        <div class="stat-header">
            <h4>Total Rooms</h4>
            <i class="fas fa-bed"></i>
        </div>
        <div class="stat-number-new"><?php echo $stats['total_rooms']; ?></div>
        <div class="stat-footer">
            <i class="fas fa-check-circle" style="color: #27ae60;"></i> <?php echo $stats['available_rooms']; ?> Available
        </div>
    </div>
    <div class="stat-card-new">
        <div class="stat-header">
            <h4>Occupied Rooms</h4>
            <i class="fas fa-user-check"></i>
        </div>
        <div class="stat-number-new"><?php echo $stats['occupied_rooms']; ?></div>
        <div class="stat-footer">
            <i class="fas fa-percent"></i> <?php echo $stats['total_rooms'] > 0 ? round(($stats['occupied_rooms'] / $stats['total_rooms']) * 100) : 0; ?>% Occupancy
        </div>
    </div>
    <div class="stat-card-new">
        <div class="stat-header">
            <h4>Total Guests</h4>
            <i class="fas fa-users"></i>
        </div>
        <div class="stat-number-new"><?php echo $stats['total_guests']; ?></div>
        <div class="stat-footer">
            <i class="fas fa-chart-line"></i> Registered members
        </div>
    </div>
    <div class="stat-card-new">
        <div class="stat-header">
            <h4>Today's Check-ins</h4>
            <i class="fas fa-sign-in-alt"></i>
        </div>
        <div class="stat-number-new"><?php echo $stats['today_checkins']; ?></div>
        <div class="stat-footer">
            <i class="fas fa-clock"></i> Expecting <?php echo $stats['today_checkouts']; ?> checkouts
        </div>
    </div>
    <div class="stat-card-new">
        <div class="stat-header">
            <h4>Today's Revenue</h4>
            <i class="fas fa-dollar-sign"></i>
        </div>
        <div class="stat-number-new" style="color: #27ae60;"><?php echo formatCurrency($stats['today_revenue']); ?></div>
        <div class="stat-footer">
            <i class="fas fa-chart-line"></i> Total: <?php echo formatCurrency($stats['total_revenue'] ?? 0); ?>
        </div>
    </div>
</div>

<!-- Two Columns Layout -->
<div class="two-columns">
    
    <!-- Recent Bookings Column -->
    <div class="section-card">
        <div class="section-title-new">
            <i class="fas fa-calendar-alt"></i> Recent Bookings
            <a href="bookings.php">View All →</a>
        </div>
        <div class="table-new">
            <?php if($recent_bookings->num_rows > 0): ?>
                <?php while($booking = $recent_bookings->fetch_assoc()): ?>
                <div class="booking-row">
                    <div class="booking-info">
                        <div class="name"><?php echo htmlspecialchars($booking['guest_name']); ?></div>
                        <div class="details">
                            Room <?php echo $booking['room_number']; ?> • 
                            <?php echo date('M d', strtotime($booking['check_in'])); ?> - <?php echo date('M d', strtotime($booking['check_out'])); ?>
                        </div>
                    </div>
                    <div class="booking-status">
                        <div><?php echo getBookingStatusBadge($booking['status']); ?></div>
                        <div class="booking-amount"><?php echo formatCurrency($booking['total_amount']); ?></div>
                    </div>
                </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-calendar-times" style="font-size: 40px; margin-bottom: 10px; display: block;"></i>
                    No recent bookings
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Pending Housekeeping Column -->
    <div class="section-card">
        <div class="section-title-new">
            <i class="fas fa-broom"></i> Pending Housekeeping
            <a href="housekeeping.php">View All →</a>
        </div>
        <div class="table-new">
            <?php if($pending_tasks->num_rows > 0): ?>
                <?php while($task = $pending_tasks->fetch_assoc()): ?>
                <div class="task-row">
                    <div>
                        <strong>Room <?php echo $task['room_number']; ?></strong>
                        <div style="font-size: 12px; color: #888;"><?php echo $task['task_type']; ?></div>
                    </div>
                    <div>
                        <span class="priority-badge priority-<?php echo $task['priority']; ?>">
                            <?php echo $task['priority']; ?>
                        </span>
                    </div>
                </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-check-circle" style="font-size: 40px; margin-bottom: 10px; display: block; color: #27ae60;"></i>
                    All rooms are clean!
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Second Row: Today's Check-ins & Recent Payments -->
<div class="two-columns">
    
    <!-- Today's Expected Check-ins -->
    <div class="section-card">
        <div class="section-title-new">
            <i class="fas fa-sign-in-alt"></i> Today's Expected Check-ins
        </div>
        <div class="table-new">
            <?php if($today_checkins->num_rows > 0): ?>
                <?php while($checkin = $today_checkins->fetch_assoc()): ?>
                <div class="checkin-row">
                    <div>
                        <strong><?php echo htmlspecialchars($checkin['guest_name']); ?></strong>
                        <div style="font-size: 12px; color: #888;">Room <?php echo $checkin['room_number']; ?></div>
                    </div>
                    <a href="checkin.php?id=<?php echo $checkin['booking_id']; ?>" class="btn-checkin">
                        <i class="fas fa-check"></i> Check In
                    </a>
                </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-check-circle" style="font-size: 40px; margin-bottom: 10px; display: block; color: #27ae60;"></i>
                    No check-ins scheduled for today
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Recent Payments -->
    <div class="section-card">
        <div class="section-title-new">
            <i class="fas fa-credit-card"></i> Recent Payments
            <a href="payments.php">View All →</a>
        </div>
        <div class="table-new">
            <?php if($recent_payments->num_rows > 0): ?>
                <?php while($payment = $recent_payments->fetch_assoc()): ?>
                <div class="booking-row">
                    <div class="booking-info">
                        <div class="name"><?php echo htmlspecialchars($payment['guest_name']); ?></div>
                        <div class="details">
                            <?php echo $payment['payment_method']; ?> • 
                            <?php echo date('h:i A', strtotime($payment['payment_date'])); ?>
                        </div>
                    </div>
                    <div class="booking-status">
                        <div class="booking-amount"><?php echo formatCurrency($payment['amount']); ?></div>
                        <div style="font-size: 11px; color: #888;"><?php echo $payment['invoice_number']; ?></div>
                    </div>
                </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-credit-card" style="font-size: 40px; margin-bottom: 10px; display: block;"></i>
                    No recent payments
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>