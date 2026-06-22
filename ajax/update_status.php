<?php
require_once '../config/database.php';
header('Content-Type: application/json');

session_start();
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

$id     = intval($_POST['id'] ?? 0);
$status = $_POST['status'] ?? '';
$table  = $_POST['table'] ?? '';

$allowed_tables = ['rooms', 'bookings', 'housekeeping'];
if (!in_array($table, $allowed_tables) || !$id || !$status) {
    echo json_encode(['success' => false]);
    exit();
}

$stmt = $conn->prepare("UPDATE `$table` SET status = ? WHERE " . ($table == 'rooms' ? 'room_id' : ($table == 'bookings' ? 'booking_id' : 'task_id')) . " = ?");
$stmt->bind_param("si", $status, $id);
echo json_encode(['success' => $stmt->execute()]);
?>
