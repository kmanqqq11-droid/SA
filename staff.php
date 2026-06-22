<?php
require_once 'config/database.php';
require_once 'includes/functions.php';
requireRole('Admin');

$page_title = 'Staff Management';
$message = '';

// Handle Add Staff
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_staff'])) {
    $employee_id = $_POST['employee_id'];
    $username = $_POST['username'];
    $password = md5($_POST['password']);
    $full_name = $_POST['full_name'];
    $email = $_POST['email'];
    $phone = $_POST['phone'];
    $role = $_POST['role'];
    $salary = $_POST['salary'];
    $hire_date = $_POST['hire_date'];
    
    $stmt = $conn->prepare("INSERT INTO staff (employee_id, username, password, full_name, email, phone, role, salary, hire_date) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("sssssssss", $employee_id, $username, $password, $full_name, $email, $phone, $role, $salary, $hire_date);
    
    if ($stmt->execute()) {
        $message = '<div class="alert alert-success"><i class="fas fa-check-circle"></i> Staff member added successfully!</div>';
    } else {
        $message = '<div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> Error: ' . $conn->error . '</div>';
    }
}

// Handle Delete Staff
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $conn->query("DELETE FROM staff WHERE staff_id = $id");
    header('Location: staff.php');
    exit();
}

// Handle Update Status
if (isset($_GET['status']) && isset($_GET['id'])) {
    $id = $_GET['id'];
    $status = $_GET['status'];
    $conn->query("UPDATE staff SET is_active = $status WHERE staff_id = $id");
    header('Location: staff.php');
    exit();
}

