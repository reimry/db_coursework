<?php
include_once __DIR__ . '/../auth_check.php';
include_once __DIR__ . '/../db_connect.php';
include_once __DIR__ . '/../tools/error_handler.php';
include_once __DIR__ . '/../includes/security_helper.php';
include_once __DIR__ . '/../includes/flash_messages.php';
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    require_csrf_token();
    $order_id = sanitize_int($_POST['order_id']);
    $driver_id = sanitize_int($_POST['driver_id']);
    $vehicle_id = sanitize_int($_POST['vehicle_id']);
    if (empty($order_id) || empty($driver_id) || empty($vehicle_id)) {
        redirect_with_error('/atp_db_1/index.php?page=trips&action=add', 'Помилка: Не всі дані обрано.');
    }
    $conn->begin_transaction();
    try { 
        $stmt = $conn->prepare("INSERT INTO trips (order_id, vehicle_id, driver_id, trip_status) VALUES (?, ?, ?, 'planned')");
        $stmt->bind_param("iii", $order_id, $vehicle_id, $driver_id);
        if (!$stmt->execute()) throw new Exception("Помилка при створенні рейсу");
        $stmt->close(); 
        $stmt = $conn->prepare("UPDATE orders SET status = 'in_progress' WHERE order_id = ?");
        $stmt->bind_param("i", $order_id);
        if (!$stmt->execute()) throw new Exception("Помилка оновлення замовлення");
        $stmt->close();
        $stmt = $conn->prepare("UPDATE drivers SET status = 'reserved' WHERE driver_id = ?");
        $stmt->bind_param("i", $driver_id);
        $stmt->execute();
        $stmt->close();
        $stmt = $conn->prepare("UPDATE vehicles SET status = 'reserved' WHERE vehicle_id = ?");
        $stmt->bind_param("i", $vehicle_id);
        $stmt->execute();
        $stmt->close();
        $conn->commit();
        redirect_with_success('/atp_db_1/index.php?page=trips', 'Рейс успішно створено!');
    } catch (Exception $e) {
        $conn->rollback();
        error_log($e->getMessage());
        redirect_with_error('/atp_db_1/index.php?page=trips&action=add', 'Сталася помилка при створенні рейсу. Спробуйте ще раз.');
    }
} else {
    echo "Некоректний запит";
}
?>