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

$driver = db_fetch_one($conn, "SELECT * FROM drivers WHERE driver_id = ?", 'i', $id);

if (!$driver) {
    echo "<div class='alert alert-danger'>Водія не знайдено</div>";
    return;
}

$is_locked = in_array($driver['status'], ['on_trip', 'reserved', 'onboarding']);
$disabled = $is_locked ? 'disabled' : '';
?>

<a href="/atp_db_1/index.php?page=drivers" class="btn btn-link mb-3">&larr; Назад</a>

<h2 class="mb-4">Редагування водія: <?php echo htmlspecialchars($driver['full_name']); ?></h2>

<?php if ($driver['status'] == 'reserved'): ?>
    <div class="alert alert-info mb-3">
        <strong>Зарезервовано!</strong> Водій очікує на запланований рейс. Скасуйте рейс щоб редагувати.
    </div>
<?php elseif ($driver['status'] == 'onboarding'): ?>
    <div class="alert alert-warning mb-3">
        <strong>На стадії оформлення!</strong> Водій має майбутню дату прийому на роботу. Редагування заборонено до початку роботи.
    </div>
<?php endif; ?>

<form action="index.php?page=drivers&action=update" method="POST" class="card p-4 mx-auto" style="max-width: 600px;">
    <?php echo csrf_field(); ?>
    <input type="hidden" name="driver_id" value="<?php echo $driver['driver_id']; ?>">

    <div class="mb-3">
        <label class="form-label">ПІБ:</label>
        <input type="text" name="full_name" class="form-control" value="<?php echo htmlspecialchars($driver['full_name']); ?>" <?php echo $disabled; ?> required>
        <?php if (!empty($driver['employment_date'])): ?>
            <small class="text-muted d-block mt-1">Дата прийому на роботу: <?php echo date("d.m.Y", strtotime($driver['employment_date'])); ?></small>
        <?php endif; ?>
    </div>

    <div class="mb-3">
        <label class="form-label">Телефон:</label>
        <input type="text" name="phone_number" class="form-control" value="<?php echo htmlspecialchars($driver['phone_number']); ?>" <?php echo $disabled; ?> required>
    </div>

    <div class="mb-3">
        <label class="form-label">Категорія прав:</label>
        <input type="text" name="license_category" class="form-control" value="<?php echo htmlspecialchars($driver['license_category']); ?>" <?php echo $disabled; ?> required>
    </div>

    <div class="mb-3">
        <label class="form-label">Статус:</label>
        <select name="status" class="form-select" <?php echo ($is_locked) ? 'disabled' : ''; ?>>
            <option value="available" <?php if($driver['status']=='available') echo 'selected'; ?>>Вільний (Available)</option>
            <option value="on_vacation" <?php if($driver['status']=='on_vacation') echo 'selected'; ?>>У відпустці (On Vacation)</option>
            <option value="fired" <?php if($driver['status']=='fired') echo 'selected'; ?>>Звільнений (Fired)</option>
            <?php if($driver['status']=='on_trip'): ?>
                <option value="on_trip" selected>У рейсі (System)</option>
            <?php endif; ?>
            <?php if($driver['status']=='reserved'): ?>
                <option value="reserved" selected>Зарезервовано (Planned)</option>
            <?php endif; ?>
            <?php if($driver['status']=='onboarding'): ?>
                <option value="onboarding" selected>На стадії оформлення (Onboarding)</option>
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