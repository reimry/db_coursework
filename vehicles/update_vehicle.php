<?php
include_once __DIR__ . '/../auth_check.php';
include_once __DIR__ . '/../db_connect.php';
include_once __DIR__ . '/../tools/error_handler.php';
include_once __DIR__ . '/../includes/security_helper.php';
include_once __DIR__ . '/../includes/db_helper.php';
include_once __DIR__ . '/../includes/flash_messages.php';
include_once __DIR__ . '/../includes/validation_helper.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    require_csrf_token();
    
    
    $id = sanitize_int($_POST['vehicle_id']);
    $vehicle_data = [
        'license_plate' => sanitize_input($_POST['license_plate']),
        'model' => sanitize_input($_POST['model']),
        'load_capacity_kg' => sanitize_int($_POST['load_capacity_kg']),
        'mileage' => sanitize_int($_POST['mileage'])
    ];
    $status = sanitize_input($_POST['status'] ?? '');
    
    
    $current_check = db_fetch_one($conn, "SELECT status FROM vehicles WHERE vehicle_id = ?", 'i', $id);
    if (!$current_check) {
        redirect_with_error('/atp_db_1/index.php?page=vehicles', 'Автомобіль не знайдено');
    }

    
    if (!in_array($current_check['status'], ['available', 'decommissioned'])) {
        redirect_with_error('/atp_db_1/index.php?page=vehicles', "Редагування заборонено! Авто в статусі '" . htmlspecialchars($current_check['status']) . "'. Можна редагувати тільки 'available' або 'decommissioned'.");
    }

    
    
    if (empty($status)) {
        $status = $current_check['status'];
    }
    
    
    $validation = validate_vehicle($conn, $vehicle_data, true, $id);
    
    if (!$validation['valid']) {
        redirect_with_errors('/atp_db_1/index.php?page=vehicles&action=edit&id=' . $id, $validation['errors']);
    }

    
    $plate = $vehicle_data['license_plate'];
    $model = $vehicle_data['model'];
    $load = $vehicle_data['load_capacity_kg'];
    $mileage = $vehicle_data['mileage'];

    $stmt = $conn->prepare("UPDATE vehicles SET license_plate=?, model=?, load_capacity_kg=?, mileage=?, status=? WHERE vehicle_id=?");
    
    if ($stmt) {
        $stmt->bind_param("ssidsi", $plate, $model, $load, $mileage, $status, $id);
        
        if ($stmt->execute()) {
            $stmt->close();
            redirect_with_success('/atp_db_1/index.php?page=vehicles', 'Дані автомобіля успішно оновлено!');
        } else {
            $stmt->close();
            handleDbError($conn, null, true);
        }
    } else {
        handleDbError($conn, null, true);
    }
}
?>