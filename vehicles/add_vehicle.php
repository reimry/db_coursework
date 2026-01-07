<?php 
include_once __DIR__ . '/../auth_check.php';
include_once __DIR__ . '/../includes/security_helper.php';
?>

<a href="/atp_db_1/index.php?page=vehicles" class="btn btn-link mb-3">&larr; Назад до автопарку</a>

<h2 class="mb-4">Додати новий транспортний засіб</h2>

<form action="index.php?page=vehicles&action=save" method="POST" class="card p-4 mx-auto" style="max-width: 600px;">
    <?php echo csrf_field(); ?>
    <div class="mb-3">
        <label for="license_plate" class="form-label">Державний номер (напр., BC 1234 CE):</label>
        <input type="text" id="license_plate" name="license_plate" class="form-control" required>
    </div>

    <div class="mb-3">
        <label for="model" class="form-label">Модель (напр., MAN TGX 18.440):</label>
        <input type="text" id="model" name="model" class="form-control" required>
    </div>

    <div class="mb-3">
        <label for="load_capacity_kg" class="form-label">Вантажопідйомність (кг):</label>
        <input type="number" id="load_capacity_kg" name="load_capacity_kg" class="form-control" min="0" step="1" required>
    </div>

    <div class="mb-3">
        <label for="mileage" class="form-label">Поточний пробіг:</label>
        <input type="number" id="mileage" name="mileage" class="form-control" value="0" min="0" step="1" required>
    </div>

    <div class="mb-3">
        <button type="submit" class="btn btn-primary">Зберегти ТЗ</button>
    </div>
</form>