<?php
include_once __DIR__ . '/../db_connect.php';
include_once __DIR__ . '/../tools/error_handler.php';
include_once __DIR__ . '/../includes/security_helper.php';
if (isset($_GET['id'])) {
    $id = sanitize_int($_GET['id']);
    $check_stmt = $conn->prepare("SELECT trip_status FROM trips WHERE trip_id=?");
    $check_stmt->bind_param("i", $id);
    $check_stmt->execute();
    $result = $check_stmt->get_result();
    $trip = $result->fetch_assoc();
    $check_stmt->close();
    if (!$trip) {
        die("Рейс не знайдено");
    }
    if ($trip['trip_status'] != 'arrived') {
        echo "<div style='color:red; padding:20px;'>";
        echo "<h3>Помилка архівування</h3>";
        echo "<p>Можна архівувати тільки завершені рейси (статус 'arrived').</p>";
        echo "<p>Поточний статус: <strong>" . htmlspecialchars($trip['trip_status']) . "</strong></p>";
        echo "<a href='trips.php' class='btn-add'>Повернутися до списку</a>";
        echo "</div>";
        exit;
    }
    $stmt = $conn->prepare("UPDATE trips SET is_archived=TRUE WHERE trip_id=?");
    if ($stmt) {
        $stmt->bind_param("i", $id);
        if ($stmt->execute()) {
            header("Cache-Control: no-cache, no-store, must-revalidate");
            header("Pragma: no-cache");
            header("Expires: 0");
            header("Location: /atp_db_1/index.php?page=trips", true, 303);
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
