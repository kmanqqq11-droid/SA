<?php
require_once 'config/database.php';
require_once 'includes/functions.php';
requireLogin();

$page_title = 'New Booking';
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $guest_id = $_POST['guest_id'];
    $room_id = $_POST['room_id'];
    $check_in = $_POST['check_in'];
    $check_out = $_POST['check_out'];
    $adults = $_POST['adults'];
    $children = $_POST['children'];
    $special_requests = $_POST['special_requests'];
    
    $room = $conn->query("SELECT price_per_night FROM rooms WHERE room_id = $room_id")->fetch_assoc();
    $nights = calculateNights($check_in, $check_out);
    $subtotal = $room['price_per_night'] * $nights;
    $tax = $subtotal * 0.1;
    $total = $subtotal + $tax;
    
    $stmt = $conn->prepare("INSERT INTO bookings (guest_id, room_id, check_in, check_out, adults, children, subtotal, tax, total_amount, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'Pending')");
    $stmt->bind_param("iissiiddd", $guest_id, $room_id, $check_in, $check_out, $adults, $children, $subtotal, $tax, $total);
    
    if ($stmt->execute()) {
        $conn->query("UPDATE rooms SET status = 'Booked' WHERE room_id = $room_id");
        $message = '<div class="alert alert-success">Booking created successfully!</div>';
    } else {
        $message = '<div class="alert alert-danger">Error creating booking.</div>';
    }
}

$guests = $conn->query("SELECT guest_id, first_name, last_name, email FROM guests ORDER BY first_name");
$available_rooms = $conn->query("SELECT * FROM rooms WHERE status = 'Available'");
?>
<?php include 'includes/header.php'; ?>

<?php echo $message; ?>

<div class="form-container">
    <h2><i class="fas fa-plus-circle"></i> Create New Booking</h2>
    <form method="POST">
        <div class="form-grid">
            <div class="form-group">
                <label><i class="fas fa-user"></i> Guest</label>
                <select name="guest_id" class="form-control" required>
                    <option value="">Select Guest</option>
                    <?php while($guest = $guests->fetch_assoc()): ?>
                    <option value="<?php echo $guest['guest_id']; ?>"><?php echo htmlspecialchars($guest['first_name'] . ' ' . $guest['last_name'] . ' - ' . $guest['email']); ?></option>
                    <?php endwhile; ?>
                </select>
                <a href="new_guest.php" style="display: inline-block; margin-top: 5px;">+ Add New Guest</a>
            </div>
            
            <div class="form-group">
                <label><i class="fas fa-bed"></i> Room</label>
                <select name="room_id" class="form-control" required>
                    <option value="">Select Room</option>
                    <?php while($room = $available_rooms->fetch_assoc()): ?>
                    <option value="<?php echo $room['room_id']; ?>">Room <?php echo $room['room_number']; ?> - <?php echo $room['room_type']; ?> (<?php echo formatCurrency($room['price_per_night']); ?>/night)</option>
                    <?php endwhile; ?>
                </select>
            </div>
            
            <div class="form-group">
                <label><i class="fas fa-calendar-alt"></i> Check In Date</label>
                <input type="date" name="check_in" class="form-control" required>
            </div>
            
            <div class="form-group">
                <label><i class="fas fa-calendar-alt"></i> Check Out Date</label>
                <input type="date" name="check_out" class="form-control" required>
            </div>
            
            <div class="form-group">
                <label><i class="fas fa-user-friends"></i> Adults</label>
                <input type="number" name="adults" class="form-control" min="1" max="10" value="1" required>
            </div>
            
            <div class="form-group">
                <label><i class="fas fa-child"></i> Children</label>
                <input type="number" name="children" class="form-control" min="0" max="5" value="0">
            </div>
            
            <div class="form-group full-width">
                <label><i class="fas fa-comment"></i> Special Requests</label>
                <textarea name="special_requests" class="form-control" rows="3"></textarea>
            </div>
        </div>
        
        <div style="text-align: right; margin-top: 20px;">
            <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Create Booking</button>
            <a href="bookings.php" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
</div>

<?php include 'includes/footer.php'; ?>