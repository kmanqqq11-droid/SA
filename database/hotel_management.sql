-- Create database
CREATE DATABASE IF NOT EXISTS hotel_management;
USE hotel_management;

-- Rooms table
CREATE TABLE rooms (
    room_id INT PRIMARY KEY AUTO_INCREMENT,
    room_number VARCHAR(10) NOT NULL UNIQUE,
    room_type ENUM('Standard', 'Deluxe', 'Suite', 'Presidential') NOT NULL,
    floor INT NOT NULL,
    status ENUM('Available', 'Booked', 'Occupied', 'Maintenance', 'Cleaning') DEFAULT 'Available',
    price_per_night DECIMAL(10,2) NOT NULL,
    capacity INT DEFAULT 2,
    bed_type VARCHAR(50),
    amenities TEXT,
    image VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Insert rooms
INSERT INTO rooms (room_number, room_type, floor, price_per_night, capacity, bed_type, amenities) VALUES
('101', 'Standard', 1, 85.00, 2, 'Queen Bed', 'WiFi, TV, AC, Attached Bathroom'),
('102', 'Standard', 1, 85.00, 2, 'Queen Bed', 'WiFi, TV, AC, Attached Bathroom'),
('103', 'Standard', 1, 85.00, 2, 'Twin Beds', 'WiFi, TV, AC, Attached Bathroom'),
('104', 'Standard', 1, 85.00, 2, 'Queen Bed', 'WiFi, TV, AC, Attached Bathroom'),
('105', 'Standard', 1, 85.00, 2, 'Twin Beds', 'WiFi, TV, AC, Attached Bathroom'),
('201', 'Deluxe', 2, 150.00, 3, 'King Bed', 'WiFi, TV, AC, Mini Bar, Bathtub, City View'),
('202', 'Deluxe', 2, 150.00, 3, 'King Bed', 'WiFi, TV, AC, Mini Bar, Bathtub, City View'),
('203', 'Deluxe', 2, 150.00, 3, 'Queen Bed + Single', 'WiFi, TV, AC, Mini Bar, Bathtub'),
('204', 'Deluxe', 2, 150.00, 3, 'King Bed', 'WiFi, TV, AC, Mini Bar, Bathtub, City View'),
('205', 'Deluxe', 2, 150.00, 3, 'Queen Bed + Single', 'WiFi, TV, AC, Mini Bar, Bathtub'),
('301', 'Suite', 3, 250.00, 4, 'King Bed + Sofa', 'WiFi, TV, AC, Kitchen, Living Room, Bathtub, Ocean View'),
('302', 'Suite', 3, 250.00, 4, 'King Bed + Sofa', 'WiFi, TV, AC, Kitchen, Living Room, Bathtub, Ocean View'),
('303', 'Suite', 3, 250.00, 4, '2 Queen Beds', 'WiFi, TV, AC, Kitchen, Living Room, Bathtub'),
('401', 'Presidential', 4, 500.00, 6, '2 King Beds + Sofa', 'WiFi, TV, AC, Full Kitchen, Living Room, Jacuzzi, Balcony, Ocean View'),
('402', 'Presidential', 4, 500.00, 6, '2 King Beds + Sofa', 'WiFi, TV, AC, Full Kitchen, Living Room, Jacuzzi, Balcony, Ocean View');

-- Guests table
CREATE TABLE guests (
    guest_id INT PRIMARY KEY AUTO_INCREMENT,
    guest_code VARCHAR(20) UNIQUE,
    first_name VARCHAR(50) NOT NULL,
    last_name VARCHAR(50) NOT NULL,
    email VARCHAR(100) UNIQUE,
    phone VARCHAR(20) NOT NULL,
    id_type ENUM('Passport', 'ID Card', 'Driver License') DEFAULT 'ID Card',
    id_number VARCHAR(50),
    nationality VARCHAR(50),
    address TEXT,
    emergency_contact VARCHAR(50),
    emergency_phone VARCHAR(20),
    total_stays INT DEFAULT 0,
    total_spent DECIMAL(10,2) DEFAULT 0,
    is_vip BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Bookings table
CREATE TABLE bookings (
    booking_id INT PRIMARY KEY AUTO_INCREMENT,
    booking_ref VARCHAR(20) UNIQUE,
    guest_id INT NOT NULL,
    room_id INT NOT NULL,
    check_in DATE NOT NULL,
    check_out DATE NOT NULL,
    adults INT DEFAULT 1,
    children INT DEFAULT 0,
    total_nights INT,
    subtotal DECIMAL(10,2),
    tax DECIMAL(10,2),
    total_amount DECIMAL(10,2),
    discount DECIMAL(10,2) DEFAULT 0,
    paid_amount DECIMAL(10,2) DEFAULT 0,
    status ENUM('Pending', 'Confirmed', 'Checked In', 'Checked Out', 'Cancelled', 'No Show') DEFAULT 'Pending',
    special_requests TEXT,
    booking_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (guest_id) REFERENCES guests(guest_id) ON DELETE CASCADE,
    FOREIGN KEY (room_id) REFERENCES rooms(room_id)
);

-- Services table
CREATE TABLE services (
    service_id INT PRIMARY KEY AUTO_INCREMENT,
    service_name VARCHAR(100) NOT NULL,
    category ENUM('Food', 'Spa', 'Laundry', 'Transport', 'Other') NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    description TEXT
);

-- Insert services
INSERT INTO services (service_name, category, price, description) VALUES
('Breakfast Buffet', 'Food', 15.00, 'International breakfast buffet'),
('Dinner Buffet', 'Food', 35.00, 'International dinner buffet'),
('Room Service', 'Food', 10.00, '24/7 Room service charge'),
('Spa Massage', 'Spa', 80.00, 'Full body massage 60min'),
('Facial Treatment', 'Spa', 60.00, 'Premium facial treatment'),
('Laundry Service', 'Laundry', 25.00, 'Per bag laundry service'),
('Airport Pickup', 'Transport', 50.00, 'Private car from airport'),
('City Tour', 'Transport', 120.00, 'Half day city tour');

-- Booking Services table
CREATE TABLE booking_services (
    id INT PRIMARY KEY AUTO_INCREMENT,
    booking_id INT NOT NULL,
    service_id INT NOT NULL,
    quantity INT DEFAULT 1,
    price DECIMAL(10,2),
    total DECIMAL(10,2),
    service_date DATE,
    FOREIGN KEY (booking_id) REFERENCES bookings(booking_id) ON DELETE CASCADE,
    FOREIGN KEY (service_id) REFERENCES services(service_id)
);

-- Payments table
CREATE TABLE payments (
    payment_id INT PRIMARY KEY AUTO_INCREMENT,
    booking_id INT NOT NULL,
    invoice_number VARCHAR(30) UNIQUE,
    amount DECIMAL(10,2) NOT NULL,
    payment_method ENUM('Cash', 'Credit Card', 'Debit Card', 'Bank Transfer', 'Mobile Payment') DEFAULT 'Cash',
    payment_status ENUM('Pending', 'Completed', 'Failed', 'Refunded') DEFAULT 'Pending',
    transaction_id VARCHAR(100),
    payment_date DATETIME,
    notes TEXT,
    FOREIGN KEY (booking_id) REFERENCES bookings(booking_id)
);

-- Housekeeping table
CREATE TABLE housekeeping (
    task_id INT PRIMARY KEY AUTO_INCREMENT,
    room_id INT NOT NULL,
    assigned_to VARCHAR(100),
    task_type ENUM('Daily Cleaning', 'Deep Cleaning', 'Linen Change', 'Maintenance', 'Checkout Cleaning') DEFAULT 'Daily Cleaning',
    priority ENUM('Low', 'Normal', 'High', 'Urgent') DEFAULT 'Normal',
    status ENUM('Pending', 'In Progress', 'Completed', 'Cancelled') DEFAULT 'Pending',
    assigned_date DATETIME,
    completed_date DATETIME,
    notes TEXT,
    FOREIGN KEY (room_id) REFERENCES rooms(room_id)
);

-- Staff table
CREATE TABLE staff (
    staff_id INT PRIMARY KEY AUTO_INCREMENT,
    employee_id VARCHAR(20) UNIQUE,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100),
    phone VARCHAR(20),
    role ENUM('Admin', 'Manager', 'Receptionist', 'Housekeeping', 'Maintenance') NOT NULL,
    salary DECIMAL(10,2),
    hire_date DATE,
    is_active BOOLEAN DEFAULT TRUE,
    last_login DATETIME,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Insert staff
INSERT INTO staff (employee_id, username, password, full_name, email, phone, role, hire_date) VALUES
('EMP001', 'admin', MD5('admin123'), 'John Smith', 'admin@hotel.com', '+1234567890', 'Admin', '2024-01-01'),
('EMP002', 'manager', MD5('manager123'), 'Sarah Johnson', 'manager@hotel.com', '+1234567891', 'Manager', '2024-01-15'),
('EMP003', 'reception', MD5('reception123'), 'Mike Brown', 'reception@hotel.com', '+1234567892', 'Receptionist', '2024-02-01'),
('EMP004', 'housekeep', MD5('housekeep123'), 'Lisa Wilson', 'housekeeping@hotel.com', '+1234567893', 'Housekeeping', '2024-02-10');

-- Reviews table
CREATE TABLE reviews (
    review_id INT PRIMARY KEY AUTO_INCREMENT,
    guest_id INT NOT NULL,
    booking_id INT NOT NULL,
    rating INT CHECK (rating >= 1 AND rating <= 5),
    comment TEXT,
    review_date DATETIME DEFAULT CURRENT_TIMESTAMP,
    status ENUM('Pending', 'Approved', 'Rejected') DEFAULT 'Pending',
    FOREIGN KEY (guest_id) REFERENCES guests(guest_id),
    FOREIGN KEY (booking_id) REFERENCES bookings(booking_id)
);

-- Activity logs
CREATE TABLE activity_logs (
    log_id INT PRIMARY KEY AUTO_INCREMENT,
    staff_id INT,
    action VARCHAR(255),
    details TEXT,
    ip_address VARCHAR(45),
    log_date DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (staff_id) REFERENCES staff(staff_id)
);

-- Create triggers
DELIMITER //
CREATE TRIGGER generate_booking_ref BEFORE INSERT ON bookings
FOR EACH ROW
BEGIN
    SET NEW.booking_ref = CONCAT('BK', DATE_FORMAT(NOW(), '%Y%m%d'), LPAD((SELECT IFNULL(MAX(booking_id), 0) + 1 FROM bookings), 4, '0'));
END//
CREATE TRIGGER generate_guest_code BEFORE INSERT ON guests
FOR EACH ROW
BEGIN
    SET NEW.guest_code = CONCAT('G', DATE_FORMAT(NOW(), '%Y%m'), LPAD((SELECT IFNULL(MAX(guest_id), 0) + 1 FROM guests), 4, '0'));
END//
DELIMITER ;