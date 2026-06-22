<?php
require_once 'config/database.php';
require_once 'includes/functions.php';
requireLogin();

$page_title = 'Check Out';
$message = '';
$booking_id = $_GET['id'] ?? 0;

// Get booking details
$booking = $conn->query("SELECT b.*, CONCAT(g.first_name, ' ', g.last_name) as guest_name, 
                          g.email, g.phone, r.room_number, r.room_type, r.price_per_night
                          FROM bookings b 
                          JOIN guests g ON b.guest_id = g.guest_id 
                          JOIN rooms r ON b.room_id = r.room_id 
                          WHERE b.booking_id = $booking_id AND b.status = 'Checked In'")->fetch_assoc();

if (!$booking) {
    header('Location: bookings.php');
    exit();
}

$nights = calculateNights($booking['check_in'], $booking['check_out']);
$room_total = $booking['price_per_night'] * $nights;
$tax = $room_total * 0.1;
$subtotal = $room_total;
$total = $room_total + $tax;

// Process Checkout
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $extra_charges = $_POST['extra_charges'] ?? 0;
    $payment_method = $_POST['payment_method'];
    
    // Calculate final amounts
    $final_subtotal = $room_total + $extra_charges;
    $final_tax = $final_subtotal * 0.1;
    $final_total = $final_subtotal + $final_tax;
    $invoice_number = 'INV-' . date('Ymd') . '-' . rand(1000, 9999);
    
    // 1. Insert payment record
    $stmt = $conn->prepare("INSERT INTO payments (booking_id, invoice_number, amount, payment_method, payment_status, payment_date, notes) 
                            VALUES (?, ?, ?, ?, 'Completed', NOW(), ?)");
    $notes = "Room: $" . $room_total . " | Extra: $" . $extra_charges . " | Tax: $" . $final_tax;
    $stmt->bind_param("isdss", $booking_id, $invoice_number, $final_total, $payment_method, $notes);
    
    if (!$stmt->execute()) {
        die("Payment insert error: " . $stmt->error);
    }
    
    // 2. Update booking status
    $conn->query("UPDATE bookings SET status = 'Checked Out', paid_amount = $final_total WHERE booking_id = $booking_id");
    
    // 3. Update room status to cleaning
    $conn->query("UPDATE rooms SET status = 'Cleaning' WHERE room_id = " . $booking['room_id']);
    
    // 4. Create housekeeping task
    $conn->query("INSERT INTO housekeeping (room_id, task_type, priority, status, notes) 
                  VALUES (" . $booking['room_id'] . ", 'Checkout Cleaning', 'High', 'Pending', 'Room needs cleaning after guest checkout')");
    
    // 5. Update guest total spent
// Update guest total spent - make sure this line exists
    $conn->query("UPDATE guests SET total_stays = total_stays + 1, total_spent = COALESCE(total_spent, 0) + $final_total WHERE guest_id = " . $booking['guest_id']);    
    // Set success message in session
    $_SESSION['checkout_success'] = true;
    $_SESSION['last_invoice'] = $invoice_number;
    $_SESSION['last_total'] = $final_total;
    
    // Redirect to success page
    header('Location: checkout_success.php?id=' . $booking_id);
    exit();
}
?>
<?php include 'includes/header.php'; ?>

<div class="checkout-container" style="max-width: 800px; margin: 0 auto;">
    <div class="form-container">
        <h2 style="color: var(--primary); margin-bottom: 20px;">
            <i class="fas fa-sign-out-alt"></i> Check Out Guest
        </h2>
        
        <!-- Guest Info -->
        <div style="background: #f8f9fa; padding: 20px; border-radius: 12px; margin-bottom: 25px;">
            <h3 style="margin-bottom: 15px;"><i class="fas fa-user"></i> Guest Information</h3>
            <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 10px;">
                <div><strong>Name:</strong> <?php echo htmlspecialchars($booking['guest_name']); ?></div>
                <div><strong>Email:</strong> <?php echo $booking['email']; ?></div>
                <div><strong>Phone:</strong> <?php echo $booking['phone']; ?></div>
                <div><strong>Room:</strong> <?php echo $booking['room_number'] . ' - ' . $booking['room_type']; ?></div>
                <div><strong>Check In:</strong> <?php echo date('M d, Y', strtotime($booking['check_in'])); ?></div>
                <div><strong>Check Out:</strong> <?php echo date('M d, Y', strtotime($booking['check_out'])); ?></div>
                <div><strong>Nights:</strong> <?php echo $nights; ?></div>
                <div><strong>Rate/Night:</strong> <?php echo formatCurrency($booking['price_per_night']); ?></div>
            </div>
        </div>
        
        <form method="POST" id="checkoutForm">
            <!-- Extra Services -->
            <div style="margin-bottom: 25px;">
                <h3><i class="fas fa-concierge-bell"></i> Additional Services</h3>
                <div class="form-group">
                    <label>Extra Charges (Food, Spa, Laundry, etc.)</label>
                    <input type="number" name="extra_charges" id="extra_charges" class="form-control" step="0.01" value="0" oninput="calculateTotal()">
                </div>
            </div>
            
            <!-- Payment Method -->
            <div style="margin-bottom: 25px;">
                <h3><i class="fas fa-credit-card"></i> Payment Method</h3>
                <div class="form-group">
                    <select name="payment_method" class="form-control" required>
                        <option value="Cash">💵 Cash</option>
                        <option value="Credit Card">💳 Credit Card</option>
                        <option value="Debit Card">💳 Debit Card</option>
                        <option value="Bank Transfer">🏦 Bank Transfer</option>
                        <option value="Mobile Payment">📱 Mobile Payment</option>
                    </select>
                </div>
            </div>
            
            <!-- Invoice Summary -->
            <div style="background: linear-gradient(135deg, #1e3c72, #2a5298); color: white; padding: 25px; border-radius: 12px; margin-bottom: 25px;">
                <h3 style="margin-bottom: 20px; text-align: center;">INVOICE SUMMARY</h3>
                <div style="display: flex; justify-content: space-between; margin-bottom: 15px; padding-bottom: 15px; border-bottom: 1px solid rgba(255,255,255,0.2);">
                    <span>Room Charges (<?php echo $nights; ?> nights × <?php echo formatCurrency($booking['price_per_night']); ?>)</span>
                    <strong id="room_total"><?php echo formatCurrency($room_total); ?></strong>
                </div>
                <div style="display: flex; justify-content: space-between; margin-bottom: 15px; padding-bottom: 15px; border-bottom: 1px solid rgba(255,255,255,0.2);">
                    <span>Extra Charges</span>
                    <strong id="extra_display">$0.00</strong>
                </div>
                <div style="display: flex; justify-content: space-between; margin-bottom: 15px; padding-bottom: 15px; border-bottom: 1px solid rgba(255,255,255,0.2);">
                    <span>Subtotal</span>
                    <strong id="subtotal_display"><?php echo formatCurrency($room_total); ?></strong>
                </div>
                <div style="display: flex; justify-content: space-between; margin-bottom: 15px; padding-bottom: 15px; border-bottom: 1px solid rgba(255,255,255,0.2);">
                    <span>Tax (10%)</span>
                    <strong id="tax_display"><?php echo formatCurrency($tax); ?></strong>
                </div>
                <div style="display: flex; justify-content: space-between; font-size: 24px; font-weight: bold; margin-top: 15px;">
                    <span>TOTAL DUE</span>
                    <strong id="total_display" style="color: #ffc107;"><?php echo formatCurrency($total); ?></strong>
                </div>
            </div>
            
            <div style="display: flex; gap: 15px; justify-content: flex-end;">
                <a href="bookings.php" class="btn btn-secondary">Cancel</a>
                <button type="submit" class="btn btn-success" style="font-size: 16px; padding: 12px 30px;">
                    <i class="fas fa-check-circle"></i> Confirm Check Out & Payment
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function calculateTotal() {
    const nights = <?php echo $nights; ?>;
    const pricePerNight = <?php echo $booking['price_per_night']; ?>;
    const roomCharges = nights * pricePerNight;
    const extraCharges = parseFloat(document.getElementById('extra_charges').value) || 0;
    const subtotal = roomCharges + extraCharges;
    const tax = subtotal * 0.10;
    const total = subtotal + tax;
    
    document.getElementById('extra_display').textContent = '$' + extraCharges.toFixed(2);
    document.getElementById('subtotal_display').textContent = '$' + subtotal.toFixed(2);
    document.getElementById('tax_display').textContent = '$' + tax.toFixed(2);
    document.getElementById('total_display').textContent = '$' + total.toFixed(2);
}
</script>

<?php include 'includes/footer.php'; ?>