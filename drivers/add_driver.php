<?php 
include_once __DIR__ . '/../auth_check.php';
include_once __DIR__ . '/../includes/security_helper.php';
?>

<a href="/atp_db_1/index.php?page=drivers" class="btn btn-link mb-3">&larr; Назад до списку</a>

<h2 class="mb-4">Додати нового водія</h2>

<form action="index.php?page=drivers&action=save" method="POST" class="card p-4 mx-auto" style="max-width: 600px;">
    <?php echo csrf_field(); ?>
    
    <div class="mb-3">
        <label for="full_name" class="form-label">ПІБ Водія:</label>
        <input type="text" id="full_name" name="full_name" class="form-control" required placeholder="Напр. Шевченко Тарас Григорович">
    </div>

    <div class="mb-3">
        <label for="phone_number" class="form-label">Телефон:</label>
        <input type="text" id="phone_number" name="phone_number" class="form-control" required placeholder="+380...">
    </div>
    
    <div class="mb-3">
        <label for="license_category" class="form-label">Категорія прав:</label>
        <input type="text" id="license_category" name="license_category" class="form-control" required placeholder="B, C, CE">
    </div>

    <div class="mb-3">
        <label for="employment_date" class="form-label">Дата прийому на роботу:</label>
        <input type="date" id="employment_date" name="employment_date" class="form-control" required>
    </div>

    <div class="mb-3">
        <button type="submit" class="btn btn-primary">Зберегти водія</button>
    </div>
    
</form>