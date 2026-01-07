<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['user_id'])) {
    header("Location: /atp_db_1/login.php");
    exit; 
}
if (isset($_SESSION['user_id'])) {
    include_once __DIR__ . '/db_connect.php';
    include_once __DIR__ . '/includes/db_helper.php';
    $exists = db_fetch_one($conn, "SELECT user_id FROM users WHERE user_id = ?", 'i', (int)$_SESSION['user_id']);
    if (!$exists) {
        session_unset();
        session_destroy();
        header("Location: /atp_db_1/login.php");
        exit;
    }
}
if (!isset($_SESSION['role'])) {
    $_SESSION['role'] = 'admin';
}
function current_role() {
    return $_SESSION['role'] ?? 'admin';
}
function is_admin() {
    return current_role() === 'admin';
}
function is_driver() {
    return current_role() === 'driver';
}
function require_role(array $roles) {
    if (!in_array(current_role(), $roles, true)) {
        http_response_code(403);
        echo "Доступ заборонено для цієї ролі.";
        exit;
    }
}
function require_admin() {
    require_role(['admin']);
}
function require_driver_ownership(?int $owner_driver_id) {
    if (is_driver()) {
        $session_driver_id = isset($_SESSION['driver_id']) ? (int)$_SESSION['driver_id'] : null;
        if (!$owner_driver_id || $session_driver_id !== (int)$owner_driver_id) {
            http_response_code(403);
            echo "Доступ заборонено: не ваш запис.";
            exit;
        }
    }
}
if (is_driver()) {
    $script_name = basename($_SERVER['SCRIPT_NAME'] ?? '');
    if ($script_name === 'index.php') {
        return;
    }
    $driver_allowed_scripts = [
        'index.php',
        'login.php',
        'logout.php',
        'start_trip.php',
        'complete_trip.php',
        'save_trip_completion.php',
        'start_trip_form.php'
    ];
    if (!in_array($script_name, $driver_allowed_scripts, true)) {
        http_response_code(403);
        echo "Доступ заборонено для ролі 'driver'.";
        exit;
    }
}
?>