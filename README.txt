Grand Plaza Hotel Management System
=====================================

REQUIREMENTS
------------
- PHP 7.4+
- MySQL 5.7+
- Apache/Nginx web server (XAMPP / WAMP / LAMP)

INSTALLATION
------------
1. Copy the Grand_Plaza_HMS folder to your web server root
   e.g., C:/xampp/htdocs/ for XAMPP on Windows

2. Import the database:
   - Open phpMyAdmin: http://localhost/phpmyadmin
   - Click "Import", select: database/hotel_management.sql
   - Click "Go"

3. Configure database (if needed):
   - Edit: config/database.php
   - Update DB_HOST, DB_USER, DB_PASS if your credentials differ
   - Update BASE_URL to match your server URL

4. Access the system:
   - URL: http://localhost/Grand_Plaza_HMS/
   - You will be redirected to the login page

LOGIN CREDENTIALS
-----------------
Admin:        admin       / admin123
Manager:      manager     / manager123
Receptionist: reception   / reception123
Housekeeping: housekeep   / housekeep123

FEATURES
--------
- Dashboard with real-time statistics
- Room management (Standard / Deluxe / Suite / Presidential)
- Guest management with profiles, nationality, emergency contacts
- Booking management with full lifecycle (Pending → Confirmed → Check In → Check Out)
- Invoice generation & printing
- Payment recording (Cash, Credit Card, Bank Transfer, Mobile)
- Housekeeping task management with priorities
- Reports with date filtering
- Staff management (Admin/Manager only)
- Services catalogue (Food, Spa, Laundry, Transport)
- Role-based access control (Admin, Manager, Receptionist, Housekeeping)

FILE STRUCTURE
--------------
Grand_Plaza_HMS/
├── config/database.php       — DB connection & site constants
├── includes/
│   ├── header.php            — Sidebar navigation & layout
│   ├── footer.php            — Closing tags & JS
│   └── functions.php         — Helper functions & auth
├── assets/
│   ├── css/style.css         — Full stylesheet
│   └── js/script.js          — jQuery interactions
├── ajax/update_status.php    — AJAX status updates
├── database/hotel_management.sql
├── index.php                 — Redirect to login/dashboard
├── login.php / logout.php
├── dashboard.php
├── bookings.php / new_booking.php
├── guests.php / new_guest.php / guest_detail.php
├── rooms.php
├── housekeeping.php
├── payments.php
├── invoice.php
├── reports.php
└── staff.php
