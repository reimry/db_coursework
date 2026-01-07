<?php
include_once __DIR__ . '/../auth_check.php';
include_once __DIR__ . '/../db_connect.php';
include_once __DIR__ . '/../tools/error_handler.php';
include_once __DIR__ . '/../includes/security_helper.php';
include_once __DIR__ . '/../includes/flash_messages.php';
include_once __DIR__ . '/../includes/validation_helper.php';
$is_driver_role = function_exists('is_driver') && is_driver();
$session_driver_id = $_SESSION['driver_id'] ?? null;
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    require_csrf_token();
    $trip_id = sanitize_int($_POST['trip_id']);
    $arrival_datetime = date('Y-m-d H:i:s');
    $completion_data = [
        'distance_km' => sanitize_int($_POST['distance_km']),
        'fuel_spent_liters' => (float)$_POST['fuel_spent_liters']
    ];
    $validation = validate_trip_completion($completion_data);
    if (!$validation['valid']) {
        redirect_with_errors('/atp_db_1/index.php?page=trips&action=complete&id=' . $trip_id, $validation['errors']);
    }
    $distance_km = $completion_data['distance_km'];
    $fuel_spent_liters = $completion_data['fuel_spent_liters'];
    $conn->begin_transaction();
    try {
        $stmt = $conn->prepare("SELECT driver_id, vehicle_id, order_id, departure_datetime, trip_status FROM trips WHERE trip_id = ?");
        $stmt->bind_param("i", $trip_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        $stmt->close();
        if (!$row) throw new Exception("Рейс не знайдено");
        if ($is_driver_role) {
            if (!$session_driver_id || (int)$row['driver_id'] !== (int)$session_driver_id) {
                throw new Exception("Доступ заборонено: не ваш рейс.");
            }
            if ($row['trip_status'] !== 'departed') {
                throw new Exception("Рейс має бути у статусі 'departed' для завершення.");
            }
        } 
        $driver_id = $row['driver_id'];
        $vehicle_id = $row['vehicle_id'];
        $order_id = $row['order_id'];
        $arr_ts = strtotime($arrival_datetime);
        $dep_ts = strtotime($row['departure_datetime']);
        if ($arr_ts < $dep_ts) {
            throw new Exception("Помилка: Час прибуття не може бути раніше часу виїзду. Перевірте налаштування часу сервера.");
        }
        $stmt = $conn->prepare("UPDATE trips SET trip_status = 'arrived', arrival_datetime = ?, distance_km = ?, fuel_spent_liters = ? WHERE trip_id = ?");
        $stmt->bind_param("sddi", $arrival_datetime, $distance_km, $fuel_spent_liters, $trip_id);
        if (!$stmt->execute()) throw new Exception("Помилка оновлення рейсу");
        $stmt->close();
        $stmt = $conn->prepare("UPDATE drivers SET status = 'available' WHERE driver_id = ?");
        $stmt->bind_param("i", $driver_id);
        $stmt->execute();
        $stmt->close();
        $stmt = $conn->prepare("UPDATE vehicles SET status = 'available', mileage = mileage + ? WHERE vehicle_id = ?");
        $stmt->bind_param("di", $distance_km, $vehicle_id);
        $stmt->execute();
        $stmt->close();
        $stmt = $conn->prepare("UPDATE orders SET status = 'completed' WHERE order_id = ?");
        $stmt->bind_param("i", $order_id);
        $stmt->execute();
        $stmt->close();
        $conn->commit();
        redirect_with_success('/atp_db_1/index.php?page=trips', 'Рейс успішно завершено!');
    } catch (Exception $e) {
        $conn->rollback();
        error_log($e->getMessage());
        redirect_with_error('/atp_db_1/index.php?page=trips', 'Сталася помилка при завершенні рейсу: ' . htmlspecialchars($e->getMessage()));
    }
}
?>