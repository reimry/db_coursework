<?php
include_once __DIR__ . '/../db_connect.php';
include_once __DIR__ . '/../includes/security_helper.php';
include_once __DIR__ . '/../includes/flash_messages.php';
$trip_id = isset($_GET['id']) ? sanitize_int($_GET['id']) : 0;
if (!$trip_id) {
    redirect_with_error('/atp_db_1/index.php?page=trips', 'ID рейсу не вказано!');
}
$stmt = $conn->prepare("SELECT T.trip_id, T.departure_datetime, T.driver_id, T.trip_status, O.destination_address, V.model, D.full_name 
        FROM trips T
        LEFT JOIN orders O ON T.order_id = O.order_id
        LEFT JOIN vehicles V ON T.vehicle_id = V.vehicle_id
        LEFT JOIN drivers D ON T.driver_id = D.driver_id
        WHERE T.trip_id = ?");
$stmt->bind_param("i", $trip_id);
$stmt->execute();
$result = $stmt->get_result();
$trip = $result->fetch_assoc();
$stmt->close();
if (!$trip) {
    redirect_with_error('/atp_db_1/index.php?page=trips', 'Рейс не знайдено!');
}
$is_driver_role = function_exists('is_driver') && is_driver();
$session_driver_id = $_SESSION['driver_id'] ?? null;
if ($is_driver_role) {
    if (!$session_driver_id || (int)$trip['driver_id'] !== (int)$session_driver_id) {
        redirect_with_error('/atp_db_1/index.php?page=trips', 'Доступ заборонено: не ваш рейс.');
    }
    if ($trip['trip_status'] !== 'departed') {
        redirect_with_error('/atp_db_1/index.php?page=trips', 'Цей рейс ще не вирушив або вже завершено.');
    }
}
$current_time = date('d.m.Y H:i');
?>
<a href="/atp_db_1/index.php?page=trips" class="btn btn-link mb-3">&larr; Назад</a>
<h2 class="mb-4">Звіт про завершення рейсу №<?php echo $trip['trip_id']; ?></h2>
<div class="card text-center mb-3" >
    <div class="card-body">
        <p class="mb-1"><strong>Водій:</strong> <?php echo htmlspecialchars($trip['full_name'] ?? 'Невідомий'); ?></p>
        <p class="mb-1"><strong>Авто:</strong> <?php echo htmlspecialchars($trip['model'] ?? 'Невідоме'); ?></p>
        <p class="mb-1"><strong>Пункт призначення:</strong> <?php echo htmlspecialchars($trip['destination_address'] ?? 'Невідомо'); ?></p>
        <?php if ($trip['departure_datetime']): ?>
            <p class="mb-0"><strong>Час виїзду:</strong> <?php echo date('d.m.Y H:i', strtotime($trip['departure_datetime'])); ?></p>
        <?php endif; ?>
    </div>
</div>
<div class="alert alert-success text-center mb-3">
    <h4 class="alert-heading">Рейс буде завершено зараз</h4>
    <p class="mb-0">
        <strong>Час прибуття:</strong> <span class="fw-bold"><?php echo $current_time; ?></span>
    </p>
    <hr>
    <p class="mb-0 small text-muted">Час буде автоматично встановлено при підтвердженні</p>
</div>
<form action="/atp_db_1/trips/save_trip_completion.php" method="POST" class="card p-4" >
    <?php echo csrf_field(); ?>
    <input type="hidden" name="trip_id" value="<?php echo $trip_id; ?>">
    <div class="mb-3">
        <label class="form-label">Фактична відстань (км): <span class="text-danger">*</span></label>
        <input type="number" step="1" name="distance_km" class="form-control" placeholder="Напр. 450" min="0" required>
    </div>
    <div class="mb-3">
        <label class="form-label">Витрачено пального (літрів): <span class="text-danger">*</span></label>
        <input type="number" step="0.1" name="fuel_spent_liters" class="form-control" placeholder="Напр. 120" min="0" required>
    </div>
    <div class="mb-3">
        <button type="submit" class="btn btn-success btn-lg w-100">Підтвердити завершення рейсу</button>
    </div>
</form>