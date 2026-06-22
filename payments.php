<?php
require_once 'config/database.php';
require_once 'includes/functions.php';
requireLogin();

$page_title = 'Payments';
$message = '';

// Process new payment
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['record_payment'])) {
    $booking_id     = intval($_POST['booking_id']);
    $amount         = floatval($_POST['amount']);
    $payment_method = $_POST['payment_method'];
    $notes          = $_POST['notes'];
    $invoice_number = 'INV-' . date('Ymd') . '-' . rand(1000, 9999);

    $stmt = $conn->prepare("INSERT INTO payments (booking_id, invoice_number, amount, payment_method, payment_status, payment_date, notes) VALUES (?,?,?,?,'Completed',NOW(),?)");
    $stmt->bind_param("idsss", $booking_id, $invoice_number, $amount, $payment_method, $notes);
    if ($stmt->execute()) {
        // Update paid amount on booking
        $conn->query("UPDATE bookings SET paid_amount = paid_amount + $amount WHERE booking_id = $booking_id");
        $message = '<div class="alert alert-success"><i class="fas fa-check-circle"></i> Payment recorded! Invoice: ' . $invoice_number . '</div>';
    } else {
        $message = '<div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> Error recording payment.</div>';
    }
}

$payments = $conn->query("SELECT p.*, b.booking_ref, CONCAT(g.first_name, ' ', g.last_name) as guest_name
                           FROM payments p
                           JOIN bookings b ON p.booking_id = b.booking_id
                           JOIN guests g ON b.guest_id = g.guest_id
                           ORDER BY p.payment_date DESC");

$pending_bookings = $conn->query("SELECT b.booking_id, b.booking_ref, b.total_amount, b.paid_amount, CONCAT(g.first_name, ' ', g.last_name) as guest_name
                                   FROM bookings b JOIN guests g ON b.guest_id = g.guest_id
                                   WHERE b.status IN ('Confirmed','Checked In','Checked Out')
                                   ORDER BY b.booking_date DESC");

// Get statistics
$total_paid = $conn->query("SELECT SUM(amount) as total FROM payments WHERE payment_status = 'Completed'")->fetch_assoc()['total'] ?? 0;
$today_paid = $conn->query("SELECT SUM(amount) as total FROM payments WHERE payment_status = 'Completed' AND DATE(payment_date) = CURDATE()")->fetch_assoc()['total'] ?? 0;
$transaction_count = $conn->query("SELECT COUNT(*) as count FROM payments WHERE payment_status = 'Completed'")->fetch_assoc()['count'] ?? 0;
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
    .stats-row {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 20px;
        margin-bottom: 30px;
    }
    .stat-box {
        background: white;
        border-radius: 16px;
        padding: 20px;
        text-align: center;
        box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        transition: all 0.3s;
    }
    .stat-box:hover {
        transform: translateY(-3px);
        box-shadow: 0 8px 25px rgba(0,0,0,0.1);
    }
    .stat-box .number {
        font-size: 32px;
        font-weight: 800;
        margin-bottom: 5px;
    }
    .stat-box .label {
        font-size: 13px;
        color: #888;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    .stat-box.total .number { color: #2c3e50; }
    .stat-box.today .number { color: #27ae60; }
    .stat-box.count .number { color: #3498db; }
    .table-container {
        background: white;
        border-radius: 16px;
        overflow-x: auto;
        box-shadow: 0 2px 10px rgba(0,0,0,0.05);
    }
    .data-table-new {
        width: 100%;
        border-collapse: collapse;
        min-width: 800px;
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
    .amount {
        font-weight: 700;
        color: #27ae60;
        font-size: 16px;
    }
    .invoice-number {
        font-weight: 700;
        color: #2c3e50;
    }
    .modal {
        display: none;
        position: fixed;
        z-index: 1000;
        left: 0;
        top: 0;
        width: 100%;
        height: 100%;
        background: rgba(0,0,0,0.5);
    }
    .modal-content {
        background: white;
        margin: 5% auto;
        width: 90%;
        max-width: 550px;
        border-radius: 16px;
        overflow: hidden;
        animation: slideDown 0.3s ease;
    }
    @keyframes slideDown {
        from { transform: translateY(-50px); opacity: 0; }
        to { transform: translateY(0); opacity: 1; }
    }
    .modal-header {
        background: #2c3e50;
        color: white;
        padding: 20px;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    .modal-header h3 {
        margin: 0;
        font-size: 18px;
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
    }
    .form-group {
        margin-bottom: 20px;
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
        padding: 12px;
        border: 1px solid #ddd;
        border-radius: 8px;
        font-size: 14px;
    }
    .form-control:focus {
        outline: none;
        border-color: #2c3e50;
    }
    .modal-footer {
        padding: 20px;
        border-top: 1px solid #eee;
        text-align: right;
        display: flex;
        gap: 10px;
        justify-content: flex-end;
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
    .badge {
        padding: 4px 12px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 500;
        display: inline-block;
    }
    .badge-success {
        background: #d4edda;
        color: #155724;
    }
    .method-badge {
        background: #e8f8f5;
        color: #27ae60;
        padding: 5px 12px;
        border-radius: 20px;
        font-size: 12px;
        display: inline-flex;
        align-items: center;
        gap: 5px;
    }
</style>

<?php echo $message; ?>

<div class="page-header">
    <div class="page-title-new">
        <i class="fas fa-credit-card"></i> Payments
    </div>
    <button onclick="openModal()" class="btn-new">
        <i class="fas fa-plus-circle"></i> Record Payment
    </button>
</div>

<!-- Statistics Cards -->
<div class="stats-row">
    <div class="stat-box total">
        <div class="number"><?php echo formatCurrency($total_paid); ?></div>
        <div class="label"><i class="fas fa-chart-line"></i> Total Revenue</div>
    </div>
    <div class="stat-box today">
        <div class="number"><?php echo formatCurrency($today_paid); ?></div>
        <div class="label"><i class="fas fa-calendar-day"></i> Today's Collection</div>
    </div>
    <div class="stat-box count">
        <div class="number"><?php echo $transaction_count; ?></div>
        <div class="label"><i class="fas fa-receipt"></i> Transactions</div>
    </div>
</div>

<!-- Payments Table -->
<div class="table-container">
    <table class="data-table-new">
        <thead>
            <tr>
                <th>Invoice #</th>
                <th>Booking Ref</th>
                <th>Guest</th>
                <th>Amount</th>
                <th>Method</th>
                <th>Status</th>
                <th>Date</th>
            </tr>
        </thead>
        <tbody>
            <?php if($payments->num_rows > 0): ?>
                <?php while($p = $payments->fetch_assoc()): ?>
                <tr>
                    <td class="invoice-number"><?php echo $p['invoice_number']; ?></td>
                    <td><?php echo $p['booking_ref']; ?></td>
                    <td><?php echo htmlspecialchars($p['guest_name']); ?></td>
                    <td class="amount"><?php echo formatCurrency($p['amount']); ?></td>
                    <td>
                        <span class="method-badge">
                            <i class="fas <?php echo $p['payment_method'] == 'Cash' ? 'fa-money-bill' : ($p['payment_method'] == 'Credit Card' ? 'fa-credit-card' : 'fa-building-columns'); ?>"></i>
                            <?php echo $p['payment_method']; ?>
                        </span>
                    </td>
                    <td>
                        <span class="badge badge-success">
                            <i class="fas fa-check-circle"></i> <?php echo $p['payment_status']; ?>
                        </span>
                    </td>
                    <td><?php echo date('M d, Y h:i A', strtotime($p['payment_date'])); ?></td>
                </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="7" style="text-align: center; padding: 60px; color: #999;">
                        <i class="fas fa-credit-card" style="font-size: 64px; margin-bottom: 20px; display: block;"></i>
                        <h3>No Payment Records</h3>
                        <p>Record your first payment to get started</p>
                        <button onclick="openModal()" style="background: #2c3e50; color: white; border: none; padding: 10px 20px; border-radius: 8px; margin-top: 15px; cursor: pointer;">
                            <i class="fas fa-plus"></i> Record Payment
                        </button>
                    </td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<!-- Modal for Record Payment -->
<div id="paymentModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3><i class="fas fa-plus-circle"></i> Record Payment</h3>
            <span class="close" onclick="closeModal()">&times;</span>
        </div>
        <form method="POST">
            <div class="modal-body">
                <div class="form-group">
                    <label><i class="fas fa-calendar-alt"></i> Select Booking *</label>
                    <select name="booking_id" class="form-control" required>
                        <option value="">-- Select Booking --</option>
                        <?php 
                        $pending_bookings->data_seek(0);
                        while($b = $pending_bookings->fetch_assoc()): 
                            $due = $b['total_amount'] - $b['paid_amount'];
                        ?>
                        <option value="<?php echo $b['booking_id']; ?>">
                            <?php echo $b['booking_ref']; ?> - <?php echo htmlspecialchars($b['guest_name']); ?> (Due: <?php echo formatCurrency($due); ?>)
                        </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label><i class="fas fa-dollar-sign"></i> Amount *</label>
                    <input type="number" name="amount" class="form-control" step="0.01" placeholder="0.00" required>
                </div>
                <div class="form-group">
                    <label><i class="fas fa-credit-card"></i> Payment Method *</label>
                    <select name="payment_method" class="form-control" required>
                        <option value="Cash">💵 Cash</option>
                        <option value="Credit Card">💳 Credit Card</option>
                        <option value="Debit Card">💳 Debit Card</option>
                        <option value="Bank Transfer">🏦 Bank Transfer</option>
                        <option value="Mobile Payment">📱 Mobile Payment</option>
                    </select>
                </div>
                <div class="form-group">
                    <label><i class="fas fa-sticky-note"></i> Notes</label>
                    <input type="text" name="notes" class="form-control" placeholder="Optional notes...">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-new" style="background: #95a5a6;" onclick="closeModal()">Cancel</button>
                <button type="submit" name="record_payment" class="btn-new">Record Payment</button>
            </div>
        </form>
    </div>
</div>

<script>
    function openModal() {
        document.getElementById('paymentModal').style.display = 'block';
    }
    function closeModal() {
        document.getElementById('paymentModal').style.display = 'none';
    }
    window.onclick = function(event) {
        if (event.target == document.getElementById('paymentModal')) {
            closeModal();
        }
    }
</script>

<?php include 'includes/footer.php'; ?>