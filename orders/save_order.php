<?php
include_once __DIR__ . '/../auth_check.php';
include_once __DIR__ . '/../db_connect.php';
include_once __DIR__ . '/../tools/error_handler.php';
include_once __DIR__ . '/../includes/security_helper.php';
include_once __DIR__ . '/../includes/flash_messages.php';
include_once __DIR__ . '/../includes/validation_helper.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    require_csrf_token();
    
    $client_id = null;
    
    if (!empty($_POST['client_id'])) {
        
        $client_id = sanitize_int($_POST['client_id']);
    } elseif (!empty($_POST['new_company_name']) || !empty($_POST['new_contact_person'])) {
        
        $new_client_data = [
            'company_name' => sanitize_input($_POST['new_company_name'] ?? ''),
            'contact_person' => sanitize_input($_POST['new_contact_person'] ?? ''),
            'client_phone' => sanitize_input($_POST['new_client_phone'] ?? ''),
            'client_email' => sanitize_email($_POST['new_client_email'] ?? '')
        ];
        
        $client_validation = validate_client($conn, $new_client_data);
        
        if (!$client_validation['valid']) {
            redirect_with_errors('/atp_db_1/index.php?page=orders&action=add', $client_validation['errors']);
        }
        
        $name = !empty($new_client_data['company_name']) ? $new_client_data['company_name'] : '';
        $person = !empty($new_client_data['contact_person']) ? $new_client_data['contact_person'] : '';
        $phone = !empty($new_client_data['client_phone']) ? $new_client_data['client_phone'] : '';
        $email = !empty($new_client_data['client_email']) ? $new_client_data['client_email'] : '';
        
        $client_stmt = $conn->prepare("INSERT INTO clients (company_name, contact_person, client_phone, client_email) VALUES (?, ?, ?, ?)");
        
        if ($client_stmt) {
            $client_stmt->bind_param("ssss", $name, $person, $phone, $email);
            
            if ($client_stmt->execute()) {
                $client_id = $conn->insert_id;
                $client_stmt->close();
            } else {
                $client_stmt->close();
                handleDbError($conn, null, true);
                return;
            }
        } else {
            handleDbError($conn, null, true);
            return;
        }
    } else {
        redirect_with_errors('index.php?page=orders&action=add', ['Оберіть існуючого клієнта або створіть нового.']);
    }
    
    $order_data = [
        'client_id' => $client_id,
        'cargo_description' => sanitize_input($_POST['cargo_description']),
        'cargo_weight_kg' => sanitize_int($_POST['cargo_weight_kg']),
        'origin_address' => sanitize_input($_POST['origin_address']),
        'destination_address' => sanitize_input($_POST['destination_address'])
    ];
    
    $status = 'new'; 

    $validation = validate_order($conn, $order_data);
    
    if (!$validation['valid']) {
        redirect_with_errors('/atp_db_1/index.php?page=orders&action=add', $validation['errors']);
    }
    
    $client_id = $order_data['client_id'];
    $cargo_description = $order_data['cargo_description'];
    $cargo_weight_kg = $order_data['cargo_weight_kg'];
    $origin_address = $order_data['origin_address'];
    $destination_address = $order_data['destination_address'];

    $order_date = date('Y-m-d');
    $stmt = $conn->prepare("INSERT INTO orders (client_id, cargo_description, cargo_weight_kg, origin_address, destination_address, order_date, status) VALUES (?, ?, ?, ?, ?, ?, ?)");
    
    if ($stmt) {
        $stmt->bind_param("isissss", $client_id, $cargo_description, $cargo_weight_kg, $origin_address, $destination_address, $order_date, $status);
        
        if ($stmt->execute()) {
            $stmt->close();
            header("Location: /atp_db_1/index.php?page=orders"); 
            exit;
        } else {
            $stmt->close();
            handleDbError($conn, null, true);
        }
    } else {
        handleDbError($conn, null, true);
    }
}
?>