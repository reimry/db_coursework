<?php
require_admin();
include_once __DIR__ . '/../db_connect.php';
include_once __DIR__ . '/../tools/error_handler.php';
include_once __DIR__ . '/../includes/security_helper.php';
include_once __DIR__ . '/../includes/db_helper.php';
include_once __DIR__ . '/../includes/flash_messages.php';
if (!isset($_GET['id'])) {
    redirect_with_error('/atp_db_1/index.php?page=archive', 'Не вказано рейс для видалення.');
}
$trip_id = sanitize_int($_GET['id']);
$trip = db_fetch_one($conn, 
    "SELECT trip_id, is_archived, trip_status, order_id, driver_id, vehicle_id FROM trips WHERE trip_id = ?", 
    'i', 
    $trip_id
);
if (!$trip) {
    redirect_with_error('/atp_db_1/index.php?page=archive', 'Рейс не знайдено.');
}
if (!$trip['is_archived']) {
    redirect_with_error('/atp_db_1/index.php?page=archive', 'Можна видаляти тільки архівні рейси.');
}
if ($trip['trip_status'] !== 'arrived') {
    redirect_with_error('/atp_db_1/index.php?page=archive', 
        'Можна видаляти тільки завершені рейси (статус: arrived).');
}
if ($trip['order_id']) {
    $order_exists = db_fetch_one($conn, "SELECT order_id FROM orders WHERE order_id = ?", 'i', $trip['order_id']);
    if (!$order_exists) {
    }
}
$stmt = $conn->prepare("DELETE FROM trips WHERE trip_id = ?");
if (!$stmt) {
    handleDbError($conn);
    exit;
}
$stmt->bind_param("i", $trip_id);
if (!$stmt->execute()) {
    $stmt->close();   
    if ($conn->errno == 1451) {
        redirect_with_error('/atp_db_1/index.php?page=archive', 
            'Неможливо видалити: рейс має пов\'язані дані. Перевірте обмеження бази даних.');
    } else {
        handleDbError($conn);
    }
    exit;
}
$stmt->close();
$table_check = $conn->query("SHOW TABLES LIKE 'triparchive'");
if ($table_check && $table_check->num_rows > 0) {
    $stmt = $conn->prepare("DELETE FROM triparchive WHERE trip_id = ?");
    if ($stmt) {
        $stmt->bind_param("i", $trip_id);
        $stmt->execute();
        $stmt->close();
    }
}
redirect_with_success('/atp_db_1/index.php?page=archive', 
    'Архівний рейс успішно видалено назавжди.');
$conn->close();
?>

