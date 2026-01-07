<?php

error_reporting(E_ALL);
ini_set('display_errors', 0); 

include_once __DIR__ . '/../auth_check.php';
include_once __DIR__ . '/../db_connect.php';
include_once __DIR__ . '/../tools/error_handler.php';
include_once __DIR__ . '/../includes/security_helper.php';
include_once __DIR__ . '/../includes/db_helper.php';
include_once __DIR__ . '/../includes/flash_messages.php';
include_once __DIR__ . '/../includes/validation_helper.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    require_csrf_token();
    
    
    $id = sanitize_int($_POST['driver_id']);
    
    
    $current_driver = db_fetch_one($conn, "SELECT employment_date FROM drivers WHERE driver_id = ?", 'i', $id);
    $employment_date = '';
    if (isset($_POST['employment_date']) && !empty($_POST['employment_date'])) {
        $employment_date = sanitize_input($_POST['employment_date']);
    } elseif ($current_driver && isset($current_driver['employment_date'])) {
        $employment_date = $current_driver['employment_date'];
    }
    
    $driver_data = [
        'full_name' => sanitize_input($_POST['full_name']),
        'phone_number' => sanitize_input($_POST['phone_number']),
        'license_category' => sanitize_input($_POST['license_category']),
        'employment_date' => $employment_date
    ];
    $status = sanitize_input($_POST['status'] ?? ''); 

    
    $current_check = db_fetch_one($conn, "SELECT status FROM drivers WHERE driver_id = ?", 'i', $id);
    if (!$current_check) {
        redirect_with_error('/atp_db_1/index.php?page=drivers', 'Водія не знайдено');
    }
    
    
    
    if (in_array($current_check['status'], ['on_trip', 'reserved', 'onboarding'])) {
        $status_text = match($current_check['status']) {
            'on_trip' => 'у рейсі',
            'reserved' => 'зарезервований',
            'onboarding' => 'на стадії оформлення',
            default => $current_check['status']
        };
        redirect_with_error('/atp_db_1/index.php?page=drivers', "Редагування заборонено! Водій " . $status_text . ". Поточний статус: " . htmlspecialchars($current_check['status']));
    }

    
    
    if (empty($status)) {
        $status = $current_check['status'];
    }

    
    $validation = validate_driver($conn, $driver_data, true);
    
    if (!$validation['valid']) {
        redirect_with_errors('/atp_db_1/index.php?page=drivers&action=edit&id=' . $id, $validation['errors']);
    }
    
    
    $name = $driver_data['full_name'];
    $phone = $driver_data['phone_number'];
    $cat = $driver_data['license_category'];

    $stmt = $conn->prepare("UPDATE drivers SET full_name=?, phone_number=?, license_category=?, status=? WHERE driver_id=?");
    
    if ($stmt) {
        $stmt->bind_param("ssssi", $name, $phone, $cat, $status, $id);
        
        if ($stmt->execute()) {
            $stmt->close();
            redirect_with_success('/atp_db_1/index.php?page=drivers', 'Дані водія успішно оновлено!');
        } else {
            $stmt->close();
            handleDbError($conn, null, true);
        }
    } else {
        handleDbError($conn, null, true);
    }
}
?>