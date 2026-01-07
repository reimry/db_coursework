<?php

include_once __DIR__ . '/../db_connect.php';
include_once __DIR__ . '/../tools/error_handler.php';
include_once __DIR__ . '/../includes/security_helper.php';
include_once __DIR__ . '/../includes/db_helper.php';
include_once __DIR__ . '/../includes/flash_messages.php';

if (isset($_GET['id'])) {
    $id = sanitize_int($_GET['id']);
    $redirect_url = '/atp_db_1/index.php?page=clients';

    
    
    $cnt = db_fetch_value($conn, "SELECT COUNT(*) as cnt FROM orders WHERE client_id = ?", 'i', $id);
    if ($cnt > 0) {
        redirect_with_error(
            $redirect_url,
            "Неможливо видалити клієнта: Існує " . htmlspecialchars($cnt) . " записів замовлень. Історія співпраці не може бути видалена."
        );
    }

    $stmt = $conn->prepare("DELETE FROM clients WHERE client_id = ?");
    
    if ($stmt) {
        $stmt->bind_param("i", $id);
        
        if ($stmt->execute()) {
            $stmt->close();
            redirect_with_success($redirect_url, 'Клієнта успішно видалено.');
        } else {
            $stmt->close();
            if ($conn->errno == 1451) {
                redirect_with_error(
                    $redirect_url,
                    "Не можна видалити цього клієнта, оскільки в базі є його замовлення. Спочатку видаліть всі замовлення цієї компанії, а потім спробуйте знову."
                );
            } else {
                handleDbError($conn, null, true);
            }
        }
    } else {
        handleDbError($conn, null, true);
    }
}
$conn->close();
?>