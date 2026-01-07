<?php
include_once __DIR__ . '/../auth_check.php';
include_once __DIR__ . '/../db_connect.php';
include_once __DIR__ . '/../tools/error_handler.php';
include_once __DIR__ . '/../includes/security_helper.php';
include_once __DIR__ . '/../includes/flash_messages.php';
include_once __DIR__ . '/../includes/validation_helper.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    require_csrf_token();
    
    
    $driver_data = [
        'full_name' => sanitize_input($_POST['full_name']),
        'phone_number' => sanitize_input($_POST['phone_number']),
        'license_category' => sanitize_input($_POST['license_category']),
        'employment_date' => sanitize_input($_POST['employment_date'])
    ];
    
    
    $employment_date = $driver_data['employment_date'];
    $today = date('Y-m-d');
    if ($employment_date > $today) {
        $status = 'onboarding'; 
    } else {
        $status = 'available'; 
    }

    
    $validation = validate_driver($conn, $driver_data);
    
    if (!$validation['valid']) {
        redirect_with_errors('/atp_db_1/index.php?page=drivers&action=add', $validation['errors']);
    }
    
    
    $full_name = $driver_data['full_name'];
    $phone_number = $driver_data['phone_number'];
    $license_category = $driver_data['license_category'];

    $stmt = $conn->prepare("INSERT INTO drivers (full_name, phone_number, license_category, employment_date, status) VALUES (?, ?, ?, ?, ?)");
    
    if ($stmt) {
        $stmt->bind_param("sssss", $full_name, $phone_number, $license_category, $employment_date, $status);
        
        if ($stmt->execute()) {
            $stmt->close();
            redirect_with_success('/atp_db_1/index.php?page=drivers', 'Водія успішно додано!');
        } else {
            $stmt->close();
            handleDbError($conn, null, true);
        }
    } else {
        handleDbError($conn, null, true);
    }
}
?>