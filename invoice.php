<?php
require_once 'config/database.php';
require_once 'includes/functions.php';
requireLogin();

$booking_id = intval($_GET['id'] ?? 0);
$booking = $conn->query("SELECT b.*, CONCAT(g.first_name, ' ', g.last_name) as guest_name, g.phone, g.email, g.address,
                          r.room_number, r.room_type, r.price_per_night
                          FROM bookings b
                          JOIN guests g ON b.guest_id = g.guest_id
                          JOIN rooms r ON b.room_id = r.room_id
                          WHERE b.booking_id = $booking_id")->fetch_assoc();

if (!$booking) { header('Location: bookings.php'); exit(); }

$payments = $conn->query("SELECT * FROM payments WHERE booking_id = $booking_id ORDER BY payment_date DESC");
$services = $conn->query("SELECT bs.*, s.service_name FROM booking_services bs JOIN services s ON bs.service_id = s.service_id WHERE bs.booking_id = $booking_id");

$page_title = 'Invoice - ' . $booking['booking_ref'];
?>
<?php include 'includes/header.php'; ?>

<div style="max-width: 800px; margin: 0 auto;">
    <div class="form-container">
        <div style="display: flex; justify-content: space-between; border-bottom: 2px solid var(--primary); padding-bottom: 20px; margin-bottom: 20px;">
            <div>
                <h2 style="color: var(--primary); margin:0;"><?php echo HOTEL_NAME; ?></h2>
                <p style="margin:5px 0; color:#666;"><?php echo HOTEL_ADDRESS; ?></p>
                <p style="margin:5px 0; color:#666;">Tel: <?php echo HOTEL_PHONE; ?> | <?php echo HOTEL_EMAIL; ?></p>
            </div>
            <div style="text-align:right;">
                <h2 style="color:#e74c3c; margin:0;">INVOICE</h2>
                <p style="margin:5px 0;"><strong>Booking: <?php echo $booking['booking_ref']; ?></strong></p>
                <p style="margin:5px 0; color:#666;">Date: <?php echo date('F d, Y'); ?></p>
            </div>
        </div>

        <div class="form-grid" style="margin-bottom:20px;">
            <div>
                <strong>Guest Information</strong><br>
                <?php echo htmlspecialchars($booking['guest_name']); ?><br>
                <?php echo $booking['phone']; ?><br>
                <?php echo $booking['email']; ?><br>
                <?php echo $booking['address']; ?>
            </div>
            <div>
                <strong>Stay Details</strong><br>
                Room: <?php echo $booking['room_number'] . ' - ' . $booking['room_type']; ?><br>
                Check In: <?php echo date('F d, Y', strtotime($booking['check_in'])); ?><br>
                Check Out: <?php echo date('F d, Y', strtotime($booking['check_out'])); ?><br>
                Nights: <?php echo calculateNights($booking['check_in'], $booking['check_out']); ?>
            </div>
        </div>

        <table class="data-table" style="margin-bottom:20px;">
            <thead><tr><th>Description</th><th style="text-align:right;">Amount</th></tr></thead>
            <tbody>
                <tr>
                    <td>Room Charges (<?php echo calculateNights($booking['check_in'], $booking['check_out']); ?> nights × <?php echo formatCurrency($booking['price_per_night']); ?>)</td>
                    <td style="text-align:right;"><?php echo formatCurrency($booking['subtotal']); ?></td>
                </tr>
                <?php while($s = $services->fetch_assoc()): ?>
                <tr>
                    <td><?php echo $s['service_name']; ?> × <?php echo $s['quantity']; ?></td>
                    <td style="text-align:right;"><?php echo formatCurrency($s['total']); ?></td>
                </tr>
                <?php endwhile; ?>
                <tr>
                    <td>Tax (10%)</td>
                    <td style="text-align:right;"><?php echo formatCurrency($booking['tax']); ?></td>
                </tr>
                <?php if ($booking['discount'] > 0): ?>
                <tr>
                    <td>Discount</td>
                    <td style="text-align:right; color:#27ae60;">-<?php echo formatCurrency($booking['discount']); ?></td>
                </tr>
                <?php endif; ?>
                <tr style="font-size:18px; font-weight:bold; background:#f8f9fa;">
                    <td>TOTAL</td>
                    <td style="text-align:right;"><?php echo formatCurrency($booking['total_amount']); ?></td>
                </tr>
                <tr style="color:#27ae60;">
                    <td>Paid</td>
                    <td style="text-align:right;"><?php echo formatCurrency($booking['paid_amount']); ?></td>
                </tr>
                <tr style="color:#e74c3c; font-weight:bold;">
                    <td>Balance Due</td>
                    <td style="text-align:right;"><?php echo formatCurrency($booking['total_amount'] - $booking['paid_amount']); ?></td>
                </tr>
            </tbody>
        </table>

        <div style="text-align:center; margin-top:30px; padding-top:20px; border-top:1px solid #eee;">
            <p>Thank you for choosing <?php echo HOTEL_NAME; ?>! We hope to see you again.</p>
            <div style="margin-top:15px; display:flex; gap:10px; justify-content:center;">
                <button onclick="window.print()" class="btn btn-primary"><i class="fas fa-print"></i> Print Invoice</button>
                <a href="bookings.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Back</a>
            </div>
        </div>
    </div>
</div>

<style>
@media print {
    .sidebar, .top-bar, button, a.btn { display: none !important; }
    .main-content { margin: 0 !important; }
}
</style>

<?php include 'includes/footer.php'; ?>
