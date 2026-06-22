<?php
require_once 'config/database.php';
require_once 'includes/functions.php';
requireLogin();

$page_title = 'Guests';
$message = '';

// Handle Add New Guest
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_guest'])) {
    $first_name = $_POST['first_name'];
    $last_name = $_POST['last_name'];
    $email = $_POST['email'];
    $phone = $_POST['phone'];
    $id_type = $_POST['id_type'];
    $id_number = $_POST['id_number'];
    $nationality = $_POST['nationality'];
    $address = $_POST['address'];
    $emergency_contact = $_POST['emergency_contact'];
    $emergency_phone = $_POST['emergency_phone'];
    
    $stmt = $conn->prepare("INSERT INTO guests (first_name, last_name, email, phone, id_type, id_number, nationality, address, emergency_contact, emergency_phone) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ssssssssss", $first_name, $last_name, $email, $phone, $id_type, $id_number, $nationality, $address, $emergency_contact, $emergency_phone);
    
    if ($stmt->execute()) {
        $message = '<div class="alert alert-success"><i class="fas fa-check-circle"></i> Guest added successfully!</div>';
    } else {
        $message = '<div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> Error: ' . $conn->error . '</div>';
    }
}

$guests = $conn->query("SELECT * FROM guests ORDER BY created_at DESC");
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
    .guest-code {
        font-weight: 700;
        color: #2c3e50;
        font-size: 14px;
    }
    .guest-name {
        font-weight: 600;
        font-size: 15px;
    }
    .guest-email {
        font-size: 12px;
        color: #888;
    }
    .amount {
        font-weight: 700;
        color: #27ae60;
    }
    .btn-view {
        background: #3498db;
        color: white;
        padding: 6px 16px;
        border-radius: 20px;
        text-decoration: none;
        font-size: 12px;
        font-weight: 500;
        transition: all 0.2s;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }
    .btn-view:hover {
        background: #2980b9;
        transform: translateY(-1px);
    }
    .stat-badge {
        background: #e8f8f5;
        color: #27ae60;
        padding: 4px 10px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 600;
        display: inline-block;
    }
    
    /* Alert Messages */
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
        margin: 2% auto;
        width: 90%;
        max-width: 700px;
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
        <i class="fas fa-users"></i> All Guests
    </div>
    <button onclick="openGuestModal()" class="btn-new">
        <i class="fas fa-user-plus"></i> Add New Guest
    </button>
</div>

<div class="table-container">
    <table class="data-table-new">
        <thead>
            <tr>
                <th>Guest Code</th>
                <th>Name</th>
                <th>Email</th>
                <th>Phone</th>
                <th>Nationality</th>
                <th>Total Stays</th>
                <th>Total Spent</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if($guests->num_rows > 0): ?>
                <?php while($guest = $guests->fetch_assoc()): ?>
                <tr>
                    <td class="guest-code"><?php echo $guest['guest_code']; ?></td>
                    <td>
                        <div class="guest-name"><?php echo htmlspecialchars($guest['first_name'] . ' ' . $guest['last_name']); ?></div>
                        <div class="guest-email"><?php echo $guest['email']; ?></div>
                    </td>
                    <td><?php echo $guest['phone']; ?></td>
                    <td><?php echo $guest['nationality'] ?? 'Not specified'; ?></td>
                    <td>
                        <span class="stat-badge">
                            <i class="fas fa-calendar-check"></i> <?php echo $guest['total_stays']; ?> stays
                        </span>
                    </td>
                    <td class="amount"><?php echo formatCurrency($guest['total_spent']); ?></td>
                    <td>
                        <a href="guest_detail.php?id=<?php echo $guest['guest_id']; ?>" class="btn-view">
                            <i class="fas fa-eye"></i> View
                        </a>
                    </td>
                </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="8" style="text-align: center; padding: 60px; color: #999;">
                        <i class="fas fa-users" style="font-size: 64px; margin-bottom: 20px; display: block;"></i>
                        <h3>No Guests Found</h3>
                        <button onclick="openGuestModal()" style="background: #2c3e50; color: white; border: none; padding: 10px 20px; border-radius: 8px; margin-top: 15px; cursor: pointer;">
                            <i class="fas fa-plus"></i> Add First Guest
                        </button>
                    </td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<!-- Add New Guest Modal -->
<div id="guestModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3><i class="fas fa-user-plus"></i> Add New Guest</h3>
            <span class="close" onclick="closeGuestModal()">&times;</span>
        </div>
        <form method="POST" action="">
            <div class="modal-body">
                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-user"></i> First Name *</label>
                        <input type="text" name="first_name" class="form-control" placeholder="First name" required>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-user"></i> Last Name *</label>
                        <input type="text" name="last_name" class="form-control" placeholder="Last name" required>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-envelope"></i> Email</label>
                        <input type="email" name="email" class="form-control" placeholder="guest@example.com">
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-phone"></i> Phone *</label>
                        <input type="text" name="phone" class="form-control" placeholder="Phone number" required>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-id-card"></i> ID Type</label>
                        <select name="id_type" class="form-control">
                            <option value="Passport">Passport</option>
                            <option value="ID Card">ID Card</option>
                            <option value="Driver License">Driver License</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-hashtag"></i> ID Number</label>
                        <input type="text" name="id_number" class="form-control" placeholder="ID number">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-globe"></i> Nationality</label>
                        <input type="text" name="nationality" class="form-control" placeholder="Nationality">
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-map-marker-alt"></i> Address</label>
                        <input type="text" name="address" class="form-control" placeholder="Address">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-user-friends"></i> Emergency Contact</label>
                        <input type="text" name="emergency_contact" class="form-control" placeholder="Emergency contact name">
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-phone-alt"></i> Emergency Phone</label>
                        <input type="text" name="emergency_phone" class="form-control" placeholder="Emergency phone">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-modal btn-cancel" onclick="closeGuestModal()">Cancel</button>
                <button type="submit" name="add_guest" class="btn-modal">Save Guest</button>
            </div>
        </form>
    </div>
</div>

<script>
    function openGuestModal() {
        document.getElementById('guestModal').style.display = 'block';
    }
    function closeGuestModal() {
        document.getElementById('guestModal').style.display = 'none';
    }
    window.onclick = function(event) {
        var modal = document.getElementById('guestModal');
        if (event.target == modal) {
            closeGuestModal();
        }
    }
</script>

<?php include 'includes/footer.php'; ?>