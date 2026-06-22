<?php
require_once 'config/database.php';
require_once 'includes/functions.php';
requireLogin();

$page_title = 'Housekeeping';
$message = '';

// Handle status update
if (isset($_GET['complete']) && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $conn->query("UPDATE housekeeping SET status = 'Completed', completed_date = NOW() WHERE task_id = $id");
    $task = $conn->query("SELECT room_id FROM housekeeping WHERE task_id = $id")->fetch_assoc();
    if ($task) {
        $conn->query("UPDATE rooms SET status = 'Available' WHERE room_id = " . $task['room_id']);
    }
    $message = '<div class="alert alert-success"><i class="fas fa-check-circle"></i> Task marked as completed! Room is now available.</div>';
    header('Location: housekeeping.php');
    exit();
}

// Handle new task
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_task'])) {
    $room_id     = $_POST['room_id'];
    $task_type   = $_POST['task_type'];
    $priority    = $_POST['priority'];
    $assigned_to = $_POST['assigned_to'];
    $notes       = $_POST['notes'];
    $stmt = $conn->prepare("INSERT INTO housekeeping (room_id, task_type, priority, assigned_to, notes, assigned_date) VALUES (?,?,?,?,?,NOW())");
    $stmt->bind_param("issss", $room_id, $task_type, $priority, $assigned_to, $notes);
    if ($stmt->execute()) {
        $message = '<div class="alert alert-success"><i class="fas fa-check-circle"></i> Task created successfully!</div>';
    } else {
        $message = '<div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> Error creating task.</div>';
    }
}

