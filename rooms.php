<?php
require_once 'config/database.php';
require_once 'includes/functions.php';
requireLogin();

$page_title = 'Rooms';

// Get room statistics
$total_rooms = $conn->query("SELECT COUNT(*) as count FROM rooms")->fetch_assoc()['count'];
$available_rooms = $conn->query("SELECT COUNT(*) as count FROM rooms WHERE status = 'Available'")->fetch_assoc()['count'];
$occupied_rooms = $conn->query("SELECT COUNT(*) as count FROM rooms WHERE status = 'Occupied'")->fetch_assoc()['count'];
$maintenance_rooms = $conn->query("SELECT COUNT(*) as count FROM rooms WHERE status = 'Maintenance'")->fetch_assoc()['count'];

$rooms = $conn->query("SELECT * FROM rooms ORDER BY room_number");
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
    .stats-row {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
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
    .stat-box.available .number { color: #27ae60; }
    .stat-box.occupied .number { color: #e74c3c; }
    .stat-box.maintenance .number { color: #f39c12; }
    .rooms-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
        gap: 25px;
    }
    .room-card {
        background: white;
        border-radius: 20px;
        overflow: hidden;
        box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        transition: all 0.3s;
    }
    .room-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 10px 30px rgba(0,0,0,0.1);
    }
    .room-image {
        height: 160px;
        background: linear-gradient(135deg, #2c3e50, #1a252f);
        display: flex;
        align-items: center;
        justify-content: center;
        position: relative;
    }
    .room-image i {
        font-size: 60px;
        color: white;
        opacity: 0.8;
    }
    .room-price-badge {
        position: absolute;
        top: 15px;
        right: 15px;
        background: #27ae60;
        color: white;
        padding: 5px 12px;
        border-radius: 20px;
        font-size: 14px;
        font-weight: 700;
    }
    .room-info {
        padding: 20px;
    }
    .room-number {
        font-size: 20px;
        font-weight: 700;
        color: #2c3e50;
        margin-bottom: 5px;
    }
    .room-type {
        font-size: 13px;
        color: #888;
        margin-bottom: 12px;
        display: inline-block;
        background: #f0f0f0;
        padding: 4px 12px;
        border-radius: 20px;
    }
    .room-price {
        font-size: 24px;
        font-weight: 800;
        color: #27ae60;
        margin-bottom: 10px;
    }
    .room-price small {
        font-size: 12px;
        font-weight: normal;
        color: #888;
    }
    .room-amenities {
        margin: 15px 0;
        padding: 12px 0;
        border-top: 1px solid #eee;
        border-bottom: 1px solid #eee;
        font-size: 13px;
        color: #666;
        display: flex;
        gap: 15px;
    }
    .room-amenities i {
        margin-right: 5px;
        color: #2c3e50;
    }
    .room-status {
        margin-top: 15px;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    .btn-book {
        background: #2c3e50;
        color: white;
        padding: 8px 20px;
        border-radius: 25px;
        text-decoration: none;
        font-size: 13px;
        font-weight: 500;
        transition: all 0.3s;
    }
    .btn-book:hover {
        background: #1a252f;
        transform: translateY(-2px);
    }
    @media (max-width: 768px) {
        .rooms-grid {
            grid-template-columns: 1fr;
        }
    }
</style>

<div class="page-header">
    <div class="page-title-new">
        <i class="fas fa-bed"></i> Room Management
    </div>
</div>

<!-- Statistics Cards -->
<div class="stats-row">
    <div class="stat-box total">
        <div class="number"><?php echo $total_rooms; ?></div>
        <div class="label"><i class="fas fa-building"></i> Total Rooms</div>
    </div>
    <div class="stat-box available">
        <div class="number"><?php echo $available_rooms; ?></div>
        <div class="label"><i class="fas fa-check-circle"></i> Available</div>
    </div>
    <div class="stat-box occupied">
        <div class="number"><?php echo $occupied_rooms; ?></div>
        <div class="label"><i class="fas fa-user-check"></i> Occupied</div>
    </div>
    <div class="stat-box maintenance">
        <div class="number"><?php echo $maintenance_rooms; ?></div>
        <div class="label"><i class="fas fa-tools"></i> Maintenance</div>
    </div>
</div>

<!-- Rooms Grid -->
<div class="rooms-grid">
    <?php if($rooms->num_rows > 0): ?>
        <?php while($room = $rooms->fetch_assoc()): ?>
        <div class="room-card">
            <div class="room-image">
                <i class="fas fa-hotel"></i>
                <div class="room-price-badge">
                    <?php echo formatCurrency($room['price_per_night']); ?>/night
                </div>
            </div>
            <div class="room-info">
                <div class="room-number">Room <?php echo $room['room_number']; ?></div>
                <div class="room-type">
                    <i class="fas fa-tag"></i> <?php echo $room['room_type']; ?>
                </div>
                <div class="room-amenities">
                    <span><i class="fas fa-user-friends"></i> <?php echo $room['capacity']; ?> Guests</span>
                    <span><i class="fas fa-bed"></i> <?php echo $room['bed_type']; ?></span>
                    <span><i class="fas fa-layer-group"></i> Floor <?php echo $room['floor']; ?></span>
                </div>
                <div class="room-status">
                    <div><?php echo getRoomStatusBadge($room['status']); ?></div>
                    <?php if($room['status'] == 'Available'): ?>
                        <a href="new_booking.php?room_id=<?php echo $room['room_id']; ?>" class="btn-book">
                            <i class="fas fa-calendar-plus"></i> Book Now
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php endwhile; ?>
    <?php else: ?>
        <div style="text-align: center; padding: 60px; background: white; border-radius: 20px; grid-column: 1 / -1;">
            <i class="fas fa-bed" style="font-size: 64px; color: #ccc; margin-bottom: 20px; display: block;"></i>
            <h3 style="color: #888;">No Rooms Found</h3>
            <p>Add rooms to get started</p>
        </div>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>