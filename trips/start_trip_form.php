<?php
include_once __DIR__ . '/../db_connect.php';
include_once __DIR__ . '/../includes/security_helper.php';
$trip_id = isset($_GET['id']) ? sanitize_int($_GET['id']) : null;
if (!$trip_id) {
    echo "<div class='alert alert-danger'>Помилка: ID рейсу не вказано.</div>";
    return;
}
$stmt = $conn->prepare("SELECT t.*, o.cargo_description, d.full_name AS driver_name, v.license_plate 
                        FROM trips t
                        LEFT JOIN orders o ON t.order_id = o.order_id
                        LEFT JOIN drivers d ON t.driver_id = d.driver_id
                        LEFT JOIN vehicles v ON t.vehicle_id = v.vehicle_id
                        WHERE t.trip_id = ?");
$stmt->bind_param("i", $trip_id);
$stmt->execute();
$result = $stmt->get_result();
$trip = $result->fetch_assoc();
$stmt->close();
if (!$trip) {
    echo "<div class='alert alert-danger'>Рейс не знайдено. (ID: $trip_id)</div>";
    return;
}
$current_time = date('d.m.Y H:i');
?>
<a href="/atp_db_1/index.php?page=trips" class="btn btn-link mb-3">&larr; Назад до рейсів</a>
<div class="card p-4" >
    <h2 class="mb-4">Початок рейсу #<?php echo $trip['trip_id'] ?? '?'; ?></h2>
    <div class="card bg-light text-center mb-3">
        <div class="card-body">
            <p class="mb-1"><strong>Замовлення:</strong> №<?php echo $trip['order_id'] ?? '-'; ?> - <?php echo htmlspecialchars($trip['cargo_description'] ?? ''); ?></p>
            <p class="mb-1"><strong>Водій:</strong> <?php echo htmlspecialchars($trip['driver_name'] ?? 'Невідомий'); ?></p>
            <p class="mb-0"><strong>Автомобіль:</strong> <?php echo htmlspecialchars($trip['license_plate'] ?? 'Невідомий'); ?></p>
        </div>
    </div>
    <div class="alert alert-primary text-center mb-4">
        <h4 class="alert-heading">Рейс буде розпочато зараз</h4>
        <p class="mb-0">
            <strong>Час виїзду:</strong> <span class="fw-bold"><?php echo $current_time; ?></span>
        </p>
        <hr>
        <p class="mb-0 small text-muted">Час буде автоматично встановлено при підтвердженні</p>
    </div>
    <form method="POST" action="/atp_db_1/trips/start_trip.php" id="startTripForm">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="trip_id" value="<?php echo $trip['trip_id']; ?>">

        <div class="text-center">
            <button type="submit" class="btn btn-primary btn-lg">
                Підтвердити початок рейсу
            </button>
        </div>
    </form>
</div>