$staff = $conn->query("SELECT * FROM staff ORDER BY created_at DESC");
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
        padding: 16px 12px;
        text-align: left;
        font-weight: 600;
        font-size: 13px;
    }
    .data-table-new td {
        padding: 14px 12px;
        border-bottom: 1px solid #f0f0f0;
        vertical-align: middle;
        font-size: 13px;
    }
    .data-table-new tbody tr:hover {
        background: #f8f9fa;
    }
    .employee-id {
        font-weight: 700;
        color: #2c3e50;
    }
    .avatar {
        width: 36px;
        height: 36px;
        background: #2c3e50;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-weight: 600;
        font-size: 14px;
    }
    .role-badge {
        padding: 5px 12px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 600;
        display: inline-block;
    }
    .role-Admin { background: #e74c3c20; color: #e74c3c; }
    .role-Manager { background: #3498db20; color: #3498db; }
    .role-Receptionist { background: #27ae6020; color: #27ae60; }
    .role-Housekeeping { background: #f39c1220; color: #f39c12; }
    .role-Maintenance { background: #95a5a620; color: #95a5a6; }
    .status-active {
        background: #d4edda;
        color: #155724;
        padding: 4px 10px;
        border-radius: 20px;
        font-size: 11px;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        gap: 4px;
    }
    .status-inactive {
        background: #f8d7da;
        color: #721c24;
        padding: 4px 10px;
        border-radius: 20px;
        font-size: 11px;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        gap: 4px;
    }
    .action-buttons {
        display: flex;
        gap: 8px;
    }
    .btn-icon {
        width: 32px;
        height: 32px;
        border-radius: 8px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        text-decoration: none;
        transition: all 0.2s;
    }
    .btn-icon:hover {
        transform: translateY(-2px);
    }
    .btn-activate { background: #27ae60; color: white; }
    .btn-deactivate { background: #f39c12; color: white; }
    .btn-delete { background: #e74c3c; color: white; }
    .modal {
        display: none;
        position: fixed;
        z-index: 10000;
        left: 0;
        top: 0;
        width: 100%;
        height: 100%;
        background: rgba(0,0,0,0.5);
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
        from { transform: translateY(-50px); opacity: 0; }
        to { transform: translateY(0); opacity: 1; }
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
        max-height: 60vh;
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
    .full-width {
        grid-column: span 2;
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
        <i class="fas fa-users"></i> Staff Management
    </div>
    <button onclick="openModal()" class="btn-new">
        <i class="fas fa-plus-circle"></i> Add New Staff
    </button>
</div>

<!-- Statistics Cards -->
<div class="stats-row">
    <?php
    $total_staff = $conn->query("SELECT COUNT(*) as count FROM staff")->fetch_assoc()['count'];
    $active_staff = $conn->query("SELECT COUNT(*) as count FROM staff WHERE is_active = 1")->fetch_assoc()['count'];
    $admin_count = $conn->query("SELECT COUNT(*) as count FROM staff WHERE role = 'Admin'")->fetch_assoc()['count'];
    $reception_count = $conn->query("SELECT COUNT(*) as count FROM staff WHERE role = 'Receptionist'")->fetch_assoc()['count'];
    ?>
    <div class="stat-box">
        <div class="number"><?php echo $total_staff; ?></div>
        <div class="label"><i class="fas fa-users"></i> Total Staff</div>
    </div>
    <div class="stat-box">
        <div class="number" style="color: #27ae60;"><?php echo $active_staff; ?></div>
        <div class="label"><i class="fas fa-user-check"></i> Active Staff</div>
    </div>
    <div class="stat-box">
        <div class="number" style="color: #e74c3c;"><?php echo $admin_count; ?></div>
        <div class="label"><i class="fas fa-user-shield"></i> Administrators</div>
    </div>
    <div class="stat-box">
        <div class="number" style="color: #3498db;"><?php echo $reception_count; ?></div>
        <div class="label"><i class="fas fa-headset"></i> Receptionists</div>
    </div>
</div>

<!-- Staff Table -->
<div class="table-container">
    <table class="data-table-new">
        <thead>
            <tr>
                <th>Employee ID</th>
                <th>Full Name</th>
                <th>Username</th>
                <th>Role</th>
                <th>Email</th>
                <th>Phone</th>
                <th>Salary</th>
                <th>Hire Date</th>
                <th>Last Login</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if($staff->num_rows > 0): ?>
                <?php while($member = $staff->fetch_assoc()): ?>
                <tr>
                    <td class="employee-id"><?php echo $member['employee_id']; ?></td>
                    <td>
                        <div style="display: flex; align-items: center; gap: 10px;">
                            <div class="avatar">
                                <?php echo strtoupper(substr($member['full_name'], 0, 1)); ?>
                            </div>
                            <strong><?php echo htmlspecialchars($member['full_name']); ?></strong>
                        </div>
                    </td>
                    <td><?php echo $member['username']; ?></td>
                    <td>
                        <span class="role-badge role-<?php echo $member['role']; ?>">
                            <i class="fas <?php echo $member['role'] == 'Admin' ? 'fa-shield-alt' : ($member['role'] == 'Manager' ? 'fa-chart-line' : 'fa-user'); ?>"></i>
                            <?php echo $member['role']; ?>
                        </span>
                    </td>
                    <td><?php echo $member['email'] ?? '-'; ?></td>
                    <td><?php echo $member['phone'] ?? '-'; ?></td>
                    <td><?php echo formatCurrency($member['salary'] ?? 0); ?></td>
                    <td><?php echo $member['hire_date'] ? date('M d, Y', strtotime($member['hire_date'])) : '-'; ?></td>
                    <td>
                        <?php if($member['last_login']): ?>
                            <?php echo date('M d, Y', strtotime($member['last_login'])); ?>
                        <?php else: ?>
                            <span style="color: #999;"><i class="fas fa-clock"></i> Never</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if($member['is_active']): ?>
                            <span class="status-active"><i class="fas fa-circle" style="font-size: 8px;"></i> Active</span>
                        <?php else: ?>
                            <span class="status-inactive"><i class="fas fa-circle" style="font-size: 8px;"></i> Inactive</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <div class="action-buttons">
                            <?php if($member['is_active']): ?>
                                <a href="?status=0&id=<?php echo $member['staff_id']; ?>" class="btn-icon btn-deactivate" onclick="return confirm('Deactivate this staff member?')" title="Deactivate">
                                    <i class="fas fa-pause"></i>
                                </a>
                            <?php else: ?>
                                <a href="?status=1&id=<?php echo $member['staff_id']; ?>" class="btn-icon btn-activate" onclick="return confirm('Activate this staff member?')" title="Activate">
                                    <i class="fas fa-play"></i>
                                </a>
                            <?php endif; ?>
                            <a href="?delete=<?php echo $member['staff_id']; ?>" class="btn-icon btn-delete" onclick="return confirm('Delete this staff member permanently?')" title="Delete">
                                <i class="fas fa-trash"></i>
                            </a>
                        </div>
                    </td>
                </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="11" style="text-align: center; padding: 60px; color: #999;">
                        <i class="fas fa-users" style="font-size: 64px; margin-bottom: 20px; display: block;"></i>
                        <h3>No Staff Members</h3>
                        <p>Add your first staff member to get started</p>
                        <button onclick="openModal()" style="background: #2c3e50; color: white; border: none; padding: 10px 20px; border-radius: 8px; margin-top: 15px; cursor: pointer;">
                            <i class="fas fa-plus"></i> Add Staff Member
                        </button>
                    </td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<!-- Add Staff Modal -->
<div id="staffModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3><i class="fas fa-user-plus"></i> Add New Staff Member</h3>
            <span class="close" onclick="closeModal()">&times;</span>
        </div>
        <form method="POST" action="">
            <div class="modal-body">
                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-id-card"></i> Employee ID *</label>
                        <input type="text" name="employee_id" class="form-control" placeholder="e.g., EMP005" required>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-user"></i> Username *</label>
                        <input type="text" name="username" class="form-control" placeholder="Username" required>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-lock"></i> Password *</label>
                        <input type="password" name="password" class="form-control" placeholder="Password" required>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-user-tag"></i> Role *</label>
                        <select name="role" class="form-control" required>
                            <option value="">Select Role</option>
                            <option value="Admin">👑 Admin</option>
                            <option value="Manager">📊 Manager</option>
                            <option value="Receptionist">📞 Receptionist</option>
                            <option value="Housekeeping">🧹 Housekeeping</option>
                            <option value="Maintenance">🔧 Maintenance</option>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label><i class="fas fa-signature"></i> Full Name *</label>
                    <input type="text" name="full_name" class="form-control" placeholder="Full Name" required>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-envelope"></i> Email</label>
                        <input type="email" name="email" class="form-control" placeholder="email@example.com">
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-phone"></i> Phone</label>
                        <input type="text" name="phone" class="form-control" placeholder="Phone number">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-dollar-sign"></i> Salary</label>
                        <input type="number" name="salary" class="form-control" placeholder="Monthly salary" step="0.01">
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-calendar"></i> Hire Date</label>
                        <input type="date" name="hire_date" class="form-control">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-new" style="background: #95a5a6;" onclick="closeModal()">Cancel</button>
                <button type="submit" name="add_staff" class="btn-new">Save Staff</button>
            </div>
        </form>
    </div>
</div>

<script>
    function openModal() {
        document.getElementById('staffModal').style.display = 'block';
    }
    function closeModal() {
        document.getElementById('staffModal').style.display = 'none';
    }
    window.onclick = function(event) {
        var modal = document.getElementById('staffModal');
        if (event.target == modal) {
            closeModal();
        }
    }
</script>

<?php include 'includes/footer.php'; ?>