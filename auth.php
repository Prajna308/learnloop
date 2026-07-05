<?php
// auth.php  – handles signup / login / logout POST requests
session_start();
require_once 'includes/config.php';

$action = $_POST['action'] ?? '';

// ─── LOGOUT ───────────────────────────────────────────────────────────────
if ($action === 'logout') {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params['path'], $params['domain'],
            $params['secure'], $params['httponly']
        );
    }
    session_destroy();
    // Prevent browser back button from showing cached dashboard
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    header('Location: index.php');
    exit;
}

// ─── SIGNUP ───────────────────────────────────────────────────────────────
if ($action === 'signup') {
    $name     = trim($_POST['full_name']   ?? '');
    $email    = trim($_POST['email']       ?? '');
    $password = trim($_POST['password']    ?? '');
    $role     = $_POST['role']             ?? '';
    $dept     = $_POST['department']       ?? '';
    $sem      = ($role === 'student') ? (int)($_POST['semester'] ?? 1) : null;

    // Basic validation
    $depts = ['BBA','BCA','BCOM','BSC','BA'];
    $roles = ['teacher','student'];
    if (!$name || !$email || !$password || !in_array($role,$roles) || !in_array($dept,$depts)) {
        $_SESSION['auth_error'] = 'Please fill all required fields correctly.';
        header('Location: index.php?tab=signup');
        exit;
    }
    if (strlen($password) < 6) {
        $_SESSION['auth_error'] = 'Password must be at least 6 characters.';
        header('Location: index.php?tab=signup');
        exit;
    }

    $db   = getDB();
    $stmt = $db->prepare('SELECT id FROM users WHERE email = ?');
    $stmt->bind_param('s', $email);
    $stmt->execute();
    if ($stmt->get_result()->num_rows > 0) {
        $_SESSION['auth_error'] = 'Email already registered. Please login.';
        header('Location: index.php?tab=signup');
        exit;
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $db->prepare('INSERT INTO users (full_name,email,password,role,department,semester) VALUES (?,?,?,?,?,?)');
    $stmt->bind_param('sssssi', $name, $email, $hash, $role, $dept, $sem);
    if ($stmt->execute()) {
        $_SESSION['auth_success'] = 'Account created! Please login.';
        header('Location: index.php?tab=login');
    } else {
        $_SESSION['auth_error'] = 'Registration failed. Try again.';
        header('Location: index.php?tab=signup');
    }
    exit;
}

// ─── LOGIN ────────────────────────────────────────────────────────────────
if ($action === 'login') {
    $email    = trim($_POST['email']    ?? '');
    $password = trim($_POST['password'] ?? '');
    $role     = $_POST['role']          ?? '';

    if (!$email || !$password || !in_array($role, ['teacher','student'])) {
        $_SESSION['auth_error'] = 'Please fill all fields.';
        header('Location: index.php?tab=login');
        exit;
    }

    $db   = getDB();
    $stmt = $db->prepare('SELECT id,full_name,password,role,department,semester FROM users WHERE email=? AND role=?');
    $stmt->bind_param('ss', $email, $role);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();

    if (!$user || !password_verify($password, $user['password'])) {
        $_SESSION['auth_error'] = 'Invalid credentials or wrong role selected.';
        header('Location: index.php?tab=login');
        exit;
    }

    $_SESSION['user_id']    = $user['id'];
    $_SESSION['full_name']  = $user['full_name'];
    $_SESSION['role']       = $user['role'];
    $_SESSION['department'] = $user['department'];
    $_SESSION['semester']   = $user['semester'];

    if ($user['role'] === 'teacher') {
        header('Location: teacher_dashboard.php');
    } else {
        header('Location: student_dashboard.php');
    }
    exit;
}

header('Location: index.php');
exit;
