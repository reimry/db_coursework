<?php
include_once __DIR__ . '/../db_connect.php';
include_once __DIR__ . '/../tools/error_handler.php';
include_once __DIR__ . '/../includes/security_helper.php';
if (isset($_GET['id'])) {
    $id = sanitize_int($_GET['id']);
    $stmt = $conn->prepare("UPDATE trips SET is_archived=FALSE WHERE trip_id=?");
    if ($stmt) {
        $stmt->bind_param("i", $id);
        if ($stmt->execute()) {
            header("Cache-Control: no-cache, no-store, must-revalidate");
            header("Pragma: no-cache");
            header("Expires: 0");
            header("Location: /atp_db_1/index.php?page=archive", true, 303);
            exit;
        } else {
            handleDbError($conn);
        }
        $stmt->close();
    } else {
        handleDbError($conn);
    }
}
$conn->close();
?>
