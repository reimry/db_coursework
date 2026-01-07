<?php
include_once __DIR__ . '/../auth_check.php';
require_admin();

include_once __DIR__ . '/../db_connect.php';
include_once __DIR__ . '/../includes/db_helper.php';
include_once __DIR__ . '/../includes/security_helper.php';
include_once __DIR__ . '/../includes/validation_helper.php';
include_once __DIR__ . '/../includes/flash_messages.php';

$selected_driver_id = isset($_GET['id']) ? sanitize_int($_GET['id']) : null;

$drivers_without_login = db_fetch_all(
    $conn,
    "SELECT d.driver_id, d.full_name
     FROM drivers d
     LEFT JOIN users u ON u.driver_id = d.driver_id AND u.role = 'driver'
     WHERE u.user_id IS NULL
     ORDER BY d.full_name ASC"
);

$preselected_driver = null;
if ($selected_driver_id) {
    foreach ($drivers_without_login as $drv) {
        if ((int)$drv['driver_id'] === $selected_driver_id) {
            $preselected_driver = $drv;
            break;
        }
    }
    if (!$preselected_driver) {
        redirect_with_error('/atp_db_1/index.php?page=drivers', 'Для цього водія вже існує логін або водія не знайдено.');
    }
}

$csrf_token = generate_csrf_token();
?>

<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Створити логін для водія</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <div class="container py-4">
<a href="/atp_db_1/index.php?page=drivers" class="btn btn-outline-secondary btn-sm mb-3">&larr; Назад до водіїв</a>

        <div class="card shadow-sm">
            <div class="card-body">
                <h2 class="h4 mb-3">Створити логін для водія</h2>

                <?php echo display_flash_messages(); ?>

                <?php if (empty($drivers_without_login)): ?>
                    <div class="alert alert-info mb-0">
                        Усі водії вже мають логіни.
                    </div>
                <?php else: ?>
                    <form method="POST" action="/atp_db_1/drivers/save_driver_login.php" class="row g-3">
                        <?php echo csrf_field(); ?>
                        <div class="col-12">
                            <label class="form-label">Водій</label>
                            <select name="driver_id" class="form-select" required>
                                <option value="">Оберіть водія</option>
                                <?php foreach ($drivers_without_login as $drv): ?>
                                    <option value="<?php echo (int)$drv['driver_id']; ?>" <?php if($selected_driver_id && (int)$drv['driver_id'] === $selected_driver_id) echo 'selected'; ?>>
                                        <?php echo htmlspecialchars($drv['full_name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Логін (username)</label>
                            <input type="text" name="username" class="form-control" required minlength="3" maxlength="50">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Пароль</label>
                            <input type="password" name="password" class="form-control" required minlength="8">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Підтвердження пароля</label>
                            <input type="password" name="password_confirm" class="form-control" required minlength="8">
                        </div>
                        <div class="col-12">
                            <button type="submit" class="btn btn-primary">Створити логін</button>
                        </div>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>

