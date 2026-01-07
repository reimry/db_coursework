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
    
    $id = sanitize_int($_POST['order_id']);
    $order_data = [
        'client_id' => sanitize_int($_POST['client_id']),
        'cargo_description' => sanitize_input($_POST['cargo_description']),
        'cargo_weight_kg' => sanitize_int($_POST['cargo_weight_kg']),
        'origin_address' => sanitize_input($_POST['origin_address']),
        'destination_address' => sanitize_input($_POST['destination_address'])
    ];
    $status = sanitize_input($_POST['status']);

    $validation = validate_order($conn, $order_data, true);
    
    if (!$validation['valid']) {
        redirect_with_errors('/atp_db_1/index.php?page=orders&action=edit&id=' . $id, $validation['errors']);
    }
    
    $client_id = $order_data['client_id'];
    $desc = $order_data['cargo_description'];
    $weight = $order_data['cargo_weight_kg'];
    $origin = $order_data['origin_address'];
    $destination = $order_data['destination_address'];

    $chk = db_fetch_one($conn, "SELECT status FROM orders WHERE order_id = ?", 'i', $id);
    if ($chk && in_array($chk['status'], ['in_progress', 'completed'])) {
        redirect_with_error('/atp_db_1/index.php?page=orders', "Неможливо редагувати замовлення в статусі " . htmlspecialchars($chk['status']));
    }

    $stmt = $conn->prepare("UPDATE orders SET client_id=?, cargo_description=?, cargo_weight_kg=?, origin_address=?, destination_address=?, status=? WHERE order_id=?");
    
    if ($stmt) {
        $stmt->bind_param("isisssi", $client_id, $desc, $weight, $origin, $destination, $status, $id);

        if ($stmt->execute()) {
            $stmt->close();
            redirect_with_success('/atp_db_1/index.php?page=orders', 'Замовлення успішно оновлено!');
        } else {
            $stmt->close();
            handleDbError($conn, null, true);
        }
    } else {
        handleDbError($conn, null, true);
    }
}
?>