<?php
require_once 'config/database.php';
require_once 'includes/functions.php';
requireLogin();

$page_title = 'Bookings';
$message = '';

// Handle status update
if (isset($_GET['action']) && isset($_GET['id'])) {
    $id = $_GET['id'];
    $action = $_GET['action'];
    $status = '';
    if ($action == 'confirm') $status = 'Confirmed';
    if ($action == 'checkin') $status = 'Checked In';
    if ($action == 'checkout') $status = 'Checked Out';
    if ($action == 'cancel') $status = 'Cancelled';
    
    if ($status) {
        $conn->query("UPDATE bookings SET status = '$status' WHERE booking_id = $id");
        if ($status == 'Checked In') {
            $booking = $conn->query("SELECT room_id FROM bookings WHERE booking_id = $id")->fetch_assoc();
            $conn->query("UPDATE rooms SET status = 'Occupied' WHERE room_id = " . $booking['room_id']);
        }
        if ($status == 'Checked Out') {
            $booking = $conn->query("SELECT room_id FROM bookings WHERE booking_id = $id")->fetch_assoc();
            $conn->query("UPDATE rooms SET status = 'Cleaning' WHERE room_id = " . $booking['room_id']);
            $conn->query("INSERT INTO housekeeping (room_id, task_type, priority, status) VALUES (" . $booking['room_id'] . ", 'Checkout Cleaning', 'High', 'Pending')");
        }
        header('Location: bookings.php');
        exit();
    }
}

// Handle New Booking Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_booking'])) {
    $guest_id = $_POST['guest_id'];
    $room_id = $_POST['room_id'];
    $check_in = $_POST['check_in'];
    $check_out = $_POST['check_out'];
    $adults = $_POST['adults'];
    $children = $_POST['children'];
    $special_requests = $_POST['special_requests'];
    
    // Get room price
    $room = $conn->query("SELECT price_per_night FROM rooms WHERE room_id = $room_id")->fetch_assoc();
    $nights = calculateNights($check_in, $check_out);
    $subtotal = $room['price_per_night'] * $nights;
    $tax = $subtotal * 0.1;
    $total = $subtotal + $tax;
    
    $stmt = $conn->prepare("INSERT INTO bookings (guest_id, room_id, check_in, check_out, adults, children, subtotal, tax, total_amount, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'Confirmed')");
    $stmt->bind_param("iissiiddd", $guest_id, $room_id, $check_in, $check_out, $adults, $children, $subtotal, $tax, $total);
    
    if ($stmt->execute()) {
        $conn->query("UPDATE rooms SET status = 'Booked' WHERE room_id = $room_id");
        $message = '<div class="alert alert-success"><i class="fas fa-check-circle"></i> Booking created successfully!</div>';
    } else {
        $message = '<div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> Error creating booking.</div>';
    }
}

