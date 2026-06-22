<?php
require_once 'config/database.php';
require_once 'includes/functions.php';
requireLogin();

$page_title = 'Add New Guest';
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $first_name      = $_POST['first_name'];
    $last_name       = $_POST['last_name'];
    $email           = $_POST['email'];
    $phone           = $_POST['phone'];
    $id_type         = $_POST['id_type'];
    $id_number       = $_POST['id_number'];
    $nationality     = $_POST['nationality'];
    $address         = $_POST['address'];
    $emergency_contact = $_POST['emergency_contact'];
    $emergency_phone = $_POST['emergency_phone'];

    $stmt = $conn->prepare("INSERT INTO guests (first_name, last_name, email, phone, id_type, id_number, nationality, address, emergency_contact, emergency_phone) VALUES (?,?,?,?,?,?,?,?,?,?)");
    $stmt->bind_param("ssssssssss", $first_name, $last_name, $email, $phone, $id_type, $id_number, $nationality, $address, $emergency_contact, $emergency_phone);

    if ($stmt->execute()) {
        header('Location: guests.php');
        exit();
    } else {
        $message = '<div class="alert alert-danger">Error adding guest: ' . $conn->error . '</div>';
    }
}
?>
<?php include 'includes/header.php'; ?>

<?php echo $message; ?>

<div class="form-container">
    <h2><i class="fas fa-user-plus"></i> Add New Guest</h2>
    <form method="POST">
        <div class="form-grid">
            <div class="form-group">
                <label><i class="fas fa-user"></i> First Name *</label>
                <input type="text" name="first_name" class="form-control" required>
            </div>
            <div class="form-group">
                <label><i class="fas fa-user"></i> Last Name *</label>
                <input type="text" name="last_name" class="form-control" required>
            </div>
            <div class="form-group">
                <label><i class="fas fa-envelope"></i> Email</label>
                <input type="email" name="email" class="form-control">
            </div>
            <div class="form-group">
                <label><i class="fas fa-phone"></i> Phone *</label>
                <input type="text" name="phone" class="form-control" required>
            </div>
            <div class="form-group">
                <label><i class="fas fa-id-card"></i> ID Type</label>
                <select name="id_type" class="form-control">
                    <option value="ID Card">ID Card</option>
                    <option value="Passport">Passport</option>
                    <option value="Driver License">Driver License</option>
                </select>
            </div>
            <div class="form-group">
                <label><i class="fas fa-id-badge"></i> ID Number</label>
                <input type="text" name="id_number" class="form-control">
            </div>
            <div class="form-group">
                <label><i class="fas fa-flag"></i> Nationality</label>
                <input type="text" name="nationality" class="form-control">
            </div>
            <div class="form-group">
                <label><i class="fas fa-phone-alt"></i> Emergency Contact Name</label>
                <input type="text" name="emergency_contact" class="form-control">
            </div>
            <div class="form-group">
                <label><i class="fas fa-phone-volume"></i> Emergency Phone</label>
                <input type="text" name="emergency_phone" class="form-control">
            </div>
            <div class="form-group full-width">
                <label><i class="fas fa-map-marker-alt"></i> Address</label>
                <textarea name="address" class="form-control" rows="3"></textarea>
            </div>
        </div>
        <div style="text-align: right; margin-top: 20px;">
            <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save Guest</button>
            <a href="guests.php" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
</div>

<?php include 'includes/footer.php'; ?>
