<?php
// ============================================================
// config/db.php — Database Connection
// ============================================================
// Uses PDO for secure prepared statements
// ============================================================

define('DB_HOST', 'localhost');
define('DB_USER', 'root');          // Change for production
define('DB_PASS', '');              // Change for production
define('DB_NAME', 'catering_system');
define('DB_CHARSET', 'utf8mb4');

// Site config
define('SITE_NAME', 'CaterPro');
define('SITE_URL',  'http://localhost/catering-system');

/**
 * Returns a PDO database connection (singleton pattern)
 */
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
            // In production, log this instead of displaying
            die('<div style="font-family:sans-serif;color:#c0392b;padding:30px;">
                <h2>Database Connection Failed</h2>
                <p>' . htmlspecialchars($e->getMessage()) . '</p>
                <p>Please check your database settings in <code>config/db.php</code></p>
                </div>');
        }
    }
    return $pdo;
}

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ============================================================
// Helper Functions
// ============================================================

/**
 * Redirect to a URL
 */
function redirect(string $url): void {
    header("Location: $url");
    exit;
}

/**
 * Check if user is logged in; redirect to login if not
 */
function requireLogin(): void {
    if (empty($_SESSION['user_id'])) {
        redirect(SITE_URL . '/auth/login.php');
    }
}

/**
 * Check if logged-in user has a specific role
 */
function requireRole(string ...$roles): void {
    requireLogin();
    if (!in_array($_SESSION['role'], $roles)) {
        redirect(SITE_URL . '/auth/login.php?error=unauthorized');
    }
}

/**
 * Get current logged-in user data
 */
function currentUser(): ?array {
    if (empty($_SESSION['user_id'])) return null;
    return [
        'id'        => $_SESSION['user_id'],
        'name'      => $_SESSION['full_name'],
        'email'     => $_SESSION['email'],
        'role'      => $_SESSION['role'],
    ];
}

/**
 * Sanitize output (prevent XSS)
 */
function e(string $str): string {
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}

/**
 * Format currency in PKR
 */
function formatCurrency(float $amount): string {
    return 'PKR ' . number_format($amount, 0);
}

/**
 * Format a date nicely
 */
function formatDate(string $date): string {
    return date('d M Y', strtotime($date));
}

/**
 * Get a Bootstrap badge class for booking/payment status
 */
function statusBadge(string $status): string {
    $map = [
        'Pending'     => 'warning',
        'Confirmed'   => 'primary',
        'In Progress' => 'info',
        'Completed'   => 'success',
        'Cancelled'   => 'danger',
        'Partial'     => 'warning',
        'Paid'        => 'success',
        'Refunded'    => 'secondary',
    ];
    $color = $map[$status] ?? 'secondary';
    return "<span class=\"badge bg-{$color}\">" . e($status) . "</span>";
}

/**
 * Flash message system
 */
function setFlash(string $type, string $msg): void {
    $_SESSION['flash'] = ['type' => $type, 'msg' => $msg];
}

function getFlash(): ?array {
    if (!empty($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

/**
 * Count unread notifications for current user
 */
function countNotifications(): int {
    if (empty($_SESSION['user_id'])) return 0;
    $pdo  = getDB();
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
    $stmt->execute([$_SESSION['user_id']]);
    return (int) $stmt->fetchColumn();
}
