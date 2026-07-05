<?php
// includes/config.php
// ─── Database Configuration ───────────────────────────────────────────────
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');          // Change if your MySQL has a password
define('DB_NAME', 'learnloop');

// ─── Upload directory (inside project folder) ─────────────────────────────
define('UPLOAD_DIR', __DIR__ . '/../uploads/');
define('UPLOAD_URL', 'uploads/');   // relative URL

// ─── Department → Subjects mapping ────────────────────────────────────────
define('DEPT_SUBJECTS', [
    'BBA'  => ['Business Communication','Financial Accounting','Marketing Management',
                'Human Resource Management','Business Law','Entrepreneurship',
                'Organisational Behaviour','Business Ethics'],
    'BCA'  => ['Programming in C','Data Structures','Database Management Systems',
                'Computer Networks','Web Technologies','Software Engineering',
                'Operating Systems','Artificial Intelligence'],
    'BCOM' => ['Financial Accounting','Business Economics','Corporate Law',
                'Taxation','Financial Management','Auditing',
                'Cost Accounting','Business Statistics'],
    'BSC'  => ['Mathematics','Physics','Chemistry','Biology',
                'Statistics','Computer Science','Environmental Science','Biotechnology'],
    'BA'   => ['English Literature','History','Political Science','Sociology',
                'Psychology','Economics','Philosophy','Geography'],
]);

// ─── Create connection ─────────────────────────────────────────────────────
function getDB(): mysqli {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    if ($conn->connect_error) {
        die(json_encode(['error' => 'Database connection failed: ' . $conn->connect_error]));
    }
    $conn->set_charset('utf8mb4');
    return $conn;
}

// ─── Session helper ────────────────────────────────────────────────────────
function requireLogin(): void {
    if (session_status() === PHP_SESSION_NONE) session_start();
    if (empty($_SESSION['user_id'])) {
        header('Location: index.php');
        exit;
    }
}

function requireRole(string $role): void {
    requireLogin();
    if ($_SESSION['role'] !== $role) {
        header('Location: index.php');
        exit;
    }
}
