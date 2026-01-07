<?php
include_once __DIR__ . '/../auth_check.php';
include_once __DIR__ . '/../db_connect.php';
include_once __DIR__ . '/../tools/error_handler.php';
include_once __DIR__ . '/../includes/security_helper.php';
include_once __DIR__ . '/../includes/flash_messages.php';
include_once __DIR__ . '/../includes/validation_helper.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    require_csrf_token();
    
    
    $id = sanitize_int($_POST['client_id']);
    $client_data = [
        'company_name' => sanitize_input($_POST['company_name']),
        'contact_person' => sanitize_input($_POST['contact_person']),
        'client_phone' => sanitize_input($_POST['client_phone']),
        'client_email' => sanitize_email($_POST['client_email'] ?? '')
    ];
    
    
    $validation = validate_client($conn, $client_data, true, $id);
    
    if (!$validation['valid']) {
        redirect_with_errors('/atp_db_1/index.php?page=clients&action=edit&id=' . $id, $validation['errors']);
    }
    
    
    $name = !empty($client_data['company_name']) ? $client_data['company_name'] : '';
    $person = !empty($client_data['contact_person']) ? $client_data['contact_person'] : '';
    $phone = !empty($client_data['client_phone']) ? $client_data['client_phone'] : '';
    $email = !empty($client_data['client_email']) ? $client_data['client_email'] : '';

    $stmt = $conn->prepare("UPDATE clients SET company_name=?, contact_person=?, client_phone=?, client_email=? WHERE client_id=?");
    
    if ($stmt) {
        $stmt->bind_param("ssssi", $name, $person, $phone, $email, $id);
        
        if ($stmt->execute()) {
            $stmt->close();
            redirect_with_success('/atp_db_1/index.php?page=clients', 'Дані клієнта успішно оновлено!');
        } else {
            $stmt->close();
            handleDbError($conn, null, true);
        }
    } else {
        handleDbError($conn, null, true);
    }
}
?>