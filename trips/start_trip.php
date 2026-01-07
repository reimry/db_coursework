<?php
include_once __DIR__ . '/../auth_check.php';
include_once __DIR__ . '/../db_connect.php';
include_once __DIR__ . '/../tools/error_handler.php';
include_once __DIR__ . '/../includes/security_helper.php';
include_once __DIR__ . '/../includes/flash_messages.php';
$session_driver_id = $_SESSION['driver_id'] ?? null;
$is_driver_role = function_exists('is_driver') && is_driver();
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    require_csrf_token(); 
    $trip_id = sanitize_int($_POST['trip_id']);
    $departure_datetime = date('Y-m-d H:i:s');
    $conn->begin_transaction();
    try {
        $stmt = $conn->prepare("SELECT driver_id, vehicle_id, order_id, trip_status FROM trips WHERE trip_id = ?");
        $stmt->bind_param("i", $trip_id);
        $stmt->execute();
        $res = $stmt->get_result();
        $trip_data = $res->fetch_assoc();
        $stmt->close();
        if (!$trip_data) throw new Exception("Trip not found");
        if ($is_driver_role) {
            if (!$session_driver_id || (int)$trip_data['driver_id'] !== (int)$session_driver_id) {
                throw new Exception("Доступ заборонено: не ваш рейс.");
            }
        }
        if ($trip_data['trip_status'] !== 'planned') {
            throw new Exception("Рейс вже розпочато або завершено.");
        }
        $driver_id = $trip_data['driver_id'];
        $vehicle_id = $trip_data['vehicle_id'];
        $stmt = $conn->prepare("SELECT status FROM drivers WHERE driver_id = ?");
        $stmt->bind_param("i", $driver_id);
        $stmt->execute();
        $check = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if ($check && $check['status'] === 'on_trip') {
            throw new Exception("Водій вже у рейсі! (ID: $driver_id).");
        }
        $stmt = $conn->prepare("SELECT status FROM vehicles WHERE vehicle_id = ?");
        $stmt->bind_param("i", $vehicle_id);
        $stmt->execute();
        $check = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if ($check && $check['status'] === 'on_trip') {
            throw new Exception("Автомобіль вже у рейсі! (ID: $vehicle_id).");
        }
        $stmt = $conn->prepare("UPDATE trips SET trip_status = 'departed', departure_datetime = ? WHERE trip_id = ?");
        $stmt->bind_param("si", $departure_datetime, $trip_id);
        if (!$stmt->execute()) throw new Exception("Error updating trip");
        $stmt->close();
        $stmt = $conn->prepare("UPDATE orders SET status = 'in_progress' WHERE order_id = ?");
        $stmt->bind_param("i", $trip_data['order_id']);
        $stmt->execute();
        $stmt->close();
        $stmt = $conn->prepare("UPDATE drivers SET status = 'on_trip' WHERE driver_id = ?");
        $stmt->bind_param("i", $trip_data['driver_id']);
        $stmt->execute();
        $stmt->close();
        $stmt = $conn->prepare("UPDATE vehicles SET status = 'on_trip' WHERE vehicle_id = ?");
        $stmt->bind_param("i", $trip_data['vehicle_id']);
        $stmt->execute();
        $stmt->close();
        $conn->commit();
        redirect_with_success('/atp_db_1/index.php?page=trips', 'Рейс успішно розпочато!');
    } catch (Exception $e) {
        $conn->rollback();
        error_log($e->getMessage());
        redirect_with_error('/atp_db_1/index.php?page=trips', 'Сталася помилка при початку рейсу: ' . htmlspecialchars($e->getMessage()));
    }
}
?>
