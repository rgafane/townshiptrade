<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

define('DB_HOST',    getenv('DB_HOST')  ?: 'sql311.infinityfree.com');
define('DB_NAME',    getenv('DB_NAME')  ?: 'if0_42105318_townshiptrade');
define('DB_USER',    getenv('DB_USER')  ?: 'if0_42105318');
define('DB_PASS',    getenv('DB_PASS')  ?: 'TlqrZGJsrPVYWu');
define('DB_CHARSET', 'utf8mb4');

define('SITE_NAME', 'TownshipTrade');
define('SITE_URL',   getenv('SITE_URL') ?: 'http://rgafane.xo.je');
define('UPLOADS_DIR', __DIR__ . '/uploads/');
define('UPLOADS_URL', SITE_URL . '/uploads/');

define('SESSION_TIMEOUT', 1800);

function getDB(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            die(json_encode(['error' => 'Database connection failed. Check config.php']));
        }
    }
    return $pdo;
}


function startSecureSession(): void {
    if (session_status() === PHP_SESSION_NONE) {
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'secure'   => false,   // set true on HTTPS hosting
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }
  
    if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity']) > SESSION_TIMEOUT) {
        session_unset();
        session_destroy();
        header('Location: ' . SITE_URL . '/index.php?timeout=1');
        exit;
    }
    $_SESSION['last_activity'] = time();
}

function isLoggedIn(): bool {
    return isset($_SESSION['user_id']);
}

function requireLogin(): void {
    if (!isLoggedIn()) {
        header('Location: ' . SITE_URL . '/index.php?redirect=1');
        exit;
    }
}

function requireRole(string ...$roles): void {
    requireLogin();
    if (!in_array($_SESSION['user_role'] ?? '', $roles, true)) {
        header('Location: ' . SITE_URL . '/index.php?forbidden=1');
        exit;
    }
}

function currentUser(): array {
    return [
        'id'   => $_SESSION['user_id']   ?? null,
        'name' => $_SESSION['user_name'] ?? 'Guest',
        'role' => $_SESSION['user_role'] ?? 'guest',
        'email'=> $_SESSION['user_email']?? '',
    ];
}

function sanitize(string $val): string {
    return htmlspecialchars(trim($val), ENT_QUOTES, 'UTF-8');
}

function redirect(string $url): void {
    header("Location: $url");
    exit;
}

function logAdminAction(int $adminId, string $action, string $targetType, int $targetId, string $details = ''): void {
    $db = getDB();
    $stmt = $db->prepare("INSERT INTO audit_log (admin_id, action, target_type, target_id, details) VALUES (?,?,?,?,?)");
    $stmt->execute([$adminId, $action, $targetType, $targetId, $details]);
}