$bookings = $conn->query("SELECT b.*, CONCAT(g.first_name, ' ', g.last_name) as guest_name, g.email, g.phone, r.room_number, r.room_type 
                          FROM bookings b 
                          JOIN guests g ON b.guest_id = g.guest_id 
                          JOIN rooms r ON b.room_id = r.room_id 
                          ORDER BY b.booking_date DESC");

// Get data for modal dropdowns
$guests = $conn->query("SELECT guest_id, first_name, last_name, email FROM guests ORDER BY first_name");
$available_rooms = $conn->query("SELECT * FROM rooms WHERE status = 'Available' OR status = 'Booked' ORDER BY room_number");
?>
<?php include 'includes/header.php'; ?>

<style>
    .page-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 25px;
        flex-wrap: wrap;
        gap: 15px;
    }
    .page-title-new {
        font-size: 28px;
        font-weight: 700;
        color: #2c3e50;
    }
    .page-title-new i {
        margin-right: 12px;
        color: #2c3e50;
        font-size: 28px;
    }
    .btn-new {
        background: #2c3e50;
        color: white;
        padding: 12px 24px;
        border-radius: 10px;
        text-decoration: none;
        transition: all 0.3s;
        display: inline-flex;
        align-items: center;
        gap: 10px;
        font-size: 15px;
        font-weight: 600;
        border: none;
        cursor: pointer;
    }
    .btn-new:hover {
        background: #1a252f;
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(0,0,0,0.15);
    }
    .table-container {
        background: white;
        border-radius: 16px;
        overflow-x: auto;
        box-shadow: 0 2px 10px rgba(0,0,0,0.05);
    }
    .data-table-new {
        width: 100%;
        border-collapse: collapse;
        min-width: 1000px;
    }
    .data-table-new thead {
        background: #2c3e50;
        color: white;
    }
    .data-table-new th {
        padding: 16px 15px;
        text-align: left;
        font-weight: 600;
        font-size: 14px;
    }
    .data-table-new td {
        padding: 15px;
        border-bottom: 1px solid #f0f0f0;
        vertical-align: middle;
        font-size: 14px;
    }
    .data-table-new tbody tr:hover {
        background: #f8f9fa;
    }
    .booking-ref {
        font-weight: 700;
        color: #2c3e50;
        font-size: 15px;
    }
    .guest-info {
        display: flex;
        flex-direction: column;
    }
    .guest-name {
        font-weight: 700;
        margin-bottom: 4px;
        font-size: 15px;
    }
    .guest-email {
        font-size: 12px;
        color: #888;
    }
    .room-info {
        display: flex;
        flex-direction: column;
    }
    .room-number {
        font-weight: 700;
        font-size: 15px;
    }
    .room-type {
        font-size: 12px;
        color: #888;
    }
    .action-buttons {
        display: flex;
        gap: 8px;
        flex-wrap: wrap;
    }
    .btn-action {
        padding: 8px 16px;
        border-radius: 25px;
        font-size: 12px;
        font-weight: 600;
        text-decoration: none;
        transition: all 0.2s;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        border: none;
        cursor: pointer;
    }
    .btn-action:hover {
        transform: translateY(-2px);
        box-shadow: 0 3px 8px rgba(0,0,0,0.2);
    }
    .btn-confirm { background: #27ae60; color: white; }
    .btn-checkin { background: #3498db; color: white; }
    .btn-checkout { background: #f39c12; color: white; }
    .btn-cancel { background: #e74c3c; color: white; }
    .btn-invoice { background: #9b59b6; color: white; }
    .status-badge-new {
        padding: 6px 14px;
        border-radius: 25px;
        font-size: 12px;
        font-weight: 600;
        display: inline-block;
        text-align: center;
        min-width: 100px;
    }
    .status-Pending { background: #f39c12; color: white; }
    .status-Confirmed { background: #27ae60; color: white; }
    .status-Checked\ In { background: #3498db; color: white; }
    .status-Checked\ Out { background: #6c757d; color: white; }
    .status-Cancelled { background: #e74c3c; color: white; }
    .amount {
        font-weight: 800;
        color: #27ae60;
        font-size: 16px;
    }
    .date-cell {
        font-size: 13px;
        white-space: nowrap;
    }
    .alert {
        padding: 15px 20px;
        border-radius: 12px;
        margin-bottom: 20px;
    }
    .alert-success {
        background: #d4edda;
        color: #155724;
        border: 1px solid #c3e6cb;
    }
    .alert-danger {
        background: #f8d7da;
        color: #721c24;
        border: 1px solid #f5c6cb;
    }
    
    /* Modal Styles */
    .modal {
        display: none;
        position: fixed;
        z-index: 10000;
        left: 0;
        top: 0;
        width: 100%;
        height: 100%;
        background: rgba(0,0,0,0.5);
        animation: fadeIn 0.3s ease;
    }
    @keyframes fadeIn {
        from { opacity: 0; }
        to { opacity: 1; }
    }
    .modal-content {
        background: white;
        margin: 3% auto;
        width: 90%;
        max-width: 650px;
        border-radius: 20px;
        overflow: hidden;
        animation: slideDown 0.3s ease;
    }
    @keyframes slideDown {
        from {
            transform: translateY(-50px);
            opacity: 0;
        }
        to {
            transform: translateY(0);
            opacity: 1;
        }
    }
    .modal-header {
        background: #2c3e50;
        color: white;
        padding: 20px 25px;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    .modal-header h3 {
        margin: 0;
        font-size: 18px;
    }
    .modal-header h3 i {
        margin-right: 10px;
    }
    .close {
        font-size: 28px;
        cursor: pointer;
        transition: all 0.2s;
    }
    .close:hover {
        opacity: 0.7;
    }
    .modal-body {
        padding: 25px;
        max-height: 70vh;
        overflow-y: auto;
    }
    .modal-footer {
        padding: 20px 25px;
        border-top: 1px solid #eee;
        text-align: right;
        display: flex;
        gap: 10px;
        justify-content: flex-end;
    }
    .form-row {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 20px;
        margin-bottom: 15px;
    }
    .form-group {
        margin-bottom: 15px;
    }
    .form-group label {
        display: block;
        margin-bottom: 8px;
        font-weight: 600;
        font-size: 13px;
        color: #2c3e50;
    }
    .form-control {
        width: 100%;
        padding: 10px 12px;
        border: 1px solid #ddd;
        border-radius: 8px;
        font-size: 14px;
    }
    .form-control:focus {
        outline: none;
        border-color: #2c3e50;
    }
    .full-width {
        grid-column: span 2;
    }
    .btn-modal {
        background: #2c3e50;
        color: white;
        padding: 10px 24px;
        border-radius: 8px;
        border: none;
        cursor: pointer;
        font-weight: 600;
    }
    .btn-modal:hover {
        background: #1a252f;
    }
    .btn-cancel {
        background: #95a5a6;
    }
    .btn-cancel:hover {
        background: #7f8c8d;
    }
    @media (max-width: 768px) {
        .form-row {
            grid-template-columns: 1fr;
        }
        .full-width {
            grid-column: span 1;
        }
    }
</style>

<?php echo $message; ?>

<div class="page-header">
    <div class="page-title-new">
        <i class="fas fa-calendar-alt"></i> All Bookings
    </div>
    <button onclick="openBookingModal()" class="btn-new">
        <i class="fas fa-plus-circle"></i> New Booking
    </button>
</div>

<div class="table-container">
    <table class="data-table-new">
        <thead>
            <tr>
                <th>Booking Ref</th>
                <th>Guest</th>
                <th>Contact</th>
                <th>Room</th>
                <th>Check In</th>
                <th>Check Out</th>
                <th>Total</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if($bookings->num_rows > 0): ?>
                <?php while($booking = $bookings->fetch_assoc()): ?>
                <tr>
                    <td class="booking-ref"><?php echo $booking['booking_ref']; ?></td>
                    <td>
                        <div class="guest-info">
                            <span class="guest-name"><?php echo htmlspecialchars($booking['guest_name']); ?></span>
                            <span class="guest-email"><?php echo $booking['email']; ?></span>
                        </div>
                    </td>
                    <td class="contact-cell"><?php echo $booking['phone']; ?></td>
                    <td>
                        <div class="room-info">
                            <span class="room-number">Room <?php echo $booking['room_number']; ?></span>
                            <span class="room-type"><?php echo $booking['room_type']; ?></span>
                        </div>
                    </td>
                    <td class="date-cell"><?php echo date('M d, Y', strtotime($booking['check_in'])); ?></td>
                    <td class="date-cell"><?php echo date('M d, Y', strtotime($booking['check_out'])); ?></td>
                    <td class="amount"><?php echo formatCurrency($booking['total_amount']); ?></td>
                    <td>
                        <?php
                        $status_class = str_replace(' ', ' ', $booking['status']);
                        if($booking['status'] == 'Checked Out') $status_class = 'Checked Out';
                        ?>
                        <span class="status-badge-new status-<?php echo $status_class; ?>">
                            <?php echo $booking['status']; ?>
                        </span>
                    </td>
                    <td>
                        <div class="action-buttons">
                            <?php if($booking['status'] == 'Pending'): ?>
                                <a href="?action=confirm&id=<?php echo $booking['booking_id']; ?>" class="btn-action btn-confirm" onclick="return confirm('Confirm this booking?')">
                                    <i class="fas fa-check"></i> Confirm
                                </a>
                                <a href="?action=cancel&id=<?php echo $booking['booking_id']; ?>" class="btn-action btn-cancel" onclick="return confirm('Cancel this booking?')">
                                    <i class="fas fa-times"></i> Cancel
                                </a>
                            <?php elseif($booking['status'] == 'Confirmed'): ?>
                                <a href="?action=checkin&id=<?php echo $booking['booking_id']; ?>" class="btn-action btn-checkin" onclick="return confirm('Check in this guest?')">
                                    <i class="fas fa-sign-in-alt"></i> Check In
                                </a>
                                <a href="?action=cancel&id=<?php echo $booking['booking_id']; ?>" class="btn-action btn-cancel" onclick="return confirm('Cancel this booking?')">
                                    <i class="fas fa-times"></i> Cancel
                                </a>
                            <?php elseif($booking['status'] == 'Checked In'): ?>
                                <a href="?action=checkout&id=<?php echo $booking['booking_id']; ?>" class="btn-action btn-checkout" onclick="return confirm('Check out this guest?')">
                                    <i class="fas fa-sign-out-alt"></i> Check Out
                                </a>
                            <?php endif; ?>
                            <a href="invoice.php?id=<?php echo $booking['booking_id']; ?>" class="btn-action btn-invoice">
                                <i class="fas fa-file-invoice"></i> Invoice
                            </a>
                        </div>
                    </td>
                </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="9" style="text-align: center; padding: 60px; color: #999;">
                        <i class="fas fa-calendar-times" style="font-size: 64px; margin-bottom: 20px; display: block;"></i>
                        <h3>No Bookings Found</h3>
                        <button onclick="openBookingModal()" style="background: #2c3e50; color: white; border: none; padding: 10px 20px; border-radius: 8px; margin-top: 15px; cursor: pointer;">
                            <i class="fas fa-plus"></i> Create First Booking
                        </button>
                    </td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<!-- New Booking Modal -->
<div id="bookingModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3><i class="fas fa-plus-circle"></i> Create New Booking</h3>
            <span class="close" onclick="closeBookingModal()">&times;</span>
        </div>
        <form method="POST" action="">
            <div class="modal-body">
                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-user"></i> Select Guest *</label>
                        <select name="guest_id" class="form-control" required>
                            <option value="">-- Select Guest --</option>
                            <?php 
                            $guests->data_seek(0);
                            while($guest = $guests->fetch_assoc()): 
                            ?>
                            <option value="<?php echo $guest['guest_id']; ?>">
                                <?php echo htmlspecialchars($guest['first_name'] . ' ' . $guest['last_name']); ?> - <?php echo $guest['email']; ?>
                            </option>
                            <?php endwhile; ?>
                        </select>
                        <a href="new_guest.php" target="_blank" style="font-size: 12px; margin-top: 5px; display: inline-block;">+ Add New Guest</a>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-bed"></i> Select Room *</label>
                        <select name="room_id" class="form-control" required>
                            <option value="">-- Select Room --</option>
                            <?php 
                            $available_rooms->data_seek(0);
                            while($room = $available_rooms->fetch_assoc()): 
                            ?>
                            <option value="<?php echo $room['room_id']; ?>">
                                Room <?php echo $room['room_number']; ?> - <?php echo $room['room_type']; ?> (<?php echo formatCurrency($room['price_per_night']); ?>/night)
                            </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-calendar-alt"></i> Check In Date *</label>
                        <input type="date" name="check_in" id="check_in" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-calendar-alt"></i> Check Out Date *</label>
                        <input type="date" name="check_out" id="check_out" class="form-control" required>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-user-friends"></i> Adults *</label>
                        <input type="number" name="adults" class="form-control" min="1" max="10" value="1" required>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-child"></i> Children</label>
                        <input type="number" name="children" class="form-control" min="0" max="5" value="0">
                    </div>
                </div>
                <div class="form-group full-width">
                    <label><i class="fas fa-comment"></i> Special Requests</label>
                    <textarea name="special_requests" class="form-control" rows="3" placeholder="Any special requests or notes..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-modal btn-cancel" onclick="closeBookingModal()">Cancel</button>
                <button type="submit" name="create_booking" class="btn-modal">Create Booking</button>
            </div>
        </form>
    </div>
</div>

<script>
    function openBookingModal() {
        document.getElementById('bookingModal').style.display = 'block';
    }
    function closeBookingModal() {
        document.getElementById('bookingModal').style.display = 'none';
    }
    window.onclick = function(event) {
        var modal = document.getElementById('bookingModal');
        if (event.target == modal) {
            closeBookingModal();
        }
    }
    
    // Set min dates
    var today = new Date().toISOString().split('T')[0];
    document.getElementById('check_in').min = today;
    document.getElementById('check_out').min = today;
    
    document.getElementById('check_in').addEventListener('change', function() {
        document.getElementById('check_out').min = this.value;
    });
</script>

<?php include 'includes/footer.php'; ?>