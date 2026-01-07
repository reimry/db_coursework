<?php
function generate_csrf_token() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (!isset($_SESSION['csrf_token']) || !isset($_SESSION['csrf_token_time']) || 
        (time() - $_SESSION['csrf_token_time']) > 3600) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        $_SESSION['csrf_token_time'] = time();
    }
    return $_SESSION['csrf_token'];
}
function get_csrf_token() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    return $_SESSION['csrf_token'] ?? null;
}
function validate_csrf_token($token) {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (!isset($_SESSION['csrf_token'])) {
        return false;
    }
    if (isset($_SESSION['csrf_token_time']) && (time() - $_SESSION['csrf_token_time']) > 3600) {
        unset($_SESSION['csrf_token']);
        unset($_SESSION['csrf_token_time']);
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}
function sanitize_input($input) {
    if (!is_string($input)) {
        return $input;
    }
    $input = trim($input);
    $input = str_replace("\0", '', $input);
    return $input;
}
function sanitize_int($input) {
    return (int)$input;
}
function sanitize_email($input) {
    $email = sanitize_input($input);
    return filter_var($email, FILTER_SANITIZE_EMAIL);
}
function validate_password($password, $min_length = 8) {
    $errors = [];
    if (strlen($password) < $min_length) {
        $errors[] = "Пароль має містити мінімум {$min_length} символів";
    }
    return [
        'valid' => empty($errors),
        'errors' => $errors
    ];
}
function csrf_field() {
    $token = generate_csrf_token();
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars($token) . '">';
}
function require_csrf_token() {
    if ($_SERVER["REQUEST_METHOD"] != "POST") {
        return true; 
    }
    if (!isset($_POST['csrf_token']) || !validate_csrf_token($_POST['csrf_token'])) {
        http_response_code(403);
        die("Помилка безпеки: Невірний CSRF токен. Будь ласка, спробуйте ще раз.");
    }
    return true;
}
function get_client_ip() {
    $ip_keys = ['HTTP_CLIENT_IP', 'HTTP_X_FORWARDED_FOR', 'REMOTE_ADDR'];
    foreach ($ip_keys as $key) {
        if (array_key_exists($key, $_SERVER) === true) {
            foreach (explode(',', $_SERVER[$key]) as $ip) {
                $ip = trim($ip);
                if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false) {
                    return $ip;
                }
            }
        }
    }
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}
function record_login_attempt($conn, $username, $success = false) {
    if (!function_exists('db_query_prepared')) {
        require_once __DIR__ . '/db_helper.php';
    } 
    $ip_address = get_client_ip();
    $username = sanitize_input($username);
    $sql = "INSERT INTO login_attempts (username, ip_address, success) VALUES (?, ?, ?)";
    db_query_prepared($conn, $sql, 'ssi', $username, $ip_address, $success ? 1 : 0);
}
function check_account_lockout($conn, $username, $max_attempts = 5, $lockout_minutes = 15) {
    if (!function_exists('db_fetch_one')) {
        require_once __DIR__ . '/db_helper.php';
    }
    $username = sanitize_input($username);
    $lockout_seconds = $lockout_minutes * 60;
    $cutoff_time = date('Y-m-d H:i:s', time() - $lockout_seconds);
    $sql = "SELECT COUNT(*) as attempt_count, MAX(attempt_time) as last_attempt 
            FROM login_attempts 
            WHERE username = ? AND success = 0 AND attempt_time > ?";
    $result = db_fetch_one($conn, $sql, 'ss', $username, $cutoff_time);
    $attempt_count = (int)($result['attempt_count'] ?? 0);
    $last_attempt = $result['last_attempt'] ?? null;
    if ($attempt_count >= $max_attempts && $last_attempt) {
        $last_attempt_ts = strtotime($last_attempt);
        $unlock_time = $last_attempt_ts + $lockout_seconds;
        $remaining = max(0, $unlock_time - time());
        return [
            'locked' => true,
            'remaining_time' => $remaining,
            'attempts' => $attempt_count
        ];
    }
    return [
        'locked' => false,
        'remaining_time' => null,
        'attempts' => $attempt_count
    ];
}
function clear_login_attempts($conn, $username) {
    if (!function_exists('db_query_prepared')) {
        require_once __DIR__ . '/db_helper.php';
    }
    $username = sanitize_input($username);
    $sql = "DELETE FROM login_attempts WHERE username = ? AND success = 0";
    db_query_prepared($conn, $sql, 's', $username);
}
function get_remaining_attempts($conn, $username, $max_attempts = 5) {
    $lockout_info = check_account_lockout($conn, $username, $max_attempts);
    if ($lockout_info['locked']) {
        return 0;
    }
    return max(0, $max_attempts - $lockout_info['attempts']);
}
?>

