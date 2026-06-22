<?php
require_once 'config/database.php';
require_once 'includes/functions.php';
requireLogin();

$booking_id = $_GET['id'] ?? 0;

$booking = $conn->query("SELECT b.*, CONCAT(g.first_name, ' ', g.last_name) as guest_name 
                          FROM bookings b 
                          JOIN guests g ON b.guest_id = g.guest_id 
                          WHERE b.booking_id = $booking_id")->fetch_assoc();

$payment = $conn->query("SELECT * FROM payments WHERE booking_id = $booking_id ORDER BY payment_id DESC LIMIT 1")->fetch_assoc();
?>
<?php include 'includes/header.php'; ?>

<div style="max-width: 600px; margin: 50px auto; text-align: center;">
    <div class="form-container">
        <i class="fas fa-check-circle" style="font-size: 80px; color: #27ae60; margin-bottom: 20px;"></i>
        <h2 style="color: #27ae60;">Checkout Successful!</h2>
        <p style="margin: 20px 0;">Guest <?php echo htmlspecialchars($booking['guest_name']); ?> has been checked out.</p>
        
        <?php if ($payment): ?>
        <div style="background: #f8f9fa; padding: 20px; border-radius: 12px; margin: 20px 0;">
            <p><strong>Invoice Number:</strong> <?php echo $payment['invoice_number']; ?></p>
            <p><strong>Total Amount Paid:</strong> <?php echo formatCurrency($payment['amount']); ?></p>
            <p><strong>Payment Method:</strong> <?php echo $payment['payment_method']; ?></p>
        </div>
        <?php endif; ?>
        
        <div style="display: flex; gap: 15px; justify-content: center;">
            <a href="invoice.php?id=<?php echo $booking_id; ?>" class="btn btn-primary">View Invoice</a>
            <a href="dashboard.php" class="btn btn-success">Back to Dashboard</a>
            <a href="bookings.php" class="btn btn-secondary">View Bookings</a>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>