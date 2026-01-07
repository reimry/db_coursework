<?php
include_once __DIR__ . '/../auth_check.php';
include_once __DIR__ . '/../db_connect.php';
include_once __DIR__ . '/../includes/db_helper.php';
include_once __DIR__ . '/../includes/security_helper.php';

if (!isset($_GET['id'])) {
    echo "<div class='alert alert-danger'>ID не вказано</div>";
    return;
}
$id = sanitize_int($_GET['id']);

$vehicle = db_fetch_one($conn, "SELECT * FROM vehicles WHERE vehicle_id = ?", 'i', $id);

if (!$vehicle) {
    echo "<div class='alert alert-danger'>Транспортний засіб не знайдено</div>";
    return;
}

$is_locked = in_array($vehicle['status'], ['on_trip', 'reserved']);
$disabled = $is_locked ? 'disabled' : '';
?>

<a href="/atp_db_1/index.php?page=vehicles" class="btn btn-link mb-3">&larr; Назад</a>

<h2 class="mb-4">Редагування авто: <?php echo htmlspecialchars($vehicle['model']); ?></h2>

<?php if ($vehicle['status'] == 'reserved'): ?>
    <div class="alert alert-info mb-3">
        <strong>Зарезервовано!</strong> Авто очікує на запланований рейс.
    </div>
<?php endif; ?>

<form action="index.php?page=vehicles&action=update" method="POST" class="card p-4 mx-auto" style="max-width: 600px;">
    <?php echo csrf_field(); ?>
    <input type="hidden" name="vehicle_id" value="<?php echo $vehicle['vehicle_id']; ?>">

    <div class="mb-3">
        <label class="form-label">Номерний знак:</label>
        <input type="text" name="license_plate" class="form-control" value="<?php echo htmlspecialchars($vehicle['license_plate']); ?>" <?php echo $disabled; ?> required>
    </div>

    <div class="mb-3">
        <label class="form-label">Модель:</label>
        <input type="text" name="model" class="form-control" value="<?php echo htmlspecialchars($vehicle['model']); ?>" <?php echo $disabled; ?> required>
    </div>

    <div class="mb-3">
        <label class="form-label">Вантажопідйомність (кг):</label>
        <input type="number" name="load_capacity_kg" class="form-control" value="<?php echo $vehicle['load_capacity_kg']; ?>" min="0" step="1" <?php echo $disabled; ?> required>
    </div>
    
    <div class="mb-3">
        <label class="form-label">Пробіг (км):</label>
        <input type="number" name="mileage" class="form-control" value="<?php echo $vehicle['mileage']; ?>" min="0" step="1" <?php echo $disabled; ?> required>
    </div>

    <div class="mb-3">
        <label class="form-label">Статус:</label>
        <select name="status" class="form-select" <?php echo ($is_locked) ? 'disabled' : ''; ?>>
            <option value="available" <?php if($vehicle['status']=='available') echo 'selected'; ?>>Вільний (Available)</option>
            <option value="in_repair" <?php if($vehicle['status']=='in_repair') echo 'selected'; ?>>В ремонті (In Repair)</option>
            <option value="decommissioned" <?php if($vehicle['status']=='decommissioned') echo 'selected'; ?>>Списано (Decommissioned)</option>
            <?php if($vehicle['status']=='on_trip'): ?>
                <option value="on_trip" selected>У рейсі (System)</option>
            <?php endif; ?>
            <?php if($vehicle['status']=='reserved'): ?>
                <option value="reserved" selected>Зарезервовано (Planned)</option>
            <?php endif; ?>
        </select>
        <?php if($is_locked): ?>
            <p class="text-danger small mt-1">Статус заблоковано системою (Рейс або Резерв).</p>
        <?php endif; ?>
    </div>

    <?php if (!$is_locked): ?>
    <div class="mb-3">
        <button type="submit" class="btn btn-primary">Зберегти зміни</button>
    </div>
    <?php endif; ?>
</form>