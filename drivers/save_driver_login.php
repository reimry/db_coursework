<?php
include_once __DIR__ . '/../auth_check.php';
require_admin();

include_once __DIR__ . '/../db_connect.php';
include_once __DIR__ . '/../includes/db_helper.php';
include_once __DIR__ . '/../includes/security_helper.php';
include_once __DIR__ . '/../includes/validation_helper.php';
include_once __DIR__ . '/../includes/flash_messages.php';

require_csrf_token();

$driver_id = isset($_POST['driver_id']) ? sanitize_int($_POST['driver_id']) : null;
$username  = isset($_POST['username']) ? sanitize_input($_POST['username']) : '';
$password  = $_POST['password'] ?? '';
$password_confirm = $_POST['password_confirm'] ?? '';

$errors = [];

if (!$driver_id) {
    $errors[] = "Оберіть водія.";
}

if (strlen($username) < 3 || strlen($username) > 50) {
    $errors[] = "Логін має бути від 3 до 50 символів.";
}

if ($password !== $password_confirm) {
    $errors[] = "Паролі не співпадають.";
}

$pwd_check = validate_password($password, 8);
if (!$pwd_check['valid']) {
    $errors = array_merge($errors, $pwd_check['errors']);
}

$driver = db_fetch_one(
    $conn,
    "SELECT d.driver_id, d.full_name, u.user_id AS driver_user_id
     FROM drivers d
     LEFT JOIN users u ON u.driver_id = d.driver_id AND u.role = 'driver'
     WHERE d.driver_id = ?",
    'i',
    $driver_id
);

if (!$driver) {
    $errors[] = "Водія не знайдено.";
} elseif (!empty($driver['driver_user_id'])) {
    $errors[] = "Для цього водія логін уже існує.";
}

$existing_user = db_fetch_one($conn, "SELECT user_id FROM users WHERE username = ?", 's', $username);
if ($existing_user) {
    $errors[] = "Такий логін уже використовується.";
}

if (!empty($errors)) {
    redirect_with_errors('/atp_db_1/index.php?page=drivers&action=create_login&id=' . (int)$driver_id, $errors);
}

$password_hash = password_hash($password, PASSWORD_BCRYPT);

$stmt = $conn->prepare("INSERT INTO users (username, password_hash, role, driver_id) VALUES (?, ?, 'driver', ?)");
if (!$stmt) {
    redirect_with_error('/atp_db_1/index.php?page=drivers&action=create_login&id=' . (int)$driver_id, 'Не вдалося створити логін. Спробуйте ще раз.');
}
$stmt->bind_param('ssi', $username, $password_hash, $driver_id);
if (!$stmt->execute()) {
    $stmt->close();
    redirect_with_error('/atp_db_1/index.php?page=drivers&action=create_login&id=' . (int)$driver_id, 'Не вдалося створити логін. Спробуйте ще раз.');
}
$stmt->close();

redirect_with_success('/atp_db_1/index.php?page=drivers', 'Логін для водія створено успішно.');

