<?php
// DropZone Configuration

define('ADMIN_PASSWORD', 'ChangeThisToYourOwnStrongPassword_2026');
define('MAX_UPLOAD_SIZE', 100 * 1024 * 1024); // 100 MB

define('DATA_DIR', __DIR__ . '/data');
define('UPLOAD_DIR', __DIR__ . '/uploads');
define('DB_FILE', DATA_DIR . '/files.json');

// Ensure directories exist
if (!is_dir(DATA_DIR)) {
    mkdir(DATA_DIR, 0755, true);
}

if (!is_dir(UPLOAD_DIR)) {
    mkdir(UPLOAD_DIR, 0755, true);
}

if (!file_exists(DB_FILE)) {
    file_put_contents(DB_FILE, '[]');
}

// Session security
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'httponly' => true,
        'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'samesite' => 'Strict'
    ]);
    session_start();
}

function is_admin() {
    return !empty($_SESSION['is_admin']);
}

function csrf_token() {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function verify_csrf() {
    $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    return isset($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $token);
}

function read_files() {
    $data = json_decode(file_get_contents(DB_FILE), true);
    return is_array($data) ? $data : [];
}

function save_files($files) {
    file_put_contents(
        DB_FILE,
        json_encode($files, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE),
        LOCK_EX
    );
}
