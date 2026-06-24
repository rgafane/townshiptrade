<?php
// ─────────────────────────────────────────
// TownshipTrade – Auth Handler
// Handles login, registration, logout via POST
// ─────────────────────────────────────────
require_once __DIR__ . '/../config.php';
startSecureSession();

header('Content-Type: application/json');

$action = $_POST['action'] ?? '';

// ─── LOGIN ────────────────────────────────
if ($action === 'login') {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!$email || !$password) {
        echo json_encode(['success' => false, 'message' => 'Please fill in all fields.']);
        exit;
    }

    $db   = getDB();
    $stmt = $db->prepare("SELECT id, full_name, email, password_hash, role, is_active FROM users WHERE email = ? LIMIT 1");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password_hash'])) {
        echo json_encode(['success' => false, 'message' => 'Invalid email or password.']);
        exit;
    }

    if (!$user['is_active']) {
        echo json_encode(['success' => false, 'message' => 'Your account has been suspended. Contact support.']);
        exit;
    }

    // Set session
    session_regenerate_id(true);
    $_SESSION['user_id']    = $user['id'];
    $_SESSION['user_name']  = $user['full_name'];
    $_SESSION['user_role']  = $user['role'];
    $_SESSION['user_email'] = $user['email'];

    // Determine redirect by role
    $redirect = match($user['role']) {
        'superadmin', 'admin' => SITE_URL . '/admin/dashboard.php',
        'seller'              => SITE_URL . '/seller/dashboard.php',
        default               => SITE_URL . '/marketplace.php',
    };

    echo json_encode(['success' => true, 'redirect' => $redirect, 'name' => $user['full_name'], 'role' => $user['role']]);
    exit;
}

// ─── REGISTER ─────────────────────────────
if ($action === 'register') {
    $full_name = trim($_POST['full_name'] ?? '');
    $email     = trim($_POST['email'] ?? '');
    $phone     = trim($_POST['phone'] ?? '');
    $password  = $_POST['password'] ?? '';
    $confirm   = $_POST['confirm_password'] ?? '';
    $role      = in_array($_POST['role'] ?? '', ['buyer','seller']) ? $_POST['role'] : 'buyer';
    $province  = trim($_POST['province'] ?? '');
    $township  = trim($_POST['township'] ?? '');

    // Validation
    if (!$full_name || !$email || !$password) {
        echo json_encode(['success' => false, 'message' => 'Name, email and password are required.']);
        exit;
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(['success' => false, 'message' => 'Please enter a valid email address.']);
        exit;
    }
    if (strlen($password) < 8) {
        echo json_encode(['success' => false, 'message' => 'Password must be at least 8 characters.']);
        exit;
    }
    if ($password !== $confirm) {
        echo json_encode(['success' => false, 'message' => 'Passwords do not match.']);
        exit;
    }

    $db = getDB();

    // Check duplicate email
    $stmt = $db->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'An account with that email already exists.']);
        exit;
    }

    $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
    $stmt = $db->prepare("INSERT INTO users (full_name, email, phone, password_hash, role, province, township) VALUES (?,?,?,?,?,?,?)");
    $stmt->execute([$full_name, $email, $phone, $hash, $role, $province, $township]);
    $userId = $db->lastInsertId();

    // Auto-login after registration
    session_regenerate_id(true);
    $_SESSION['user_id']    = $userId;
    $_SESSION['user_name']  = $full_name;
    $_SESSION['user_role']  = $role;
    $_SESSION['user_email'] = $email;

    $redirect = $role === 'seller' ? SITE_URL . '/seller/dashboard.php' : SITE_URL . '/marketplace.php';
    echo json_encode(['success' => true, 'redirect' => $redirect, 'name' => $full_name]);
    exit;
}

// ─── LOGOUT ───────────────────────────────
if ($action === 'logout') {
    session_unset();
    session_destroy();
    echo json_encode(['success' => true, 'redirect' => SITE_URL . '/index.php']);
    exit;
}

echo json_encode(['success' => false, 'message' => 'Unknown action.']);
