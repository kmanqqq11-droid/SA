<?php
function formatCurrency($amount) {
    if ($amount == null || $amount == '') {
        return '$0.00';
    }
    return '$' . number_format((float)$amount, 2);
}

function getRoomStatusBadge($status) {
    $badges = [
        'Available' => '<span class="badge badge-success">✓ Available</span>',
        'Booked' => '<span class="badge badge-warning">📅 Booked</span>',
        'Occupied' => '<span class="badge badge-danger">👤 Occupied</span>',
        'Maintenance' => '<span class="badge badge-info">🔧 Maintenance</span>',
        'Cleaning' => '<span class="badge badge-primary">🧹 Cleaning</span>'
    ];
    return $badges[$status] ?? '<span class="badge">' . $status . '</span>';
}

function getBookingStatusBadge($status) {
    $badges = [
        'Pending' => '<span class="badge badge-warning">⏳ Pending</span>',
        'Confirmed' => '<span class="badge badge-success">✓ Confirmed</span>',
        'Checked In' => '<span class="badge badge-primary">🏨 Checked In</span>',
        'Checked Out' => '<span class="badge badge-info">📤 Checked Out</span>',
        'Cancelled' => '<span class="badge badge-danger">✗ Cancelled</span>'
    ];
    return $badges[$status] ?? '<span class="badge">' . $status . '</span>';
}

function calculateNights($check_in, $check_out) {
    $date1 = new DateTime($check_in);
    $date2 = new DateTime($check_out);
    return $date1->diff($date2)->days;
}

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function hasRole($role) {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === $role;
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: login.php');
        exit();
    }
}

function requireRole($role) {
    requireLogin();
    if (!hasRole($role) && $_SESSION['user_role'] !== 'Admin') {
        header('Location: dashboard.php');
        exit();
    }
}

function getDashboardStats($conn) {
    $stats = [];
    
    // Total rooms
    $result = $conn->query("SELECT COUNT(*) as total FROM rooms");
    $stats['total_rooms'] = $result->fetch_assoc()['total'];
    
    // Available rooms
    $result = $conn->query("SELECT COUNT(*) as available FROM rooms WHERE status = 'Available'");
    $stats['available_rooms'] = $result->fetch_assoc()['available'];
    
    // Occupied rooms
    $result = $conn->query("SELECT COUNT(*) as occupied FROM rooms WHERE status = 'Occupied'");
    $stats['occupied_rooms'] = $result->fetch_assoc()['occupied'];
    
    // Total guests
    $result = $conn->query("SELECT COUNT(*) as total_guests FROM guests");
    $stats['total_guests'] = $result->fetch_assoc()['total_guests'];
    
    // Today's check-ins
    $today = date('Y-m-d');
    $result = $conn->query("SELECT COUNT(*) as checkins FROM bookings WHERE check_in = '$today' AND status = 'Confirmed'");
    $stats['today_checkins'] = $result->fetch_assoc()['checkins'];
    
    // Today's check-outs
    $result = $conn->query("SELECT COUNT(*) as checkouts FROM bookings WHERE check_out = '$today' AND status = 'Checked In'");
    $stats['today_checkouts'] = $result->fetch_assoc()['checkouts'];
    
    // Today's revenue from payments table
    $result = $conn->query("SELECT SUM(amount) as revenue FROM payments WHERE payment_status = 'Completed' AND DATE(payment_date) = '$today'");
    $stats['today_revenue'] = $result->fetch_assoc()['revenue'] ?? 0;
    
    // Total revenue all time
    $result = $conn->query("SELECT SUM(amount) as total_revenue FROM payments WHERE payment_status = 'Completed'");
    $stats['total_revenue'] = $result->fetch_assoc()['total_revenue'] ?? 0;
    
    return $stats;
}

function getRecentBookings($conn, $limit = 10) {
    return $conn->query("SELECT b.*, CONCAT(g.first_name, ' ', g.last_name) as guest_name, r.room_number 
                         FROM bookings b 
                         JOIN guests g ON b.guest_id = g.guest_id 
                         JOIN rooms r ON b.room_id = r.room_id 
                         ORDER BY b.booking_date DESC LIMIT $limit");
}

function getTodayRevenue($conn) {
    $today = date('Y-m-d');
    $result = $conn->query("SELECT SUM(amount) as total FROM payments WHERE payment_status = 'Completed' AND DATE(payment_date) = '$today'");
    return $result->fetch_assoc()['total'] ?? 0;
}

function getMonthlyRevenue($conn) {
    $month = date('Y-m');
    $result = $conn->query("SELECT SUM(amount) as total FROM payments WHERE payment_status = 'Completed' AND DATE_FORMAT(payment_date, '%Y-%m') = '$month'");
    return $result->fetch_assoc()['total'] ?? 0;
}
?>