<?php

require_admin();
include_once __DIR__ . '/../db_connect.php';
include_once __DIR__ . '/../tools/error_handler.php';
include_once __DIR__ . '/../includes/security_helper.php';
include_once __DIR__ . '/../includes/db_helper.php';
include_once __DIR__ . '/../includes/flash_messages.php';

if (!isset($_GET['id'])) {
    redirect_with_error('/atp_db_1/index.php?page=drivers', 'Не вказано водія для видалення.');
}

$id = sanitize_int($_GET['id']);

$check = db_fetch_one($conn, "SELECT status FROM drivers WHERE driver_id = ?", 'i', $id);

if (!$check) {
    redirect_with_error('/atp_db_1/index.php?page=drivers', 'Водія не знайдено.');
}

if (!in_array($check['status'], ['fired', 'onboarding'])) {
    $status_text = match($check['status']) {
        'on_trip' => 'у рейсі',
        'reserved' => 'зарезервований',
        'available' => 'активний (вільний)',
        'on_vacation' => 'у відпустці',
        default => 'активний'
    };
    redirect_with_error('/atp_db_1/index.php?page=drivers', "Неможливо видалити водія, який {$status_text}. Спочатку змініть статус на 'fired'.");
}

db_query_prepared($conn, "DELETE FROM users WHERE driver_id = ?", 'i', $id);

$stmt = $conn->prepare("DELETE FROM drivers WHERE driver_id = ?");

if ($stmt) {
    $stmt->bind_param("i", $id);
    if ($stmt->execute()) {
        $stmt->close();
        
        redirect_with_success('/atp_db_1/index.php?page=drivers', 'Водія та його логін видалено.');
    } else {
        if ($conn->errno == 1451) {
            $stmt->close();
            redirect_with_error('/atp_db_1/index.php?page=drivers', 'Не можна видалити: існує історія рейсів. Змініть статус на fired.');
        } else {
            handleDbError($conn);
            $stmt->close();
            
        }
    }
} else {
    handleDbError($conn);
}

$conn->close();
?>