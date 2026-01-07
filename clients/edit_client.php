<?php
include_once __DIR__ . '/../auth_check.php';
include_once __DIR__ . '/../db_connect.php';
include_once __DIR__ . '/../includes/db_helper.php';
include_once __DIR__ . '/../includes/security_helper.php';
include_once __DIR__ . '/../includes/flash_messages.php';

if (!isset($_GET['id'])) {
    echo "<div class='alert alert-danger'>ID не вказано</div>";
    return;
}
$id = sanitize_int($_GET['id']);

$client = db_fetch_one($conn, "SELECT * FROM clients WHERE client_id = ?", 'i', $id);

if (!$client) {
    echo "<div class='alert alert-danger'>Клієнта не знайдено</div>";
    return;
}

$active_orders_row = db_fetch_one($conn, "SELECT COUNT(*) as cnt FROM orders WHERE client_id = ? AND status = 'in_progress'", 'i', $id);
$active_orders = $active_orders_row['cnt'] ?? 0;
$is_locked = ($active_orders > 0);
$disabled = $is_locked ? 'disabled' : '';

$flash_messages = get_flash_messages();
?>

<a href="/atp_db_1/index.php?page=clients" class="btn btn-link mb-3">&larr; Назад</a>

<h2 class="mb-4">Редагування: <?php echo htmlspecialchars($client['company_name']); ?></h2>

<?php if ($is_locked): ?>
    <div class="alert alert-warning mb-3">Цей клієнт має <?php echo $active_orders; ?> активних замовлень (in_progress). Редагування заблоковано.</div>
<?php endif; ?>

<?php if (!empty($flash_messages)): ?>
    <?php foreach ($flash_messages as $msg): ?>
        <?php if ($msg['type'] === 'error'): ?>
            <div class="alert alert-danger mb-3"><?php echo htmlspecialchars($msg['message']); ?></div>
        <?php endif; ?>
    <?php endforeach; ?>
<?php endif; ?>

<form action="index.php?page=clients&action=update" method="POST" class="card p-4 mx-auto" style="max-width: 600px;">
    <?php echo csrf_field(); ?>
    <input type="hidden" name="client_id" value="<?php echo $client['client_id']; ?>">

    <div class="alert alert-info mb-3">
        <small><strong>Підказка:</strong> Можна вказати або назву компанії, або контактну особу (або обидва). Також потрібен принаймні один спосіб зв'язку: телефон або email.</small>
    </div>

    <div class="mb-3">
        <label class="form-label">Назва компанії:</label>
        <input type="text" name="company_name" class="form-control" value="<?php echo htmlspecialchars($client['company_name'] ?? ''); ?>" <?php echo $disabled; ?> placeholder='ТОВ "Назва" (необов\'язково)'>
    </div>

    <div class="mb-3">
        <label class="form-label">Контактна особа:</label>
        <input type="text" name="contact_person" class="form-control" value="<?php echo htmlspecialchars($client['contact_person'] ?? ''); ?>" <?php echo $disabled; ?> placeholder="ПІБ (необов'язково)">
    </div>

    <div class="mb-3">
        <label class="form-label">Телефон:</label>
        <input type="text" name="client_phone" class="form-control" value="<?php echo htmlspecialchars($client['client_phone'] ?? ''); ?>" <?php echo $disabled; ?> placeholder="+380... (необов'язково, якщо є email)">
    </div>

    <div class="mb-3">
        <label class="form-label">Email:</label>
        <input type="email" name="client_email" class="form-control" value="<?php echo htmlspecialchars($client['client_email'] ?? ''); ?>" <?php echo $disabled; ?> placeholder="email@example.com (необов'язково, якщо є телефон)">
    </div>

    <?php if (!$is_locked): ?>
    <div class="mb-3">
        <button type="submit" class="btn btn-primary">Зберегти зміни</button>
    </div>
    <?php endif; ?>
</form>