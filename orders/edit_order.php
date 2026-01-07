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

$order = db_fetch_one($conn, "SELECT * FROM orders WHERE order_id = ?", 'i', $id);

if (!$order) {
    echo "<div class='alert alert-danger'>Замовлення не знайдено</div>";
    return;
}

$clients_result = db_query_prepared($conn, "SELECT client_id, company_name FROM clients ORDER BY company_name");
?>

<a href="/atp_db_1/index.php?page=orders" class="btn btn-link mb-3">&larr; Назад</a>

<h2 class="mb-4">Редагування замовлення №<?php echo $id; ?></h2>

<form action="index.php?page=orders&action=update" method="POST" class="card p-4 mx-auto" style="max-width: 600px;">
    <?php echo csrf_field(); ?>
    <input type="hidden" name="order_id" value="<?php echo $order['order_id']; ?>">

<?php
    $is_locked = in_array($order['status'], ['in_progress', 'completed']);
    $disabled = $is_locked ? "disabled" : "";
    ?>

    <?php if ($is_locked): ?>
        <div class="alert alert-warning">Це замовлення знаходиться в статусі <strong><?php echo htmlspecialchars($order['status']); ?></strong>. Редагування заборонено.</div>
    <?php endif; ?>

    <div class="mb-3">
        <label class="form-label">Клієнт:</label>
        <select name="client_id" class="form-select" <?php echo $disabled; ?>>
            <?php 
            if ($clients_result) {
                while($c = $clients_result->fetch_assoc()): ?>
                    <option value="<?php echo $c['client_id']; ?>" <?php if($c['client_id'] == $order['client_id']) echo 'selected'; ?>>
                        <?php echo htmlspecialchars($c['company_name']); ?>
                    </option>
                <?php endwhile;
            }
            ?>
        </select>
    </div>

    <div class="mb-3">
        <label class="form-label">Вантаж:</label>
        <textarea name="cargo_description" class="form-control" <?php echo $disabled; ?>><?php echo htmlspecialchars($order['cargo_description']); ?></textarea>
    </div>

    <div class="mb-3">
        <label class="form-label">Вага (кг):</label>
        <input type="number" name="cargo_weight_kg" class="form-control" value="<?php echo $order['cargo_weight_kg']; ?>" <?php echo $disabled; ?> required>
    </div>

    <div class="mb-3">
        <label class="form-label">Звідки (Адреса):</label>
        <input type="text" name="origin_address" class="form-control" value="<?php echo htmlspecialchars($order['origin_address']); ?>" <?php echo $disabled; ?> required>
    </div>

    <div class="mb-3">
        <label class="form-label">Куди (Адреса):</label>
        <input type="text" name="destination_address" class="form-control" value="<?php echo htmlspecialchars($order['destination_address']); ?>" <?php echo $disabled; ?> required>
    </div>

    <?php if (!$is_locked): ?>
    <div class="mb-3">
        <label class="form-label">Статус:</label>
        <select name="status" class="form-select">
            <option value="new" <?php if($order['status'] == 'new') echo 'selected'; ?>>new (Очікує)</option>
            <option value="cancelled" <?php if($order['status'] == 'cancelled') echo 'selected'; ?>>cancelled (Скасовано)</option>
        </select>
    </div>
    
    <div class="mb-3">
        <button type="submit" class="btn btn-primary">Зберегти зміни</button>
    </div>
    <?php endif; ?>
</form>