<?php 
include_once __DIR__ . '/../auth_check.php';
include_once __DIR__ . '/../includes/security_helper.php';
include_once __DIR__ . '/../includes/flash_messages.php';

$flash_messages = get_flash_messages();
?>

<a href="/atp_db_1/index.php?page=clients" class="btn btn-link mb-3">&larr; Назад</a>

<h2 class="mb-4">Новий клієнт</h2>

<?php if (!empty($flash_messages)): ?>
    <?php foreach ($flash_messages as $msg): ?>
        <?php if ($msg['type'] === 'error'): ?>
            <div class="alert alert-danger mb-3"><?php echo htmlspecialchars($msg['message']); ?></div>
        <?php endif; ?>
    <?php endforeach; ?>
<?php endif; ?>

<form action="index.php?page=clients&action=save" method="POST" class="card p-4 mx-auto" style="max-width: 600px;">
    <?php echo csrf_field(); ?>
    <div class="alert alert-info mb-3">
        <small>💡 <strong>Підказка:</strong> Можна вказати або назву компанії, або контактну особу (або обидва). Також потрібен принаймні один спосіб зв'язку: телефон або email.</small>
    </div>

    <div class="mb-3">
        <label class="form-label">Назва компанії:</label>
        <input type="text" name="company_name" class="form-control" placeholder='ТОВ "Назва" (необов\'язково)'>
        <small class="text-muted">Або вкажіть контактну особу нижче</small>
    </div>

    <div class="mb-3">
        <label class="form-label">Контактна особа:</label>
        <input type="text" name="contact_person" class="form-control" placeholder="ПІБ (необов'язково)">
        <small class="text-muted">Або вкажіть назву компанії вище</small>
    </div>

    <div class="mb-3">
        <label class="form-label">Телефон:</label>
        <input type="text" name="client_phone" class="form-control" placeholder="+380... (необов'язково, якщо є email)">
    </div>

    <div class="mb-3">
        <label class="form-label">Email:</label>
        <input type="email" name="client_email" class="form-control" placeholder="email@example.com (необов'язково, якщо є телефон)">
    </div>

    <div class="mb-3">
        <button type="submit" class="btn btn-primary">Зберегти</button>
    </div>
</form>