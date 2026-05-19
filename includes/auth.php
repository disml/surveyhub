<?php
// includes/auth.php  –  Session & authentication helpers
require_once __DIR__ . '/db.php';

function startSecureSession(): void {
    if (session_status() === PHP_SESSION_NONE) {
        session_set_cookie_params([
            'lifetime' => SESSION_LIFETIME,
            'path'     => '/',
            'secure'   => isset($_SERVER['HTTPS']),
            'httponly' => true,
            'samesite' => 'Strict',
        ]);
        session_start();
        // Regenerate ID periodically to prevent fixation
        if (!isset($_SESSION['_initiated'])) {
            session_regenerate_id(true);
            $_SESSION['_initiated'] = true;
        }
    }
}

function isLoggedIn(): bool {
    startSecureSession();
    return isset($_SESSION['user_id']);
}

function requireLogin(): void {
    if (!isLoggedIn()) {
        header('Location: ' . APP_URL . '/login.php');
        exit;
    }
}

function requireAdmin(): void {
    requireLogin();
    if ($_SESSION['role'] !== 'admin') {
        header('Location: ' . APP_URL . '/dashboard.php');
        exit;
    }
}

function currentUser(): array|false {
    if (!isLoggedIn()) return false;
    return DB::one('SELECT * FROM users WHERE user_id = ?', [$_SESSION['user_id']]);
}

// TODO: add brute-force rate limiting
function loginUser(array $user): void {
    startSecureSession();
    session_regenerate_id(true);
    $_SESSION['user_id']  = $user['user_id'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['role']     = $user['role'];
    $_SESSION['is_premium'] = $user['is_premium'] ?? 0;
}

function logoutUser(): void {
    startSecureSession();
    session_unset();
    session_destroy();
}

function hashPassword(string $password): string {
    return password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
}

function verifyPassword(string $password, string $hash): bool {
    return password_verify($password, $hash);
}

function generateToken(int $length = 32): string {
    return bin2hex(random_bytes($length));
}

function sanitize(string $value): string {
    return htmlspecialchars(strip_tags(trim($value)), ENT_QUOTES, 'UTF-8');
}

function redirect(string $url): void {
    header('Location: ' . $url);
    exit;
}

function flash(string $type, string $message): void {
    startSecureSession();
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function getFlash(): array|null {
    startSecureSession();
    if (isset($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $f;
    }
    return null;
}

function csrfToken(): string {
    startSecureSession();
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = generateToken();
    }
    return $_SESSION['csrf_token'];
}

function verifyCsrf(bool $regenerate = false): void {
    startSecureSession();
    $token = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
        http_response_code(403);
        die('CSRF validation failed.');
    }
    if ($regenerate) { unset($_SESSION["csrf_token"]); }
}

function recordLoginAttempt(string $ip): void {
    startSecureSession();
    $key = 'login_attempts_' . md5($ip);
    $_SESSION[$key] = ($_SESSION[$key] ?? 0) + 1;
    $_SESSION[$key . '_time'] = time();
}

function isLoginBlocked(string $ip): bool {
    startSecureSession();
    $key = 'login_attempts_' . md5($ip);
    $attempts = $_SESSION[$key] ?? 0;
    $lastTime = $_SESSION[$key . '_time'] ?? 0;
    if ($attempts >= 5 && (time() - $lastTime) < 600) {
        return true;
    }
    if ((time() - $lastTime) >= 600) {
        unset($_SESSION[$key], $_SESSION[$key . '_time']);
    }
    return false;
}

function sanitizeInt(mixed $value): int {
    return (int) filter_var($value, FILTER_SANITIZE_NUMBER_INT);
}

function sanitizeEmail(string $value): string|false {
    return filter_var(trim($value), FILTER_SANITIZE_EMAIL);
}

function validateEmail(string $value): bool {
    return (bool) filter_var($value, FILTER_VALIDATE_EMAIL);
}
