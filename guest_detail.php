<?php
require_once 'config/database.php';
require_once 'includes/functions.php';
requireLogin();

$guest_id = intval($_GET['id'] ?? 0);
$guest = $conn->query("SELECT * FROM guests WHERE guest_id = $guest_id")->fetch_assoc();

if (!$guest) { 
    header('Location: guests.php'); 
    exit(); 
}

$page_title = 'Guest: ' . $guest['first_name'] . ' ' . $guest['last_name'];
$bookings = $conn->query("SELECT b.*, r.room_number, r.room_type FROM bookings b JOIN rooms r ON b.room_id = r.room_id WHERE b.guest_id = $guest_id ORDER BY b.booking_date DESC");
?>
<?php include 'includes/header.php'; ?>

<style>
    .profile-header {
        background: linear-gradient(135deg, #2c3e50, #1a252f);
        border-radius: 16px;
        padding: 30px;
        margin-bottom: 25px;
        color: white;
        display: flex;
        align-items: center;
        gap: 25px;
        flex-wrap: wrap;
    }
    .profile-avatar {
        width: 100px;
        height: 100px;
        background: rgba(255,255,255,0.2);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 48px;
    }
    .profile-info h2 {
        margin-bottom: 8px;
        font-size: 28px;
    }
    .profile-info p {
        opacity: 0.8;
        font-size: 14px;
    }
    .stats-row {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 20px;
        margin-bottom: 25px;
    }
    .stat-box {
        background: white;
        border-radius: 16px;
        padding: 20px;
        text-align: center;
        box-shadow: 0 2px 10px rgba(0,0,0,0.05);
    }
    .stat-box h4 {
        font-size: 13px;
        color: #888;
        margin-bottom: 10px;
        text-transform: uppercase;
    }
    .stat-box .value {
        font-size: 32px;
        font-weight: 800;
        color: #2c3e50;
    }
    .stat-box .value.amount {
        color: #27ae60;
    }
    .section-card {
        background: white;
        border-radius: 16px;
        overflow: hidden;
        margin-bottom: 25px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.05);
    }
    .section-title {
        background: #2c3e50;
        color: white;
        padding: 15px 20px;
        font-weight: 600;
        font-size: 16px;
    }
    .section-title i {
        margin-right: 10px;
    }
    .info-grid {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 15px;
        padding: 20px;
    }
    .info-item {
        padding: 12px;
        background: #f8f9fa;
        border-radius: 12px;
    }
    .info-label {
        font-size: 12px;
        color: #888;
        margin-bottom: 5px;
    }
    .info-value {
        font-size: 15px;
        font-weight: 600;
        color: #2c3e50;
    }
    .table-container {
        padding: 20px;
        overflow-x: auto;
    }
    .data-table-new {
        width: 100%;
        border-collapse: collapse;
    }
    .data-table-new th {
        padding: 12px;
        text-align: left;
        background: #f8f9fa;
        font-weight: 600;
        font-size: 13px;
    }
    .data-table-new td {
        padding: 12px;
        border-bottom: 1px solid #f0f0f0;
    }
    .btn-back {
        background: #2c3e50;
        color: white;
        padding: 10px 20px;
        border-radius: 8px;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        transition: all 0.3s;
    }
    .btn-back:hover {
        background: #1a252f;
        transform: translateY(-2px);
    }
    .status-badge {
        padding: 4px 12px;
        border-radius: 20px;
        font-size: 11px;
        font-weight: 600;
        display: inline-block;
    }
    .status-Pending { background: #f39c12; color: white; }
    .status-Confirmed { background: #27ae60; color: white; }
    .status-Checked\ In { background: #3498db; color: white; }
    .status-Checked\ Out { background: #6c757d; color: white; }
    @media (max-width: 768px) {
        .info-grid {
            grid-template-columns: 1fr;
        }
        .profile-header {
            flex-direction: column;
            text-align: center;
        }
    }
</style>

<!-- Profile Header -->
<div class="profile-header">
    <div class="profile-avatar">
        <i class="fas fa-user-circle"></i>
    </div>
    <div class="profile-info">
        <h2><?php echo htmlspecialchars($guest['first_name'] . ' ' . $guest['last_name']); ?></h2>
        <p><i class="fas fa-envelope"></i> <?php echo $guest['email'] ?? 'No email'; ?> &nbsp;|&nbsp; 
           <i class="fas fa-phone"></i> <?php echo $guest['phone']; ?></p>
        <p><i class="fas fa-code-branch"></i> Guest Code: <?php echo $guest['guest_code']; ?></p>
    </div>
</div>

<!-- Stats Row -->
<div class="stats-row">
    <div class="stat-box">
        <h4><i class="fas fa-calendar-check"></i> Total Stays</h4>
        <div class="value"><?php echo $guest['total_stays']; ?></div>
    </div>
    <div class="stat-box">
        <h4><i class="fas fa-dollar-sign"></i> Total Spent</h4>
        <div class="value amount"><?php echo formatCurrency($guest['total_spent']); ?></div>
    </div>
    <div class="stat-box">
        <h4><i class="fas fa-calendar-alt"></i> Member Since</h4>
        <div class="value"><?php echo date('M Y', strtotime($guest['created_at'])); ?></div>
    </div>
</div>

<!-- Guest Information -->
<div class="section-card">
    <div class="section-title">
        <i class="fas fa-info-circle"></i> Guest Information
    </div>
    <div class="info-grid">
        <div class="info-item">
            <div class="info-label"><i class="fas fa-id-card"></i> ID Type</div>
            <div class="info-value"><?php echo $guest['id_type'] ?? 'Not specified'; ?></div>
        </div>
        <div class="info-item">
            <div class="info-label"><i class="fas fa-hashtag"></i> ID Number</div>
            <div class="info-value"><?php echo $guest['id_number'] ?? 'Not specified'; ?></div>
        </div>
        <div class="info-item">
            <div class="info-label"><i class="fas fa-globe"></i> Nationality</div>
            <div class="info-value"><?php echo $guest['nationality'] ?? 'Not specified'; ?></div>
        </div>
        <div class="info-item">
            <div class="info-label"><i class="fas fa-phone-alt"></i> Emergency Contact</div>
            <div class="info-value"><?php echo $guest['emergency_contact'] ?? 'Not specified'; ?></div>
        </div>
        <div class="info-item">
            <div class="info-label"><i class="fas fa-phone"></i> Emergency Phone</div>
            <div class="info-value"><?php echo $guest['emergency_phone'] ?? 'Not specified'; ?></div>
        </div>
        <div class="info-item">
            <div class="info-label"><i class="fas fa-map-marker-alt"></i> Address</div>
            <div class="info-value"><?php echo $guest['address'] ?? 'Not specified'; ?></div>
        </div>
    </div>
</div>

<!-- Booking History -->
<div class="section-card">
    <div class="section-title">
        <i class="fas fa-calendar-alt"></i> Booking History
    </div>
    <div class="table-container">
        <?php if($bookings->num_rows > 0): ?>
            <table class="data-table-new">
                <thead>
                    <tr>
                        <th>Booking Ref</th>
                        <th>Room</th>
                        <th>Check In</th>
                        <th>Check Out</th>
                        <th>Nights</th>
                        <th>Total</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($b = $bookings->fetch_assoc()): 
                        $nights = calculateNights($b['check_in'], $b['check_out']);
                    ?>
                    <tr>
                        <td><strong><?php echo $b['booking_ref']; ?></strong></td>
                        <td><?php echo $b['room_number'] . ' (' . $b['room_type'] . ')'; ?></td>
                        <td><?php echo date('M d, Y', strtotime($b['check_in'])); ?></td>
                        <td><?php echo date('M d, Y', strtotime($b['check_out'])); ?></td>
                        <td><?php echo $nights; ?> nights</td>
                        <td class="amount"><?php echo formatCurrency($b['total_amount']); ?></td>
                        <td>
                            <span class="status-badge status-<?php echo str_replace(' ', ' ', $b['status']); ?>">
                                <?php echo $b['status']; ?>
                            </span>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        <?php else: ?>
            <div style="text-align: center; padding: 40px; color: #999;">
                <i class="fas fa-calendar-times" style="font-size: 48px; margin-bottom: 15px; display: block;"></i>
                No booking history found
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Back Button -->
<div style="margin-top: 20px;">
    <a href="guests.php" class="btn-back">
        <i class="fas fa-arrow-left"></i> Back to Guests
    </a>
</div>

<?php include 'includes/footer.php'; ?>