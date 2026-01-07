<?php

require_admin();
include_once __DIR__ . '/../db_connect.php';
include_once __DIR__ . '/../tools/error_handler.php';
include_once __DIR__ . '/../includes/security_helper.php';
include_once __DIR__ . '/../includes/db_helper.php';
include_once __DIR__ . '/../includes/flash_messages.php';

if (!isset($_GET['id'])) {
    redirect_with_error('/atp_db_1/index.php?page=orders', 'Не вказано замовлення для видалення.');
}

$id = sanitize_int($_GET['id']);

$check = db_fetch_one($conn, "SELECT status FROM orders WHERE order_id = ?", 'i', $id);
if (!$check) {
    redirect_with_error('/atp_db_1/index.php?page=orders', 'Замовлення не знайдено.');
}

if (!in_array($check['status'], ['cancelled', 'completed'], true)) {
    redirect_with_error(
        '/atp_db_1/index.php?page=orders',
        'Видаляти можна тільки скасовані або завершені замовлення. Поточний статус: ' . htmlspecialchars($check['status'])
    );
}

$stmt = $conn->prepare("DELETE FROM trips WHERE order_id = ?");
if ($stmt) {
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->close();
}

$stmt = $conn->prepare("DELETE FROM triparchive WHERE order_id = ?");
if ($stmt) {
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->close();
}

$stmt = $conn->prepare("DELETE FROM orders WHERE order_id=?");

if ($stmt) {
    $stmt->bind_param("i", $id);
    
    if ($stmt->execute()) {
        $stmt->close();
        redirect_with_success('/atp_db_1/index.php?page=orders', 'Замовлення видалено.');
    } else {
        $stmt->close();
        handleDbError($conn);
    }
} else {
    handleDbError($conn);
}

$conn->close();
?>