$tasks = $conn->query("SELECT h.*, r.room_number, r.room_type FROM housekeeping h JOIN rooms r ON h.room_id = r.room_id ORDER BY 
    CASE h.priority
        WHEN 'Urgent' THEN 1 
        WHEN 'High' THEN 2 
        WHEN 'Normal' THEN 3 
        WHEN 'Low' THEN 4 
    END, h.task_id DESC");
$rooms = $conn->query("SELECT room_id, room_number, room_type FROM rooms ORDER BY room_number");

// Get statistics
$pending_count = $conn->query("SELECT COUNT(*) as count FROM housekeeping WHERE status != 'Completed'")->fetch_assoc()['count'];
$completed_count = $conn->query("SELECT COUNT(*) as count FROM housekeeping WHERE status = 'Completed'")->fetch_assoc()['count'];
$urgent_count = $conn->query("SELECT COUNT(*) as count FROM housekeeping WHERE priority = 'Urgent' AND status != 'Completed'")->fetch_assoc()['count'];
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
    .stat-box.pending .number { color: #f39c12; }
    .stat-box.completed .number { color: #27ae60; }
    .stat-box.urgent .number { color: #e74c3c; }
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
    .priority-badge {
        padding: 5px 12px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 600;
        display: inline-block;
    }
    .priority-Urgent { background: #e74c3c; color: white; }
    .priority-High { background: #f39c12; color: white; }
    .priority-Normal { background: #3498db; color: white; }
    .priority-Low { background: #27ae60; color: white; }
    .status-badge {
        padding: 5px 12px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 600;
        display: inline-block;
    }
    .status-Completed { background: #27ae60; color: white; }
    .status-In\ Progress { background: #3498db; color: white; }
    .status-Pending { background: #f39c12; color: white; }
    .btn-complete {
        background: #27ae60;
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
        border: none;
        cursor: pointer;
    }
    .btn-complete:hover {
        background: #219a52;
        transform: translateY(-1px);
    }
    .completed-badge {
        color: #27ae60;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        gap: 5px;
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
        max-width: 600px;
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
    .form-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 20px;
    }
    .full-width {
        grid-column: span 2;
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
    .room-cell {
        font-weight: 600;
    }
    .room-type {
        font-size: 11px;
        color: #888;
        display: block;
    }
</style>

<?php echo $message; ?>

<div class="page-header">
    <div class="page-title-new">
        <i class="fas fa-broom"></i> Housekeeping Tasks
    </div>
    <button onclick="openModal()" class="btn-new">
        <i class="fas fa-plus-circle"></i> New Task
    </button>
</div>

<!-- Statistics Cards -->
<div class="stats-row">
    <div class="stat-box pending">
        <div class="number"><?php echo $pending_count; ?></div>
        <div class="label"><i class="fas fa-clock"></i> Pending Tasks</div>
    </div>
    <div class="stat-box urgent">
        <div class="number"><?php echo $urgent_count; ?></div>
        <div class="label"><i class="fas fa-exclamation-triangle"></i> Urgent</div>
    </div>
    <div class="stat-box completed">
        <div class="number"><?php echo $completed_count; ?></div>
        <div class="label"><i class="fas fa-check-circle"></i> Completed</div>
    </div>
</div>

<!-- Tasks Table -->
<div class="table-container">
    <table class="data-table-new">
        <thead>
            <tr>
                <th>Room</th>
                <th>Task Type</th>
                <th>Priority</th>
                <th>Assigned To</th>
                <th>Status</th>
                <th>Notes</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if($tasks->num_rows > 0): ?>
                <?php while($task = $tasks->fetch_assoc()): ?>
                <tr>
                    <td class="room-cell">
                        Room <?php echo $task['room_number']; ?>
                        <span class="room-type"><?php echo $task['room_type']; ?></span>
                    </td>
                    <td><?php echo $task['task_type']; ?></td>
                    <td>
                        <span class="priority-badge priority-<?php echo $task['priority']; ?>">
                            <?php echo $task['priority']; ?>
                        </span>
                    </td>
                    <td><?php echo $task['assigned_to'] ?? '<span style="color:#888;">Unassigned</span>'; ?></td>
                    <td>
                        <span class="status-badge status-<?php echo str_replace(' ', ' ', $task['status']); ?>">
                            <?php echo $task['status']; ?>
                        </span>
                    </td>
                    <td><?php echo $task['notes'] ?? '-'; ?></td>
                    <td>
                        <?php if ($task['status'] != 'Completed'): ?>
                            <a href="?complete=1&id=<?php echo $task['task_id']; ?>" class="btn-complete" onclick="return confirm('Mark this task as completed? The room will be set to Available.')">
                                <i class="fas fa-check-circle"></i> Complete
                            </a>
                        <?php else: ?>
                            <span class="completed-badge">
                                <i class="fas fa-check-circle"></i> Done
                            </span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="7" style="text-align: center; padding: 60px; color: #999;">
                        <i class="fas fa-broom" style="font-size: 64px; margin-bottom: 20px; display: block;"></i>
                        <h3>No Housekeeping Tasks</h3>
                        <p>All rooms are clean and ready for guests!</p>
                        <button onclick="openModal()" style="background: #2c3e50; color: white; border: none; padding: 10px 20px; border-radius: 8px; margin-top: 15px; cursor: pointer;">
                            <i class="fas fa-plus"></i> Create New Task
                        </button>
                    </td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<!-- Modal for New Task -->
<div id="taskModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3><i class="fas fa-plus-circle"></i> Create New Task</h3>
            <span class="close" onclick="closeModal()">&times;</span>
        </div>
        <form method="POST">
            <div class="modal-body">
                <div class="form-grid">
                    <div class="form-group">
                        <label><i class="fas fa-bed"></i> Room *</label>
                        <select name="room_id" class="form-control" required>
                            <option value="">Select Room</option>
                            <?php 
                            $rooms->data_seek(0);
                            while($r = $rooms->fetch_assoc()): 
                            ?>
                            <option value="<?php echo $r['room_id']; ?>">Room <?php echo $r['room_number']; ?> (<?php echo $r['room_type']; ?>)</option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-tasks"></i> Task Type *</label>
                        <select name="task_type" class="form-control" required>
                            <option value="Daily Cleaning">Daily Cleaning</option>
                            <option value="Deep Cleaning">Deep Cleaning</option>
                            <option value="Linen Change">Linen Change</option>
                            <option value="Maintenance">Maintenance</option>
                            <option value="Checkout Cleaning">Checkout Cleaning</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-flag"></i> Priority</label>
                        <select name="priority" class="form-control">
                            <option value="Low">Low</option>
                            <option value="Normal" selected>Normal</option>
                            <option value="High">High</option>
                            <option value="Urgent">Urgent</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-user"></i> Assign To</label>
                        <input type="text" name="assigned_to" class="form-control" placeholder="Staff name">
                    </div>
                    <div class="form-group full-width">
                        <label><i class="fas fa-sticky-note"></i> Notes</label>
                        <textarea name="notes" class="form-control" rows="3" placeholder="Additional notes..."></textarea>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-new" style="background: #95a5a6;" onclick="closeModal()">Cancel</button>
                <button type="submit" name="create_task" class="btn-new">Create Task</button>
            </div>
        </form>
    </div>
</div>

<script>
    function openModal() {
        document.getElementById('taskModal').style.display = 'block';
    }
    function closeModal() {
        document.getElementById('taskModal').style.display = 'none';
    }
    window.onclick = function(event) {
        if (event.target == document.getElementById('taskModal')) {
            closeModal();
        }
    }
</script>

<?php include 'includes/footer.php'; ?>