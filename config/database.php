<?php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'hotel_management');
define('BASE_URL', 'http://localhost/Hotel_Management_System/');
define('HOTEL_NAME', 'Grand Plaza Hotel');
define('HOTEL_PHONE', '+1 (555) 123-4567');
define('HOTEL_EMAIL', 'info@grandplaza.com');
define('HOTEL_ADDRESS', '123 Luxury Avenue, Downtown, City');

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
$conn->set_charset("utf8mb4");
session_start();
?>