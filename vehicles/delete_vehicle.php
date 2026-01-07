<?php

include_once __DIR__ . '/../db_connect.php';
include_once __DIR__ . '/../tools/error_handler.php';
include_once __DIR__ . '/../includes/security_helper.php';
include_once __DIR__ . '/../includes/db_helper.php';
include_once __DIR__ . '/../includes/flash_messages.php';

if (isset($_GET['id'])) {
    $id = sanitize_int($_GET['id']);
    $redirect_url = '/atp_db_1/index.php?page=vehicles';

    
    $check = db_fetch_one($conn, "SELECT status FROM vehicles WHERE vehicle_id = ?", 'i', $id);
    if (!$check) {
        redirect_with_error($redirect_url, 'Автомобіль не знайдено.');
    }

    if ($check['status'] !== 'decommissioned') {
        redirect_with_error(
            $redirect_url,
            "Неможливо видалити авто зі статусом '" . htmlspecialchars($check['status']) . "'. Спочатку встановіть статус 'decommissioned'."
        );
    }

    $stmt = $conn->prepare("DELETE FROM vehicles WHERE vehicle_id=?");

    if ($stmt) {
        $stmt->bind_param("i", $id);

        if ($stmt->execute()) {
            $stmt->close();
            redirect_with_success($redirect_url, 'Автомобіль видалено.');
        } else {
            $stmt->close();
            if ($conn->errno == 1451) {
                redirect_with_error(
                    $redirect_url,
                    "Не можна видалити авто: воно фігурує в історії рейсів. Змініть статус на 'in_repair' або відмітьте як 'Списано'."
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