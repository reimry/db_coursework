<?php

require_admin();

include_once __DIR__ . '/../db_connect.php';
include_once __DIR__ . '/../includes/db_helper.php';
include_once __DIR__ . '/../includes/flash_messages.php';

$stmt = $conn->prepare("DELETE FROM users WHERE role = 'driver'");
if (!$stmt) {
    redirect_with_error('/atp_db_1/index.php?page=drivers', 'Не вдалося підготувати запит.');
}

if (!$stmt->execute()) {
    $stmt->close();
    redirect_with_error('/atp_db_1/index.php?page=drivers', 'Не вдалося видалити логіни водіїв.');
}

$deleted_count = $stmt->affected_rows;
$stmt->close();

$msg = $deleted_count > 0
    ? "Усі логіни водіїв видалено ({$deleted_count})."
    : "Логіни водіїв відсутні.";

redirect_with_success('/atp_db_1/index.php?page=drivers', $msg);

