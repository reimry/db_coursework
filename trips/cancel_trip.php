<?php
include_once __DIR__ . '/../db_connect.php';
include_once __DIR__ . '/../tools/error_handler.php';
include_once __DIR__ . '/../includes/security_helper.php';
if (isset($_GET['id'])) {
    $trip_id = sanitize_int($_GET['id']);
    $conn->begin_transaction();
    try {
        $stmt = $conn->prepare("SELECT driver_id, vehicle_id, order_id, trip_status FROM trips WHERE trip_id = ?");
        $stmt->bind_param("i", $trip_id);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        if (!$row) die("Trip not found");
        if ($row['trip_status'] !== 'planned') die("Only PLANNED trips can be cancelled here.");
        $stmt = $conn->prepare("UPDATE drivers SET status = 'available' WHERE driver_id = ?");
        $stmt->bind_param("i", $row['driver_id']);
        $stmt->execute();
        $stmt = $conn->prepare("UPDATE vehicles SET status = 'available' WHERE vehicle_id = ?");
        $stmt->bind_param("i", $row['vehicle_id']);
        $stmt->execute();
        $stmt = $conn->prepare("UPDATE orders SET status = 'new' WHERE order_id = ?");
        $stmt->bind_param("i", $row['order_id']);
        $stmt->execute();
        $stmt = $conn->prepare("DELETE FROM trips WHERE trip_id = ?");
        $stmt->bind_param("i", $trip_id);
        $stmt->execute();
        $conn->commit();
        header("Cache-Control: no-cache, no-store, must-revalidate");
        header("Pragma: no-cache");
        header("Expires: 0");
        header("Location: /atp_db_1/index.php?page=trips", true, 303);
        exit;
    } catch (Exception $e) {
        $conn->rollback();
        echo "Error: " . $e->getMessage();
    }
}
?>
